<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Smart navbar endpoints: live search, mini cart, AJAX sign-in, notification bell. */
class NavbarTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_live_search_returns_grouped_results(): void
    {
        // Group labels follow the visitor's language (Bangla by default, English via the locale cookie).
        $this->getJson('/nav/suggest?q=bnmc')->assertOk()
            ->assertJsonPath('groups.0.label', 'কোর্স')
            ->assertJsonStructure(['groups' => [['label', 'items' => [['title', 'meta', 'url']]]], 'all']);
        $this->withCredentials()->withUnencryptedCookie('locale', 'en')->getJson('/nav/suggest?q=bnmc')->assertOk()
            ->assertJsonPath('groups.0.label', 'Courses');
        $this->getJson('/nav/suggest?q=a')->assertOk()->assertJsonPath('groups', []);
    }

    public function test_mini_cart_add_and_remove(): void
    {
        $book = Book::where('stock', '>', 0)->first();
        $this->postJson(route('cart.add'), ['book_id' => $book->id, 'qty' => 2])->assertOk()->assertJsonPath('count', 2);
        $this->getJson('/nav/cart')->assertOk()->assertJsonPath('count', 2)->assertJsonPath('items.0.id', $book->id);
        $this->postJson('/nav/cart/remove', ['book_id' => $book->id])->assertOk()->assertJsonPath('count', 0);
    }

    public function test_ajax_login_returns_redirect_or_errors(): void
    {
        $this->postJson(route('login.submit'), ['login' => '01800000000', 'password' => 'wrong-password'])
            ->assertStatus(422)->assertJsonValidationErrors('login');

        $student = User::where('role', 'student')->first();
        $student->forceFill(['password' => bcrypt('Student123')])->save();
        $this->postJson(route('login.submit'), ['login' => $student->phone, 'password' => 'Student123'])
            ->assertOk()->assertJsonPath('ok', true)->assertJson(['redirect' => route('student.dashboard')]);
    }

    public function test_notification_bell_requires_login(): void
    {
        $this->getJson('/nav/notifications')->assertStatus(401);
        $student = User::where('role', 'student')->first();
        $this->actingAs($student)->getJson('/nav/notifications')->assertOk()->assertJsonStructure(['unread', 'items', 'all']);
    }

    public function test_header_shows_user_menu_for_guests_and_members(): void
    {
        // Logged out (Bangla by default): courses, shop, notice, contact, search and the log in button.
        $this->get('/')->assertOk()
            ->assertSee('সকল কোর্স')->assertSee('শপ')->assertSee('নোটিশ')->assertSee('যোগাযোগ')
            ->assertSee('লগ ইন')->assertSee('x-data="navSearch"', false)->assertDontSee('x-data="notifBell"', false);

        // Logged in: dashboard menu, MCQ practice with the free badge, bell and avatar menu.
        $student = User::where('role', 'student')->first();
        $this->actingAs($student)->get('/')->assertOk()
            ->assertSee('ড্যাশবোর্ড')->assertSee('MCQ প্র্যাকটিস')->assertSee('x-data="notifBell"', false)
            ->assertSee($student->name)->assertSee('লগ আউট');
    }

    public function test_language_toggle_switches_to_english(): void
    {
        $this->get('/locale/en')->assertRedirect()->assertCookie('locale', 'en', false);
        $this->withUnencryptedCookie('locale', 'en')->get('/')->assertOk()->assertSee('All courses')->assertSee('Log in')->assertDontSee('সকল কোর্স');
        $this->get('/locale/xx')->assertNotFound();
    }
}
