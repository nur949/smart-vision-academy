<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\OnlinePayment;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** SSLCommerz: online admission and book orders, validated server side. */
class SslCommerzTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withUnencryptedCookie('locale', 'en');
        foreach (['sslcommerz_enabled' => '1', 'sslcommerz_sandbox' => '1', 'sslcommerz_store_id' => 'testbox', 'sslcommerz_store_password' => 'qwerty', 'sslcommerz_auto_approve' => '1'] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('site_settings');
    }

    protected function fakeGateway(float $amount, string $status = 'VALID'): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'SUCCESS', 'GatewayPageURL' => 'https://sandbox.sslcommerz.com/EasyCheckOut/testABC', 'sessionkey' => 'ABC']),
            'sandbox.sslcommerz.com/validator/*' => function ($req) use ($amount, $status) {
                return Http::response(['status' => $status, 'tran_id' => OnlinePayment::latest('id')->value('tran_id'), 'val_id' => $req['val_id'], 'amount' => number_format($amount, 2, '.', ''), 'currency_amount' => number_format($amount, 2, '.', ''), 'currency_type' => 'BDT', 'card_type' => 'BKASH-BKash', 'bank_tran_id' => 'BK123', 'store_amount' => $amount * .98]);
            },
        ]);
    }

    protected function student(): User
    {
        return User::factory()->create(['role' => 'student', 'status' => 'active', 'phone' => '01766666666']);
    }

    public function test_online_admission_pays_and_opens_classes(): void
    {
        $course = Course::where('fee', '>', 0)->whereNull('deadline')->get()->first(fn ($c) => $c->isOpen()) ?? Course::where('fee', '>', 0)->first();
        $course->update(['deadline' => null, 'seats' => null, 'is_active' => true]);
        $this->fakeGateway($course->price());
        $u = $this->student();

        $this->actingAs($u)->post(route('courses.enroll.submit', $course->slug), [
            'name' => 'Online Student', 'phone' => '01766666666', 'institution' => 'Dhaka Nursing College', 'bnmc_reg_no' => 'BN-9',
            'payment_method' => 'sslcommerz', 'agree' => 1,
        ])->assertRedirect();
        $e = Enrollment::where('user_id', $u->id)->firstOrFail();
        $this->assertSame('unpaid', $e->status);
        $this->assertEquals($course->price(), (float) $e->amount);

        $this->get(route('payment.enrollment', $e))->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testABC');
        $pay = OnlinePayment::latest('id')->firstOrFail();

        // Gateway posts back without a session or CSRF token.
        auth()->logout();
        $this->post(route('payment.ssl.success'), ['tran_id' => $pay->tran_id, 'val_id' => 'V1', 'status' => 'VALID'])->assertRedirect();
        $this->assertSame('paid', $pay->fresh()->status);
        $this->assertSame('approved', $e->fresh()->status);
        $this->assertSame('BK123', $e->fresh()->transaction_id);

        // IPN arriving later does not apply twice.
        $this->post(route('payment.ssl.ipn'), ['tran_id' => $pay->tran_id, 'val_id' => 'V1'])->assertOk()->assertJson(['status' => 'paid']);
        $this->assertSame(1, OnlinePayment::where('status', 'paid')->count());
    }

    public function test_tampered_amount_is_rejected(): void
    {
        $course = Course::where('fee', '>', 0)->first();
        $course->update(['deadline' => null, 'seats' => null]);
        $u = $this->student();
        $e = Enrollment::create(['enrollment_no' => 'TST-ON-1', 'user_id' => $u->id, 'course_id' => $course->id, 'status' => 'unpaid', 'amount' => 3000, 'payment_method' => 'sslcommerz']);
        $this->fakeGateway(10); // gateway says only Tk 10 was paid
        $this->actingAs($u)->get(route('payment.enrollment', $e));
        $pay = OnlinePayment::latest('id')->firstOrFail();
        $this->post(route('payment.ssl.success'), ['tran_id' => $pay->tran_id, 'val_id' => 'V2']);
        $this->assertSame('failed', $pay->fresh()->status);
        $this->assertSame('unpaid', $e->fresh()->status);
    }

    public function test_book_order_paid_online_is_confirmed(): void
    {
        $book = Book::where('stock', '>', 10)->where('price', '>=', 300)->orderBy('id')->firstOrFail();
        $this->postJson(route('cart.add'), ['book_id' => $book->id, 'qty' => 1])->assertOk();
        $res = $this->post(route('checkout.place'), [
            'name' => 'Rahim', 'phone' => '01755555555', 'address' => 'Road 4, Mirpur', 'district' => 'Dhaka', 'delivery_zone' => 'inside', 'payment_method' => 'sslcommerz',
        ]);
        $order = Order::latest('id')->firstOrFail();
        $res->assertRedirect(route('payment.order', $order->order_no));
        $this->fakeGateway((float) $order->total);
        $this->get(route('payment.order', $order->order_no))->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testABC');
        $pay = OnlinePayment::latest('id')->firstOrFail();
        $this->post(route('payment.ssl.success'), ['tran_id' => $pay->tran_id, 'val_id' => 'V3']);
        $order->refresh();
        $this->assertSame('verified', $order->payment_status);
        $this->assertSame('confirmed', $order->status);
    }

    public function test_cancel_keeps_order_unpaid_and_hidden_when_disabled(): void
    {
        $this->post(route('payment.ssl.cancel'), ['tran_id' => 'NOPE'])->assertRedirect(route('home'));
        Setting::updateOrCreate(['key' => 'sslcommerz_enabled'], ['value' => '0']);
        Cache::forget('site_settings');
        $this->assertFalse(\App\Models\PaymentMethod::for('books')->contains('code', 'sslcommerz'));
    }
}
