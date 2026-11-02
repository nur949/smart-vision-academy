<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\GkAffair;
use Illuminate\Http\Request;

/** More page: GK Affairs, the Academy's daily general-knowledge and current-affairs feed. */
class GkAffairController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->get('category');
        $items = GkAffair::published()
            ->when(isset(GkAffair::CATEGORIES[$category]), fn ($q) => $q->where('category', $category))
            ->latestFirst()
            ->paginate(15)
            ->withQueryString();

        return view('site.gk.index', compact('items', 'category'));
    }

    public function show(string $slug)
    {
        $affair = GkAffair::published()->where('slug', $slug)->firstOrFail();
        $more = GkAffair::published()->where('id', '!=', $affair->id)->latestFirst()->limit(6)->get();

        return view('site.gk.show', compact('affair', 'more'));
    }
}
