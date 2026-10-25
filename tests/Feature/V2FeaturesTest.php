<?php

namespace Tests\Feature;

use App\Models\AttemptAnswer;
use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Order;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\ExamRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Version 2 brief: unified sign-in, practice builder, quiz rules, shop bundle. */
class V2FeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_new_pages_render_in_bangla_by_default(): void
    {
        $this->get('/all-course')->assertOk()->assertSee('সকল কোর্স');
        $this->get('/practice')->assertOk()->assertSee('ফ্রি MCQ প্র্যাকটিস');
        $this->get('/shop')->assertOk()->assertSee('ভর্তি বই');
        $this->get('/faq')->assertOk();
        $this->get('/coaching')->assertRedirect('/all-course');
        $this->get('/publications')->assertRedirect('/shop');
    }

    public function test_phone_otp_sign_up_and_email_password_sign_in(): void
    {
        $this->post(route('auth.identify'), ['identifier' => '01755555555'])->assertRedirect(route('login'));
        $this->assertSame('otp', session('auth_flow.step'));
        DB::table('otp_codes')->where('identifier', '01755555555')->update(['code_hash' => Hash::make('123456')]);
        $this->post(route('auth.otp'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('auth.otp'), ['code' => '123456'])->assertRedirect(route('login'));
        $this->assertSame('name', session('auth_flow.step'));
        $this->post(route('auth.complete'), ['name' => 'Mitu Akter'])->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['phone' => '01755555555', 'name' => 'Mitu Akter', 'role' => 'student']);

        auth()->logout();
        $u = User::where('role', 'student')->whereNotNull('email')->first();
        $u->forceFill(['password' => Hash::make('Pass12345')])->save();
        $this->post(route('auth.identify'), ['identifier' => strtoupper($u->email)]);
        $this->assertSame('password', session('auth_flow.step'));
        $this->post(route('auth.password'), ['password' => 'wrong-pass'])->assertSessionHasErrors();
        $this->post(route('auth.password'), ['password' => 'Pass12345'])->assertRedirect();
        $this->assertAuthenticatedAs($u);
    }

    public function test_practice_builder_creates_private_set_with_instant_feedback(): void
    {
        $student = User::where('role', 'student')->first();
        $pharma = Subject::where('name', 'Pharmacology')->firstOrFail();
        $this->get('/practice')->assertOk()->assertSee('অ্যান্টিডোট');

        // Asking for more questions than the selection holds is refused with the available count.
        $this->actingAs($student)->post(route('practice.start'), [
            'track' => 'nursing_exam', 'sel' => [$pharma->id.'|অ্যান্টিডোট'], 'count' => 10, 'minutes' => 10,
            'negative' => '0.25', 'order' => 'sequential', 'mode' => 'practice',
        ])->assertSessionHas('error');
        $this->assertSame(0, PracticeSession::count());

        $res = $this->actingAs($student)->post(route('practice.start'), [
            'track' => 'nursing_exam', 'count' => 5, 'minutes' => 10,
            'negative' => '0.25', 'order' => 'sequential', 'mode' => 'practice',
        ]);
        $session = PracticeSession::latest('id')->firstOrFail();
        $exam = $session->exam;
        $this->assertTrue($exam->is_practice);
        $this->assertSame('practice', $exam->access);
        $this->assertCount(5, $session->question_ids);
        $attempt = ExamAttempt::where('exam_id', $exam->id)->firstOrFail();
        $res->assertRedirect(route('exams.take', $attempt->token));

        // Not listed anywhere public, and other students cannot open it.
        $this->get('/tests')->assertDontSee($exam->slug);
        $other = User::where('role', 'student')->where('id', '!=', $student->id)->first() ?? User::factory()->create(['role' => 'student']);
        $this->assertNotNull($exam->accessError($other));

        $q = Question::find($session->question_ids[0]);
        $wrong = ((int) $q->correct_option + 1) % count($q->options);
        $this->actingAs($student)->postJson(route('exams.answer', $attempt->token), ['question_id' => $q->id, 'option' => $wrong])
            ->assertOk()->assertJson(['correct' => (int) $q->correct_option, 'is_correct' => false]);
    }

    public function test_tab_switch_limit_auto_submits(): void
    {
        $student = User::where('role', 'student')->first();
        $exam = Exam::where('access', 'public')->whereHas('questions')->firstOrFail();
        $exam->update(['tab_switch_limit' => 2, 'max_attempts' => 5]);
        $attempt = ExamRunner::start($exam, $student);
        $this->actingAs($student)->postJson(route('exams.tab', $attempt->token))->assertJson(['closed' => false, 'count' => 1]);
        $this->postJson(route('exams.tab', $attempt->token))->assertJson(['closed' => true, 'count' => 2]);
        $attempt->refresh();
        $this->assertNotSame('in_progress', $attempt->status);
        $this->assertSame('tab_switch', $attempt->submit_reason);
        $this->assertSame(2, DB::table('tab_switch_logs')->where('exam_attempt_id', $attempt->id)->count());
    }

    public function test_question_penalty_overrides_exam_negative_mark(): void
    {
        $student = User::where('role', 'student')->first();
        $exam = Exam::where('access', 'public')->whereHas('questions')->firstOrFail();
        $exam->update(['negative_mark' => 0.25, 'max_attempts' => 5]);
        $qs = $exam->questions()->where('type', 'mcq')->take(2)->get();
        $qs[0]->update(['penalty' => 1]);
        $attempt = ExamRunner::start($exam->fresh(), $student);
        foreach ($qs as $q) {
            AttemptAnswer::create(['exam_attempt_id' => $attempt->id, 'question_id' => $q->id, 'selected_option' => ((int) $q->correct_option + 1) % count($q->options)]);
        }
        ExamRunner::finish($attempt);
        $this->assertEquals(1.25, (float) $attempt->fresh()->negative_marks);
    }

    public function test_bundled_book_order_created_on_approval(): void
    {
        $course = Course::where('fee', '>', 0)->firstOrFail();
        $book = Book::firstOrFail();
        $course->update(['bundled_book_id' => $book->id]);
        $student = User::where('role', 'student')->first();
        $e = Enrollment::create([
            'enrollment_no' => 'TST-0001', 'user_id' => $student->id, 'course_id' => $course->id, 'status' => 'pending',
            'amount' => $course->fee, 'payment_method' => 'bkash', 'transaction_id' => 'TRXBUNDLE1',
            'admission' => ['district' => 'Dhaka', 'address' => 'House 1, Mirpur'],
        ]);
        $this->actingAs(User::where('role', 'super_admin')->first());
        EnrollmentService::approve($e, null, null, null);
        EnrollmentService::approve($e->fresh(), null, null, null);
        $orders = Order::where('enrollment_id', $e->id)->get();
        $this->assertCount(1, $orders);
        $this->assertSame('included', $orders[0]->payment_method);
        $this->assertSame('inside', $orders[0]->delivery_zone);
        $this->assertSame($book->id, $orders[0]->items->first()->book_id);
    }

    public function test_student_dashboard_and_lecture_page(): void
    {
        $e = Enrollment::where('status', 'approved')->firstOrFail();
        $this->actingAs($e->user)->get(route('student.dashboard'))->assertOk()->assertSee('বিষয়ভিত্তিক নির্ভুলতা');
        $this->get(route('student.courses.show', $e))->assertOk()->assertSee('লেকচার নং-');
        $lesson = $e->course->modules()->first()->lessons()->first();
        $this->get(route('student.lessons.show', $lesson))->assertOk();
        $this->postJson(route('student.lessons.position', $lesson), ['seconds' => 95])->assertOk();
        $this->assertDatabaseHas('lesson_progress', ['user_id' => $e->user_id, 'lesson_id' => $lesson->id, 'position_seconds' => 95]);
    }
}
