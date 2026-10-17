<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\Couriers;
use App\Support\DeviceLimit;
use App\Support\TakaWords;
use App\Support\TrxGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Local production rules: one TrxID per payment, device limit, invoice words, couriers. */
class BangladeshFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_transaction_id_cannot_be_reused_across_modules(): void
    {
        $trx = Enrollment::whereNotNull('transaction_id')->whereNotIn('status', ['rejected', 'cancelled'])->value('transaction_id');
        $this->assertNotEmpty($trx);
        $this->assertTrue(TrxGuard::inUse($trx));
        $this->assertTrue(TrxGuard::inUse(strtolower($trx)));
        $this->assertFalse(TrxGuard::inUse('NEVERUSED123'));

        // A book order paid with the same bKash TrxID is refused.
        $book = \App\Models\Book::where('stock', '>', 0)->first();
        $this->post(route('cart.add'), ['book_id' => $book->id, 'qty' => 1]);
        $this->post(route('checkout.place'), [
            'name' => 'Karim', 'phone' => '01812345678', 'address' => 'Mirpur 10', 'district' => 'Dhaka', 'delivery_zone' => 'inside',
            'payment_method' => 'bkash', 'sender_number' => '01812345678', 'transaction_id' => $trx,
        ])->assertSessionHasErrors('transaction_id');
    }

    public function test_device_limit_signs_out_oldest_sessions(): void
    {
        config(['session.driver' => 'database']);
        $student = User::where('role', 'student')->first();
        foreach (range(1, 4) as $i) {
            DB::table('sessions')->insert(['id' => 'old-'.$i, 'user_id' => $student->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'Chrome Android', 'payload' => '', 'last_activity' => now()->subMinutes(10 * $i)->timestamp]);
        }
        $dropped = DeviceLimit::enforce($student, 'current-session');
        $this->assertSame(3, $dropped);
        $this->assertSame(['old-1'], DB::table('sessions')->where('user_id', $student->id)->pluck('id')->all());
    }

    public function test_amount_in_words_and_courier_links(): void
    {
        $this->assertSame('Twelve lakh fifty thousand taka only', TakaWords::convert(1250000));
        $this->assertSame('Three hundred eighty taka and fifty paisa only', TakaWords::convert(380.5));
        $this->assertStringContainsString('SFX123', Couriers::trackingUrl('Steadfast', 'SFX123'));
        $this->assertNull(Couriers::trackingUrl('Sundarban Courier', 'X1'));
        $this->get('/manifest.webmanifest')->assertOk()->assertJsonPath('display', 'standalone');
    }
}
