<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Favourite;
use Illuminate\Http\Request;

/** Favourite courses, books, papers, free resources and posts. */
class FavouriteController extends Controller
{
    public function index(Request $request)
    {
        $favourites = Favourite::where('user_id', $request->user()->id)->latest('id')->limit(600)->get();

        $groups = [];
        foreach (Favourite::TYPES as $type => [$class, $heading, $icon]) {
            $rows = $favourites->where('favouritable_type', (new $class)->getMorphClass());
            if ($rows->isEmpty()) {
                continue;
            }
            $items = Favourite::visible($type)->whereKey($rows->pluck('favouritable_id'))->get()->keyBy('id');
            $list = $rows->filter(fn ($f) => $items->has($f->favouritable_id))
                ->map(fn ($f) => ['id' => $f->id, 'added' => $f->created_at] + Favourite::present($type, $items[$f->favouritable_id]))
                ->values();
            if ($list->isNotEmpty()) {
                $groups[$type] = ['heading' => $heading, 'icon' => $icon, 'items' => $list];
            }
        }
        $total = collect($groups)->sum(fn ($g) => $g['items']->count());

        return view('student.account.favourites', compact('groups', 'total'));
    }

    public function toggle(Request $request, string $type, int $id)
    {
        $item = Favourite::visible($type)->whereKey($id)->firstOrFail();
        $match = ['user_id' => $request->user()->id, 'favouritable_type' => $item->getMorphClass(), 'favouritable_id' => $item->getKey()];

        $removed = Favourite::where($match)->delete();
        if (! $removed) {
            Favourite::createOrFirst($match);
        }
        $saved = ! $removed;
        $message = $saved ? __('Added to your favourites.') : __('Removed from your favourites.');

        return $request->expectsJson()
            ? response()->json(['saved' => $saved, 'message' => $message])
            : back()->with('success', $message);
    }

    /** After logging in from a heart button, go back to the item itself. */
    public function go(string $type, int $id)
    {
        $item = Favourite::visible($type)->whereKey($id)->firstOrFail();

        return redirect(Favourite::present($type, $item)['url']);
    }

    public function destroy(Request $request, Favourite $favourite)
    {
        abort_unless($favourite->user_id === $request->user()->id, 404);
        $favourite->delete();

        return back()->with('success', __('Removed from your favourites.'));
    }
}
