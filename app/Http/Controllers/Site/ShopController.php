<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Programme;
use App\Services\Cart;
use App\Services\Orders;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::active()->with('category');
        $category = $request->filled('category') ? Category::ofType('book')->where('slug', $request->get('category'))->first() : null;
        if ($category) {
            $query->whereIn('category_id', $category->familyIds());
        }
        $programme = $request->filled('programme') ? Programme::where('slug', $request->get('programme'))->first() : null;
        if ($programme) {
            $query->where('programme_id', $programme->id);
        }
        if ($request->filled('year')) {
            $query->where('academic_year_id', (int) $request->get('year'));
        }
        if ($request->filled('subject')) {
            $query->where('subject_id', (int) $request->get('subject'));
        }
        if ($t = $request->get('type')) {
            $query->where('book_type', $t);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('author', 'like', "%$q%")->orWhere('isbn', 'like', "%$q%")->orWhere('subtitle', 'like', "%$q%"));
        }
        match ($request->get('sort')) {
            'price_low' => $query->orderByRaw('COALESCE(discount_price, price) asc'),
            'price_high' => $query->orderByRaw('COALESCE(discount_price, price) desc'),
            'popular' => $query->orderByDesc('sold_count'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->ordered(),
        };
        $books = $query->paginate(15)->withQueryString();
        $groups = Category::active()->ofType('book')->whereNull('parent_id')->withCount(['books' => fn ($b) => $b->where('is_active', true)])->ordered()->get();
        $allCount = Book::active()->count();
        return view('site.shop.index', compact('books', 'groups', 'allCount', 'category', 'programme'));
    }

    public function show(string $slug)
    {
        $book = Book::active()->where('slug', $slug)->with(['category.parent', 'programme', 'year', 'subject', 'course', 'resources'])->firstOrFail();
        $related = Book::active()->where('id', '!=', $book->id)->where(fn ($q) => $q->where('category_id', $book->category_id)->orWhere('programme_id', $book->programme_id))->limit(5)->get();
        $courses = \App\Models\Course::active()->where('bundled_book_id', $book->id)->limit(3)->get();
        return view('site.shop.show', compact('book', 'related', 'courses'));
    }

    public function add(Request $request)
    {
        $data = $request->validate(['book_id' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:20']);
        $book = Book::active()->find($data['book_id']);
        if (! $book || $book->stock <= 0) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Sorry, this book is out of stock.'], 422)
                : back()->with('error', 'Sorry, this book is out of stock.');
        }
        $count = Cart::add($book, (int) ($data['qty'] ?? 1));
        if ($request->expectsJson()) {
            return response()->json(['count' => $count, 'cart_url' => route('cart'), 'checkout_url' => route('checkout')]);
        }
        return $request->input('goto') === 'checkout' ? redirect()->route('checkout') : back()->with('success', 'Added to cart.');
    }

    public function update(Request $request)
    {
        foreach ((array) $request->input('qty', []) as $id => $qty) {
            Cart::set((int) $id, (int) $qty);
        }
        if ($remove = $request->input('remove')) {
            Cart::set((int) $remove, 0);
        }
        return redirect()->route('cart')->with('success', 'Cart updated.');
    }

    public function cart()
    {
        $summary = Cart::summary(session('zone', 'inside'));
        return view('site.shop.cart', compact('summary'));
    }

    public function coupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        if ($request->boolean('remove') || $code === '') {
            session()->forget('coupon');
            return back()->with('success', 'Coupon removed.');
        }
        $coupon = Coupon::where('code', $code)->first();
        $result = $coupon ? $coupon->discountFor(Cart::summary()['subtotal']) : 'This coupon code is not valid.';
        if (is_string($result)) {
            return back()->with('error', $result);
        }
        session(['coupon' => $code]);
        return back()->with('success', 'Coupon applied: you save '.money($result).'.');
    }

    public function checkout(Request $request)
    {
        if (! Cart::items()) {
            return redirect()->route('books.index')->with('error', 'Your cart is empty.');
        }
        $zone = in_array($request->get('zone'), ['inside', 'outside'], true) ? $request->get('zone') : session('zone', 'inside');
        session(['zone' => $zone]);
        $summary = Cart::summary($zone);
        $methods = PaymentMethod::for('books');
        $user = $request->user();
        $codAllowed = (string) setting('cod_enabled', '1') === '1';
        return view('site.shop.checkout', compact('summary', 'methods', 'user', 'zone', 'codAllowed'));
    }

    public function placeOrder(Request $request)
    {
        if (! Cart::items()) {
            return redirect()->route('books.index')->with('error', 'Your cart is empty.');
        }
        $order = Orders::place(Cart::items(), $request->except('payment_proof'), $request->user(), $request->file('payment_proof'));
        Cart::clear();
        session(['orders_seen' => array_merge(session('orders_seen', []), [$order->order_no])]);
        if ($order->payment_method === 'sslcommerz') {
            return redirect()->route('payment.order', $order->order_no);
        }
        return redirect()->route('orders.thanks', $order->order_no);
    }

    public function thanks(string $order)
    {
        abort_unless(in_array($order, session('orders_seen', []), true) || Order::where('order_no', $order)->where('user_id', auth()->id())->exists(), 404);
        $order = Order::where('order_no', $order)->with('items')->firstOrFail();
        return view('site.shop.thanks', compact('order'));
    }

    public function track(Request $request)
    {
        $order = null;
        $searched = $request->filled('order');
        if ($searched) {
            $phone = bd_phone($request->get('phone'));
            $order = Order::where('order_no', strtoupper(trim((string) $request->get('order'))))->when($phone, fn ($q) => $q->where('phone', $phone), fn ($q) => $q->whereRaw('1 = 0'))->with('items')->first();
        }
        return view('site.shop.track', compact('order', 'searched'));
    }

    public function invoice(Request $request, string $order)
    {
        $o = Order::where('order_no', $order)->with('items')->firstOrFail();
        $ok = in_array($o->order_no, session('orders_seen', []), true)
            || ($o->user_id && $o->user_id === auth()->id())
            || bd_phone($request->get('phone')) === $o->phone;
        abort_unless($ok, 404);
        return view('shop.invoice', ['order' => $o, 'admin' => false]);
    }
}
