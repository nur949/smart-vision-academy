<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Programme;
use App\Models\Subject;
use App\Models\Taxonomy;
use App\Services\Cart;
use App\Services\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::active()->with('category');
        $category = $request->filled('category') ? Category::ofType('book')->where('slug', $request->get('category'))->first() : null;
        if ($category) {
            $familyIds = collect($category->familyIds())->all();
            // The primary category counts too: imported books often have no "also appears in" rows.
            $query->where(fn ($q) => $q->whereIn('category_id', $familyIds)
                ->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $familyIds)));
        }
        $programme = $request->filled('programme') ? Programme::where('slug', $request->get('programme'))->first() : null;
        if ($programme) {
            $query->where('programme_id', $programme->id);
        }
        // A year only counts when it belongs to the chosen programme (stale after a programme change).
        $yearId = $programme && $request->filled('year')
            ? \App\Models\AcademicYear::where('programme_id', $programme->id)->whereKey((int) $request->get('year'))->value('id')
            : null;
        if ($yearId) {
            $query->where('academic_year_id', $yearId);
        }
        $subjectId = $request->filled('subject') ? (int) $request->get('subject') : null;
        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }
        if (($t = $request->get('type')) && isset(Taxonomy::BOOK_TYPES[$t])) {
            $query->where('book_type', $t);
        }
        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('author', 'like', "%$q%")->orWhere('editor', 'like', "%$q%")->orWhere('isbn', 'like', "%$q%")->orWhere('subtitle', 'like', "%$q%"));
        }
        match ($request->get('sort')) {
            'price_low' => $query->orderByRaw('COALESCE(discount_price, price) asc'),
            'price_high' => $query->orderByRaw('COALESCE(discount_price, price) desc'),
            'popular' => $query->orderByDesc('sold_count'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->ordered(),
        };
        $books = $query->paginate(15)->withQueryString();

        // Hide empty categories: a main shows only when it or a descendant holds an active book.
        $catIdsWithBooks = DB::table('book_category')->join('books', 'books.id', '=', 'book_category.book_id')
            ->where('books.is_active', true)->distinct()->pluck('book_category.category_id')
            ->merge(Book::active()->whereNotNull('category_id')->distinct()->pluck('category_id'))->unique();
        $groups = Category::active()->ofType('book')->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->active()->ordered()])->ordered()->get()
            ->filter(fn ($m) => collect($m->familyIds())->intersect($catIdsWithBooks)->isNotEmpty())->values();

        $allCount = Book::active()->count();
        // Filter options list only values that have active books, so no choice leads to an empty page.
        $bookFacets = Book::active();
        $bookTypes = array_intersect_key(Taxonomy::BOOK_TYPES, array_flip((clone $bookFacets)->distinct()->pluck('book_type')->filter()->all()));
        $programmes = Programme::active()->whereIn('id', (clone $bookFacets)->whereNotNull('programme_id')->distinct()->pluck('programme_id'))->ordered()->get();
        $years = $programme
            ? \App\Models\AcademicYear::where('programme_id', $programme->id)->whereIn('id', (clone $bookFacets)->where('programme_id', $programme->id)->whereNotNull('academic_year_id')->distinct()->pluck('academic_year_id'))->ordered()->get()
            : collect();
        $subjects = Subject::whereIn('id', (clone $bookFacets)
            ->when($programme, fn ($q) => $q->where('programme_id', $programme->id))
            ->when($yearId, fn ($q) => $q->where('academic_year_id', $yearId))
            ->whereNotNull('subject_id')->distinct()->pluck('subject_id'))->with('programme:id,short_name,name')->orderBy('name')->get();

        return view('site.shop.index', compact('books', 'groups', 'allCount', 'category', 'programme', 'bookTypes', 'programmes', 'years', 'subjects'));
    }

    public function show(string $slug)
    {
        $book = Book::active()->where('slug', $slug)->with(['category.parent', 'categories', 'programme', 'year', 'subject', 'course', 'resources.book:id,cover'])->firstOrFail();
        $related = $this->relatedBooks($book);
        $courses = \App\Models\Course::active()->where('bundled_book_id', $book->id)->limit(3)->get();
        return view('site.shop.show', compact('book', 'related', 'courses'));
    }

    /** Related books: same category/exam/programme/subject, OMR sheets paired with exam prep, in stock, admin curation first. */
    protected function relatedBooks(Book $book)
    {
        $catIds = $book->categories->pluck('id')->push($book->category_id)->filter()->unique()->all();
        $related = Book::active()->where('stock', '>', 0)->where('id', '!=', $book->id)
            ->where(function ($q) use ($book, $catIds) {
                $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $catIds))
                    ->orWhere('programme_id', $book->programme_id)
                    ->orWhere('subject_id', $book->subject_id);
            })
            ->orderByDesc('is_featured')->limit(6)->get();

        // Pair OMR sheets with exam-preparation books (guide/question bank/model test).
        if (in_array($book->book_type, ['guide', 'question_bank', 'model_test'], true)) {
            $omr = Book::active()->where('stock', '>', 0)->where('book_type', 'omr')->limit(2)->get();
            $related = $related->merge($omr)->unique('id');
        }

        return $related->reject(fn ($b) => $b->id === $book->id)->take(6)->values();
    }

    public function add(Request $request)
    {
        $data = $request->validate(['book_id' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:20']);
        $book = Book::active()->find($data['book_id']);
        if (! $book || ! $book->orderable()) {
            return $request->expectsJson()
                ? response()->json(['message' => __('Sorry, this book is out of stock.')], 422)
                : back()->with('error', __('Sorry, this book is out of stock.'));
        }
        $count = Cart::add($book, (int) ($data['qty'] ?? 1));
        if ($request->expectsJson()) {
            return response()->json(['count' => $count, 'cart_url' => route('cart'), 'checkout_url' => route('checkout')]);
        }
        return $request->input('goto') === 'checkout' ? redirect()->route('checkout') : back()->with('success', __('Added to cart.'));
    }

    public function update(Request $request)
    {
        foreach ((array) $request->input('qty', []) as $id => $qty) {
            Cart::set((int) $id, (int) $qty);
        }
        if ($remove = $request->input('remove')) {
            Cart::set((int) $remove, 0);
        }
        if ($request->expectsJson()) {
            return $this->cartJson($remove ? __('Removed from cart.') : null);
        }
        return redirect()->route('cart')->with('success', __('Cart updated.'));
    }

    /** Fresh cart markup for the AJAX cart page, plus the header count and an optional toast message. */
    protected function cartJson(?string $message = null, bool $error = false)
    {
        $summary = Cart::summary(session('zone', 'inside'));

        return response()->json([
            'html' => view('site.shop.partials.cart-body', compact('summary'))->render(),
            'count' => $summary['count'],
            'heading' => $summary['count'] ? __(':n items ready for checkout', ['n' => num($summary['count'])]) : __('Your cart is empty'),
            'message' => $message,
            'error' => $error,
        ]);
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
            return $request->expectsJson() ? $this->cartJson(__('Coupon removed.')) : back()->with('success', __('Coupon removed.'));
        }
        $coupon = Coupon::where('code', $code)->first();
        $result = $coupon ? $coupon->discountFor(Cart::summary()['subtotal']) : __('This coupon code is not valid.');
        if (is_string($result)) {
            return $request->expectsJson() ? $this->cartJson($result, true) : back()->with('error', $result);
        }
        session(['coupon' => $code]);
        $message = __('Coupon applied: you save :amount.', ['amount' => money($result)]);
        return $request->expectsJson() ? $this->cartJson($message) : back()->with('success', $message);
    }

    public function checkout(Request $request)
    {
        if (! Cart::items()) {
            return redirect()->route('books.index')->with('error', __('Your cart is empty.'));
        }
        $zone = in_array($request->get('zone'), ['inside', 'outside'], true) ? $request->get('zone') : session('zone', 'inside');
        session(['zone' => $zone]);
        $summary = Cart::summary($zone);
        $methods = PaymentMethod::for('books');
        $user = $request->user();
        $codAllowed = (string) setting('cod_enabled', '1') === '1';
        $checkoutToken = (string) \Illuminate\Support\Str::uuid();
        session(['checkout_token' => $checkoutToken]);
        return view('site.shop.checkout', compact('summary', 'methods', 'user', 'zone', 'codAllowed', 'checkoutToken'));
    }

    public function placeOrder(Request $request)
    {
        if (! Cart::items()) {
            return redirect()->route('books.index')->with('error', __('Your cart is empty.'));
        }
        // One-time token so a double-click or back-and-resubmit cannot place the order twice.
        $expected = session('checkout_token');
        if ($expected && $request->filled('checkout_token') && $request->input('checkout_token') !== $expected) {
            return redirect()->route('books.index')->with('error', __('This order was already submitted. Please check your order history or track your order.'));
        }
        session()->forget('checkout_token');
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
