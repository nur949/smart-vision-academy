<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Notice;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Programme;
use App\Models\Resource;
use App\Models\Slider;
use App\Models\User;
use App\Services\Admissions;
use App\Services\Cart;
use App\Services\ExamRunner;
use App\Services\Orders;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Mobile API v1. Authentication: Laravel Sanctum bearer tokens
 * (POST /api/v1/auth/login returns a token). Same data and rules as the website.
 */
class V1Controller extends Controller
{
    /* ---------------- App config and catalogue ---------------- */

    public function config()
    {
        return [
            'name' => setting('site_name', 'Smart Vision Academy'), 'logo' => logo_url(), 'phone' => setting('phone'),
            'whatsapp' => setting('whatsapp'), 'email' => setting('email'), 'address' => setting('address'),
            'currency' => setting('currency_symbol', 'Tk'),
            'delivery' => ['inside' => (float) setting('delivery_inside', 70), 'outside' => (float) setting('delivery_outside', 130), 'free_over' => setting('free_delivery_over') ? (float) setting('free_delivery_over') : null, 'cod' => (string) setting('cod_enabled', '1') === '1'],
            'payment_methods' => PaymentMethod::active()->ordered()->get()->map(fn ($m) => ['code' => $m->code, 'name' => $m->name, 'account_type' => $m->account_type, 'account_number' => $m->account_number, 'account_name' => $m->account_name, 'instructions' => $m->instructions, 'logo' => media($m->logo), 'needs_transaction' => $m->needs_transaction, 'for' => ['courses' => $m->for_courses, 'books' => $m->for_books, 'training' => $m->for_training]]),
            'districts' => \App\Models\Taxonomy::DISTRICTS,
        ];
    }

    public function home()
    {
        return [
            'banners' => Slider::active()->ordered()->get()->map(fn ($s) => ['title' => $s->title, 'subtitle' => $s->subtitle, 'image' => media($s->image), 'url' => $s->button_url]),
            'categories' => $this->categoryTree('course'),
            'courses' => Course::active()->with('category')->orderByDesc('is_featured')->ordered()->limit(8)->get()->map(fn ($c) => Present::course($c)),
            'exams' => Exam::listed()->where('access', 'public')->withCount('questions')->latest()->limit(6)->get()->map(fn ($x) => Present::exam($x)),
            'books' => Book::active()->with('category')->orderByDesc('is_featured')->ordered()->limit(8)->get()->map(fn ($b) => Present::book($b)),
            'notices' => Notice::current()->orderByDesc('is_pinned')->latest()->limit(6)->get()->map(fn ($n) => Present::notice($n)),
        ];
    }

    public function categories(Request $request)
    {
        return ['data' => $this->categoryTree($request->get('type') === 'book' ? 'book' : 'course'), 'programmes' => Programme::active()->with('years')->ordered()->get()->map(fn ($p) => ['id' => $p->id, 'slug' => $p->slug, 'name' => $p->name, 'years' => $p->years->map->only(['id', 'name'])])];
    }

    protected function categoryTree(string $type)
    {
        return Category::active()->ofType($type)->whereNull('parent_id')->with(['children' => fn ($q) => $q->active()])->ordered()->get()
            ->map(fn ($g) => ['id' => $g->id, 'slug' => $g->slug, 'name' => $g->name, 'icon' => $g->icon, 'color' => $g->color, 'children' => $g->children->map->only(['id', 'slug', 'name'])]);
    }

    public function courses(Request $request)
    {
        $q = Course::active()->with('category');
        if ($c = $request->get('category')) {
            $cat = Category::where('slug', $c)->first();
            $q->whereIn('category_id', $cat ? $cat->familyIds() : [0]);
        }
        if ($p = $request->get('programme_id')) {
            $q->where('programme_id', $p);
        }
        if ($s = trim((string) $request->get('q'))) {
            $q->where('title', 'like', "%$s%");
        }
        $page = $q->orderByDesc('is_featured')->ordered()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($c) => Present::course($c)), 'meta' => $this->meta($page)];
    }

    public function course(string $slug)
    {
        $c = Course::active()->where('slug', $slug)->with(['category', 'programme', 'year', 'subject', 'instructor', 'openBatches', 'modules' => fn ($q) => $q->active()->whereNull('batch_id')->with(['lessons' => fn ($l) => $l->active()])])->firstOrFail();
        $mine = auth('sanctum')->user()?->enrollments()->where('course_id', $c->id)->latest()->first();
        return ['data' => Present::course($c, true), 'my_enrollment' => $mine ? Present::enrollment($mine) : null];
    }

    public function books(Request $request)
    {
        $q = Book::active()->with('category');
        if ($c = $request->get('category')) {
            $cat = Category::where('slug', $c)->first();
            $q->whereIn('category_id', $cat ? $cat->familyIds() : [0]);
        }
        if ($t = $request->get('type')) {
            $q->where('book_type', $t);
        }
        if ($s = trim((string) $request->get('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('author', 'like', "%$s%")->orWhere('isbn', 'like', "%$s%"));
        }
        $page = $q->orderByDesc('is_featured')->ordered()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($b) => Present::book($b)), 'meta' => $this->meta($page)];
    }

    public function book(string $slug)
    {
        return ['data' => Present::book(Book::active()->where('slug', $slug)->with(['category', 'resources'])->firstOrFail(), true)];
    }

    public function notices(Request $request)
    {
        $page = Notice::current()->when($request->get('category'), fn ($q, $c) => $q->where('category', $c))->orderByDesc('is_pinned')->latest()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($n) => Present::notice($n)), 'meta' => $this->meta($page)];
    }

    public function notice(string $slug)
    {
        return ['data' => Present::notice(Notice::published()->where('is_public', true)->where('slug', $slug)->firstOrFail(), true)];
    }

    public function resources(Request $request)
    {
        $page = Resource::listed()->when($request->get('type'), fn ($q, $t) => $q->where('type', $t))->latest()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($r) => Present::resource($r)), 'meta' => $this->meta($page)];
    }

    public function resource(Request $request, string $slug)
    {
        $r = Resource::where('slug', $slug)->with('exam')->firstOrFail();
        $err = $r->accessError(auth('sanctum')->user());
        if ($err) {
            return response()->json(['message' => $err === 'login' ? 'Login required.' : $err, 'code' => $err === 'login' ? 'login_required' : 'no_access'], $err === 'login' ? 401 : 403);
        }
        $r->increment('view_count');
        return ['data' => Present::resource($r)];
    }

    public function resourceFile(Request $request, string $slug)
    {
        $r = Resource::where('slug', $slug)->firstOrFail();
        abort_if($r->accessError(auth('sanctum')->user()), 403);
        $abs = Uploader::absolute($r->file);
        abort_unless($abs, 404);
        $r->increment('download_count');
        return response()->file($abs);
    }

    /* ---------------- Auth and profile ---------------- */

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120', 'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190|unique:users,email',
            'password' => ['required', Password::min(8)->letters()->numbers()], 'device_name' => 'nullable|string|max:100',
        ]);
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('Enter a valid Bangladeshi mobile number.')]);
        }
        if (User::where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => __('This mobile number already has an account.')]);
        }
        $user = User::create(['name' => clean_dashes($data['name']), 'phone' => $phone, 'email' => $data['email'] ?? null, 'password' => Hash::make($data['password']), 'role' => 'student', 'status' => 'active']);
        return response()->json(['token' => $user->createToken($data['device_name'] ?? 'android')->plainTextToken, 'user' => Present::user($user)], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string|max:200', 'device_name' => 'nullable|string|max:100']);
        $user = filter_var($data['login'], FILTER_VALIDATE_EMAIL)
            ? User::where('email', $data['login'])->first()
            : User::where('phone', bd_phone($data['login']) ?? $data['login'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isStudent()) {
            throw ValidationException::withMessages(['login' => __('Mobile/email or password is not correct.')]);
        }
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['login' => __('Your account is suspended. Please contact support.')]);
        }
        $user->forceFill(['last_login_at' => now()])->save();
        return ['token' => $user->createToken($data['device_name'] ?? 'android')->plainTextToken, 'user' => Present::user($user)];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return ['ok' => true];
    }

    public function me(Request $request)
    {
        $u = $request->user();
        return ['user' => Present::user($u), 'unread_notifications' => $u->unreadNotifications()->count()];
    }

    public function updateMe(Request $request)
    {
        $u = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:120', 'email' => 'nullable|email|max:190|unique:users,email,'.$u->id,
            'institution' => 'nullable|string|max:190', 'bnmc_reg_no' => 'nullable|string|max:60', 'district' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:500', 'gender' => 'nullable|in:female,male,other', 'date_of_birth' => 'nullable|date|before:today',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'current_password' => 'nullable|required_with:password|current_password:sanctum', 'password' => ['nullable', Password::min(8)->letters()->numbers()],
        ]);
        $u->fill(collect($data)->except(['avatar', 'password', 'current_password'])->all());
        if ($request->hasFile('avatar')) {
            Uploader::delete($u->avatar);
            $u->avatar = Uploader::store($request->file('avatar'), 'avatars');
        }
        if (! empty($data['password'])) {
            $u->password = Hash::make($data['password']);
        }
        $u->save();
        return ['user' => Present::user($u)];
    }

    public function notifications(Request $request)
    {
        $page = $request->user()->notifications()->paginate(30);
        return ['data' => $page->getCollection()->map(fn ($n) => ['id' => $n->id, 'read' => (bool) $n->read_at, 'created_at' => $n->created_at->toIso8601String()] + $n->data), 'meta' => $this->meta($page)];
    }

    public function readNotifications(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();
        return ['ok' => true];
    }

    /* ---------------- Enrollment and LMS ---------------- */

    public function enroll(Request $request, string $slug)
    {
        $course = Course::active()->where('slug', $slug)->firstOrFail();
        $e = Admissions::apply($request->user(), $course, $request->except('payment_proof'), $request->file('payment_proof'));
        return response()->json(['data' => Present::enrollment($e->load(['course', 'batch'])), 'message' => 'Application submitted. Access opens after payment verification.'], 201);
    }

    public function enrollments(Request $request)
    {
        return ['data' => $request->user()->enrollments()->with(['course.category', 'batch'])->latest()->get()->map(fn ($e) => Present::enrollment($e))];
    }

    public function learning(Request $request, Enrollment $enrollment)
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);
        if (! $enrollment->grantsAccess()) {
            return response()->json(['message' => __('Access opens after payment verification, or has ended.'), 'code' => 'no_access'], 403);
        }
        $modules = $enrollment->course->modules()->active()->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))->with(['lessons' => fn ($q) => $q->available()])->get();
        $done = LessonProgress::where('user_id', $request->user()->id)->whereNotNull('completed_at')->pluck('lesson_id')->all();
        return [
            'enrollment' => Present::enrollment($enrollment->load(['course', 'batch'])),
            'modules' => $modules->map(fn ($m) => ['id' => $m->id, 'title' => $m->title, 'lessons' => $m->lessons->map(fn ($l) => Present::lesson($l, false, in_array($l->id, $done, true)))->values()]),
            'exams' => Exam::where('is_active', true)->where('course_id', $enrollment->course_id)->withCount('questions')->get()->map(fn ($x) => Present::exam($x)),
            'notices' => Notice::forEnrollments(collect([$enrollment]))->latest()->limit(20)->get()->map(fn ($n) => Present::notice($n, true)),
        ];
    }

    public function lesson(Request $request, Lesson $lesson)
    {
        $this->lessonAccess($request, $lesson);
        LessonProgress::updateOrCreate(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id], ['viewed_at' => now()]);
        $done = LessonProgress::where('user_id', $request->user()->id)->where('lesson_id', $lesson->id)->whereNotNull('completed_at')->exists();
        return ['data' => Present::lesson($lesson->load('exam'), true, $done), 'watermark' => $request->user()->name.' '.$request->user()->phone];
    }

    public function completeLesson(Request $request, Lesson $lesson)
    {
        $this->lessonAccess($request, $lesson);
        $p = LessonProgress::firstOrNew(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);
        $p->completed_at = $request->boolean('undo') ? null : now();
        $p->viewed_at = $p->viewed_at ?? now();
        $p->save();
        return ['completed' => (bool) $p->completed_at];
    }

    public function lessonFile(Request $request, Lesson $lesson)
    {
        $this->lessonAccess($request, $lesson);
        $abs = Uploader::absolute($lesson->file);
        abort_unless($abs, 404);
        return response()->file($abs, ['Cache-Control' => 'private, no-store']);
    }

    protected function lessonAccess(Request $request, Lesson $lesson): void
    {
        abort_unless($lesson->isAvailable() && $lesson->module?->is_active, 404);
        $ok = $request->user()->activeEnrollments()->where('course_id', $lesson->module->course_id)
            ->when($lesson->module->batch_id, fn ($q) => $q->where('batch_id', $lesson->module->batch_id))->exists();
        abort_unless($ok, 403, 'This lesson is only for approved students of the course.');
    }

    /* ---------------- Exams ---------------- */

    public function exams(Request $request)
    {
        $page = Exam::listed()->whereIn('access', ['public', 'login', 'course'])->withCount('questions')->having('questions_count', '>', 0)->latest()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($x) => Present::exam($x)), 'meta' => $this->meta($page)];
    }

    public function exam(string $slug)
    {
        $x = Exam::where('slug', $slug)->where('is_active', true)->withCount('questions')->firstOrFail();
        $u = auth('sanctum')->user();
        return ['data' => Present::exam($x), 'can_start' => $x->accessError($u) === null, 'reason' => $x->accessError($u)];
    }

    public function startExam(Request $request, string $slug)
    {
        $exam = Exam::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $user = auth('sanctum')->user();
        $guest = [];
        if (! $user) {
            $data = $request->validate(['guest_name' => 'required|string|max:120', 'guest_phone' => 'required|string|max:20', 'guest_email' => 'nullable|email']);
            $phone = bd_phone($data['guest_phone']);
            if (! $phone) {
                throw ValidationException::withMessages(['guest_phone' => __('Enter a valid Bangladeshi mobile number.')]);
            }
            $guest = ['guest_name' => clean_dashes($data['guest_name']), 'guest_phone' => $phone, 'guest_email' => $data['guest_email'] ?? null];
        }
        $attempt = ExamRunner::start($exam, $user, $guest, $request->ip());
        return response()->json(['data' => Present::attempt($attempt->load('exam'), true)], 201);
    }

    public function attempt(Request $request, string $token)
    {
        $a = $this->apiAttempt($request, $token);
        if ($a->status === 'in_progress' && $a->secondsLeft() <= 0) {
            $a = ExamRunner::finish($a);
        }
        return ['data' => Present::attempt($a, $a->status === 'in_progress')];
    }

    public function answer(Request $request, string $token)
    {
        $a = $this->apiAttempt($request, $token);
        $data = $request->validate(['question_id' => 'required|integer', 'option' => 'nullable|integer|min:0|max:9', 'text' => 'nullable|string|max:20000']);
        $vals = [];
        if ($request->exists('option')) {
            $vals['selected_option'] = $data['option'] ?? null;
        }
        if ($request->exists('text')) {
            $vals['answer_text'] = clean_dashes((string) ($data['text'] ?? ''));
        }
        if (! ExamRunner::save($a, (int) $data['question_id'], $vals)) {
            return response()->json(['message' => __('Time is over.'), 'code' => 'closed'], 409);
        }
        return ['saved' => true, 'seconds_left' => $a->secondsLeft()];
    }

    public function submitExam(Request $request, string $token)
    {
        $a = ExamRunner::finish($this->apiAttempt($request, $token));
        return ['data' => Present::attempt($a)];
    }

    public function myAttempts(Request $request)
    {
        $page = $request->user()->attempts()->with('exam')->latest()->paginate(30);
        return ['data' => $page->getCollection()->map(fn ($a) => Present::attempt($a)), 'meta' => $this->meta($page)];
    }

    protected function apiAttempt(Request $request, string $token): ExamAttempt
    {
        $a = ExamAttempt::where('token', $token)->with('exam')->firstOrFail();
        if ($a->user_id) {
            abort_unless(auth('sanctum')->id() === $a->user_id, 403);
        }
        return $a;
    }

    /* ---------------- Orders ---------------- */

    public function quote(Request $request)
    {
        $data = $request->validate(['items' => 'required|array|min:1', 'items.*.book_id' => 'required|integer', 'items.*.quantity' => 'required|integer|min:1|max:20', 'delivery_zone' => 'nullable|in:inside,outside', 'coupon_code' => 'nullable|string|max:40']);
        $items = collect($data['items'])->mapWithKeys(fn ($i) => [(int) $i['book_id'] => (int) $i['quantity']])->all();
        $s = Cart::summary($data['delivery_zone'] ?? 'inside', $items, isset($data['coupon_code']) ? strtoupper($data['coupon_code']) : null);
        return [
            'lines' => collect($s['lines'])->map(fn ($l) => ['book' => Present::book($l['book']), 'quantity' => $l['qty'], 'price' => $l['price'], 'total' => $l['total']]),
            'subtotal' => $s['subtotal'], 'delivery_charge' => $s['delivery'], 'discount' => $s['discount'], 'total' => $s['total'],
            'coupon_error' => $s['coupon_error'], 'problems' => array_values($s['problems']), 'cod_allowed' => Orders::codAllowed($data['delivery_zone'] ?? 'inside'),
        ];
    }

    public function placeOrder(Request $request)
    {
        $request->validate(['items' => 'required|array|min:1', 'items.*.book_id' => 'required|integer', 'items.*.quantity' => 'required|integer|min:1|max:20']);
        $items = collect($request->input('items'))->mapWithKeys(fn ($i) => [(int) $i['book_id'] => (int) $i['quantity']])->all();
        $input = $request->except(['items', 'payment_proof']);
        if (! empty($input['coupon_code'])) {
            $input['coupon_code'] = strtoupper($input['coupon_code']);
        }
        $order = Orders::place($items, $input, auth('sanctum')->user(), $request->file('payment_proof'));
        return response()->json(['data' => Present::order($order->load('items'))], 201);
    }

    public function myOrders(Request $request)
    {
        $page = $request->user()->orders()->with('items')->latest()->paginate(20);
        return ['data' => $page->getCollection()->map(fn ($o) => Present::order($o)), 'meta' => $this->meta($page)];
    }

    public function trackOrder(Request $request)
    {
        $request->validate(['order' => 'required|string', 'phone' => 'required|string']);
        $o = Order::where('order_no', strtoupper($request->get('order')))->where('phone', bd_phone($request->get('phone')) ?? '-')->with('items')->first();
        return $o ? ['data' => Present::order($o)] : response()->json(['message' => __('Order not found.')], 404);
    }

    protected function meta($page): array
    {
        return ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()];
    }
}
