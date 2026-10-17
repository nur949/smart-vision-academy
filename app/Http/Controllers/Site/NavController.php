<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Resource;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Small JSON endpoints behind the smart navbar (live search, mini cart, notification bell). */
class NavController extends Controller
{
    public function suggest(Request $request)
    {
        $q = trim((string) $request->get('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['q' => $q, 'groups' => []]);
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        $courses = Course::active()->with('category')->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('code', 'like', $like)->orWhere('excerpt', 'like', $like))
            ->orderByDesc('is_featured')->limit(5)->get()
            ->map(fn ($c) => ['title' => $c->title, 'meta' => trim(($c->category?->name ?? 'Course').' · '.($c->isFree() ? 'Free' : money($c->price()))), 'url' => $c->url(), 'img' => $c->thumbnail ? media($c->thumbnail) : null]);
        $books = Book::active()->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('author', 'like', $like)->orWhere('isbn', 'like', $like))
            ->limit(4)->get()
            ->map(fn ($b) => ['title' => $b->title, 'meta' => money($b->price()).($b->stock > 0 ? '' : ' · Out of stock'), 'url' => route('books.show', $b->slug), 'img' => $b->cover ? media($b->cover) : null]);
        $tests = Exam::where('is_active', true)->whereIn('access', ['public', 'login'])->where('title', 'like', $like)->limit(3)->get()
            ->map(fn ($x) => ['title' => $x->title, 'meta' => $x->duration_minutes.' min test', 'url' => route('exams.show', $x->slug), 'img' => null]);
        $resources = Resource::listed()->where('title', 'like', $like)->limit(3)->get()
            ->map(fn ($r) => ['title' => $r->title, 'meta' => $r->typeLabel(), 'url' => $r->url(), 'img' => null]);

        $groups = array_values(array_filter([
            ['label' => 'Courses', 'icon' => 'graduation', 'items' => $courses->values()],
            ['label' => 'Books', 'icon' => 'book', 'items' => $books->values()],
            ['label' => 'Model tests', 'icon' => 'timer', 'items' => $tests->values()],
            ['label' => 'Free resources', 'icon' => 'file-text', 'items' => $resources->values()],
        ], fn ($g) => $g['items']->isNotEmpty()));

        return response()->json(['q' => $q, 'groups' => $groups, 'all' => route('search', ['q' => $q])]);
    }

    public function cart()
    {
        $s = Cart::summary();
        return response()->json([
            'count' => array_sum(array_column($s['lines'], 'qty')),
            'items' => array_map(fn ($l) => [
                'id' => $l['book']->id, 'title' => Str::limit($l['book']->title, 48), 'qty' => $l['qty'],
                'price' => money($l['price']), 'total' => money($l['total']),
                'img' => $l['book']->cover ? media($l['book']->cover) : null, 'url' => route('books.show', $l['book']->slug),
            ], $s['lines']),
            'subtotal' => money($s['subtotal']),
            'cart_url' => route('cart'), 'checkout_url' => route('checkout'),
        ]);
    }

    public function cartRemove(Request $request)
    {
        Cart::set((int) $request->input('book_id'), 0);
        return $this->cart();
    }

    public function notifications(Request $request)
    {
        $u = $request->user();
        return response()->json([
            'unread' => $u->unreadNotifications()->count(),
            'items' => $u->notifications()->latest()->limit(6)->get()->map(fn ($n) => [
                'title' => $n->data['title'] ?? 'Notification', 'message' => Str::limit((string) ($n->data['message'] ?? ''), 90),
                'url' => $n->data['url'] ?? route('student.notifications'), 'at' => $n->created_at->diffForHumans(), 'unread' => $n->read_at === null,
            ]),
            'all' => route('student.notifications'),
        ]);
    }

    public function notificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return response()->json(['unread' => 0]);
    }
}
