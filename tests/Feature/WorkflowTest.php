<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\Order;
use App\Models\QrCode;
use App\Models\Question;
use App\Models\Resource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** End-to-end business workflows from the Phase 1 acceptance table. */
class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        // Assertions below use the English copy; the site defaults to Bangla.
        $this->withUnencryptedCookie('locale', 'en');
    }

    public function test_public_pages_render(): void
    {
        $course = Course::first();
        $book = Book::first();
        $exam = Exam::where('access', 'public')->first();
        foreach (['/', '/about', '/all-course', '/shop', '/practice', '/faq', '/tests', '/free-resources', '/career', '/training', '/research-consultancy', '/notices', '/contact', '/search?q=nursing', '/login', '/track-order', '/result', '/sitemap.xml', '/robots.txt', '/privacy-policy',
            route('courses.show', $course->slug), route('books.show', $book->slug), route('exams.show', $exam->slug)] as $u) {
            $this->get($u)->assertOk();
        }
    }

    public function test_registration_enrollment_approval_and_lms_access(): void
    {
        $this->post(route('register.submit'), ['name' => 'Rina Khatun', 'phone' => '01712345678', 'email' => 'rina@example.com', 'password' => 'Pass12345', 'password_confirmation' => 'Pass12345', 'agree' => 1])
            ->assertRedirect(route('student.dashboard'));
        $student = User::where('phone', '01712345678')->firstOrFail();

        $course = Course::where('code', 'BNMC-LIC-01')->first();
        $this->get(route('courses.enroll', $course->slug))->assertOk();
        $this->post(route('courses.enroll.submit', $course->slug), [
            'name' => 'Rina Khatun', 'phone' => '01712345678', 'institution' => 'Mymensingh Nursing College', 'bnmc_reg_no' => 'BN-1234',
            'payment_method' => 'bkash', 'sender_number' => '01712345678', 'transaction_id' => 'abc123xyz', 'amount' => $course->price(), 'agree' => 1,
            'payment_proof' => UploadedFile::fake()->image('proof.jpg'),
        ])->assertRedirect(route('student.dashboard'));

        $e = Enrollment::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('pending', $e->status);
        $this->assertSame('ABC123XYZ', $e->transaction_id);
        $this->assertStringStartsWith('private/', $e->payment_proof);

        // Payment submission alone does not open the LMS.
        $this->get(route('student.courses.show', $e))->assertRedirect(route('student.dashboard'));
        $lesson = Lesson::whereHas('module', fn ($q) => $q->where('course_id', $course->id))->first();
        $this->get(route('student.lessons.show', $lesson))->assertForbidden();

        // Duplicate transaction IDs are refused.
        $other = Course::where('code', 'ADM-NUR-27')->first();
        $this->post(route('courses.enroll.submit', $other->slug), ['name' => 'Rina', 'phone' => '01712345678', 'institution' => 'X', 'payment_method' => 'bkash', 'sender_number' => '01712345678', 'transaction_id' => 'ABC123XYZ', 'amount' => 100, 'agree' => 1])
            ->assertSessionHasErrors('transaction_id');

        // Coaching admin requests a correction, student fixes it, admin approves.
        $coach = User::where('role', 'coaching_admin')->first();
        $this->actingAs($coach)->post(route('admin.enrollments.action', $e), ['action' => 'correction', 'note' => 'Transaction not found'])->assertSessionHas('success');
        $this->assertSame('correction', $e->fresh()->status);
        $this->actingAs($student)->put(route('student.enrollments.update', $e), ['payment_method' => 'bkash', 'transaction_id' => 'NEWTRX999', 'amount' => $course->price(), 'sender_number' => '01712345678'])->assertRedirect(route('student.dashboard'));
        $this->assertSame('pending', $e->fresh()->status);

        $batch = $course->batches()->first();
        $this->actingAs($coach)->post(route('admin.enrollments.action', $e), ['action' => 'approve', 'batch_id' => $batch->id])->assertSessionHas('success');
        $e->refresh();
        $this->assertSame('approved', $e->status);
        $this->assertNotNull($e->access_ends_at);
        $this->assertTrue($student->fresh()->notifications()->exists());

        $this->actingAs($student)->get(route('student.courses.show', $e))->assertOk();
        $this->get(route('student.lessons.show', $lesson))->assertOk();
        $this->post(route('student.lessons.complete', $lesson))->assertSessionHas('success');
        $this->assertGreaterThan(0, $e->fresh()->progress());
        $this->post(route('student.discussion.post', $e), ['body' => 'When is the next live class?'])->assertRedirect();
        $this->get(route('student.dashboard'))->assertOk();
        $this->get(route('student.exams'))->assertOk();
        $this->get(route('student.orders'))->assertOk();
        $this->get(route('student.notifications'))->assertOk();
        $this->get(route('student.profile'))->assertOk();

        // Expired access closes the LMS again.
        $e->forceFill(['access_ends_at' => now()->subMinute()])->save();
        $this->get(route('student.lessons.show', $lesson))->assertForbidden();

        // Course-restricted resources stay closed to non-enrolled users.
        $restricted = Resource::where('access', 'course')->first();
        $outsider = User::factory()->create(['phone' => '01799999999']);
        $this->actingAs($outsider)->get(route('resources.file', $restricted->slug))->assertForbidden();
    }

    public function test_public_mcq_exam_scoring_merit_and_negative_marking(): void
    {
        $exam = Exam::where('slug', 'general-knowledge-and-english-quick-test')->first();
        $exam->update(['negative_mark' => 0.5, 'shuffle_options' => true]);

        $this->post(route('exams.start', $exam->slug), ['guest_name' => 'Guest One', 'guest_phone' => '01711111111'])->assertRedirect();
        $attempt = ExamAttempt::latest('id')->first();
        $this->get(route('exams.take', $attempt->token))->assertOk();

        $qs = $exam->questions;
        $right = $qs[0];
        $wrong = $qs[1];
        $this->postJson(route('exams.answer', $attempt->token), ['question_id' => $right->id, 'option' => $right->correct_option])->assertOk();
        $this->postJson(route('exams.answer', $attempt->token), ['question_id' => $wrong->id, 'option' => ($wrong->correct_option + 1) % 4])->assertOk();
        $this->post(route('exams.submit', $attempt->token))->assertRedirect(route('exams.result', $attempt->attempt_code));

        $attempt->refresh();
        $this->assertSame('marked', $attempt->status);
        $this->assertSame(1, $attempt->correct);
        $this->assertSame(1, $attempt->wrong);
        $this->assertEquals(0.5, (float) $attempt->final_marks);
        $this->assertSame(1, $attempt->merit_position);
        $this->get(route('exams.result', $attempt->attempt_code))->assertOk()->assertSee('#1')->assertSee('candidates');
        $this->get(route('exams.merit', $exam->slug))->assertOk()->assertSee('Guest One');

        // A second guest who scores higher moves to merit 1.
        $this->flushSession();
        $this->post(route('exams.start', $exam->slug), ['guest_name' => 'Guest Two', 'guest_phone' => '01722222222']);
        $a2 = ExamAttempt::latest('id')->first();
        foreach ($qs->take(3) as $q) {
            $this->postJson(route('exams.answer', $a2->token), ['question_id' => $q->id, 'option' => $q->correct_option]);
        }
        $this->post(route('exams.submit', $a2->token));
        $this->assertSame(1, $a2->fresh()->merit_position);
        $this->assertSame(2, $attempt->fresh()->merit_position);

        // Result lookup by attempt ID and mobile.
        $this->flushSession();
        $this->get(route('exams.lookup', ['code' => $attempt->attempt_code, 'phone' => '01711111111']))->assertRedirect(route('exams.result', $attempt->attempt_code));
    }

    public function test_written_exam_manual_marking_and_publication(): void
    {
        $exam = Exam::where('access', 'course')->first();
        $student = User::where('email', 'student@example.com')->first();
        $this->actingAs($student)->post(route('exams.start', $exam->slug))->assertRedirect();
        $attempt = ExamAttempt::latest('id')->first();
        $written = $exam->questions->firstWhere('type', 'written');
        $this->post(route('exams.submit', $attempt->token), ['txt' => [$written->id => 'Five elements: education, nutrition, water, MCH, immunization.']]);
        $attempt->refresh();
        $this->assertSame('submitted', $attempt->status);
        $this->get(route('exams.result', $attempt->attempt_code))->assertOk()->assertSee('Pending');

        $instructor = User::where('role', 'instructor')->first();
        $marks = $exam->questions->where('type', 'written')->mapWithKeys(fn ($q) => [$q->id => 4])->all();
        $this->actingAs($instructor)->post(route('admin.attempts.mark', $attempt), ['marks' => $marks])->assertSessionHas('success');
        $attempt->refresh();
        $this->assertSame('marked', $attempt->status);
        $this->assertEquals(4, (float) $attempt->written_marks); // unanswered written question scores 0
        $this->post(route('admin.exams.publish', $exam), ['publish' => '1', 'force' => '1'])->assertSessionHas('success');
        $this->assertNotNull($exam->fresh()->result_published_at);
        $this->actingAs($student)->get(route('exams.result', $attempt->attempt_code))->assertOk()->assertSee('candidates');
    }

    public function test_question_import_from_csv(): void
    {
        $csv = "\xEF\xBB\xBFtype,subject,topic,question,option_a,option_b,option_c,option_d,answer,marks,explanation,difficulty\n"
            ."mcq,Pharmacology,Dosage,\"১০০ মিগ্রা = কত গ্রাম?\",0.1,1,10,0.01,A,1,,easy\n"
            ."mcq,New Subject,Topic,Broken row,only one,,,,A,1,,easy\n"
            ."written,Midwifery,Labour,Describe the stages of labour.,,,,,,5,,medium\n";
        $file = UploadedFile::fake()->createWithContent('q.csv', $csv);
        $exam = Exam::first();
        $before = Question::count();
        $admin = User::where('role', 'super_admin')->first();
        // Step 1 only previews: nothing is written until the admin confirms.
        $preview = $this->actingAs($admin)->post(route('admin.questions.import.store'), ['file' => $file, 'exam_id' => $exam->id])->assertRedirect();
        $this->assertSame($before, Question::count());
        $token = basename(parse_url($preview->headers->get('Location'), PHP_URL_PATH));
        $this->get(route('admin.questions.import.preview', $token))->assertOk()->assertSee('Broken row');
        $this->post(route('admin.questions.import.confirm', $token))->assertSessionHas('success');
        $this->assertSame($before + 2, Question::count());
        $this->assertTrue(Question::where('question', '১০০ মিগ্রা = কত গ্রাম?')->exists());
        $this->assertTrue($exam->questions()->where('question', 'Describe the stages of labour.')->exists());
    }

    public function test_guest_checkout_stock_and_tracking(): void
    {
        $book = Book::where('stock', '>', 10)->where('price', '>=', 300)->orderBy('id')->first();
        $start = $book->stock;
        $this->postJson(route('cart.add'), ['book_id' => $book->id, 'qty' => 2])->assertOk()->assertJson(['count' => 2]);
        $this->get(route('cart'))->assertOk()->assertSee($book->title);
        $this->get(route('checkout'))->assertOk();
        $this->post(route('checkout.coupon'), ['code' => 'welcome50'])->assertSessionHas('success');
        $this->post(route('checkout.place'), [
            'name' => 'Karim Uddin', 'phone' => '+8801733333333', 'address' => 'Road 2, Uttara', 'district' => 'Dhaka',
            'delivery_zone' => 'inside', 'payment_method' => 'cod',
        ])->assertRedirect();
        $order = Order::latest('id')->first();
        $this->assertSame('01733333333', $order->phone);
        $this->assertEquals(50, (float) $order->discount);
        $this->assertEquals(round($book->price() * 2 + 70 - 50, 2), (float) $order->total);
        $this->get(route('orders.thanks', $order->order_no))->assertOk();
        $this->get(route('orders.track', ['order' => $order->order_no, 'phone' => '01733333333']))->assertOk()->assertSee($order->order_no);
        $this->get(route('orders.invoice', [$order->order_no, 'phone' => '01733333333']))->assertOk();
        $this->assertSame($start, $book->fresh()->stock);

        $pub = User::where('role', 'publications_admin')->first();
        $this->actingAs($pub)->put(route('admin.orders.update', $order), ['status' => 'confirmed', 'payment_status' => 'unpaid'])->assertSessionHas('success');
        $this->assertSame($start - 2, $book->fresh()->stock);
        $this->put(route('admin.orders.update', $order), ['status' => 'cancelled', 'payment_status' => 'unpaid']);
        $this->assertSame($start, $book->fresh()->stock);
        $this->get(route('admin.orders.show', $order))->assertOk();
        $this->get(route('admin.orders.invoice', $order))->assertOk();

        // Out of stock books cannot be added.
        $out = Book::where('stock', 0)->first();
        $this->postJson(route('cart.add'), ['book_id' => $out->id])->assertStatus(422);
    }

    public function test_dynamic_qr_redirect_and_destination_change(): void
    {
        $qr = QrCode::where('code', 'NGOCH01')->first();
        $before = $qr->scan_count;
        $this->get('/q/NGOCH01')->assertRedirect($qr->destination());
        $this->assertSame($before + 1, $qr->fresh()->scan_count);
        $this->assertSame(1, $qr->scans()->count());

        $exam = Exam::where('access', 'public')->first();
        $this->actingAs(User::where('role', 'super_admin')->first())->put(route('admin.qr.update', $qr), ['title' => $qr->title, 'target_type' => 'exam', 'target_exam' => $exam->id, 'is_active' => 1])->assertSessionHas('success');
        $this->get('/q/NGOCH01')->assertRedirect(route('exams.show', $exam->slug));

        $qr->update(['is_active' => false]);
        $this->get('/q/NGOCH01')->assertNotFound();
    }

    public function test_inquiry_routing_and_training_registration(): void
    {
        $this->post(route('inquiry'), ['department' => 'publications', 'name' => 'Asha', 'phone' => '01744444444', 'message' => 'Do you ship to Sylhet?'])->assertSessionHas('success');
        $this->assertDatabaseHas('inquiries', ['department' => 'publications', 'phone' => '01744444444']);

        $t = \App\Models\Training::where('fee', '>', 0)->first();
        // Registration needs a learner account (Oct 2026 feedback); guests are sent to sign in.
        $this->post(route('trainings.register', $t->slug), ['name' => 'Asha'])->assertRedirect(route('login'));
        $student = User::where('role', 'student')->first();
        $this->actingAs($student)->post(route('trainings.register', $t->slug), ['name' => 'Asha', 'phone' => '01744444444', 'payment_method' => 'nagad', 'sender_number' => '01744444444', 'transaction_id' => 'NG123', 'confirm' => 1])->assertSessionHas('success');
        $this->assertDatabaseHas('training_registrations', ['training_id' => $t->id, 'status' => 'pending', 'user_id' => $student->id]);
    }

    public function test_bulk_import_books_and_qr(): void
    {
        $admin = User::where("role", "super_admin")->first();
        $csv = "﻿title,sku,isbn,author,editor,edition,publish_year,pages,language,category,book_type,programme,subject,price,discount_price,stock,excerpt
"
            ."মিডওয়াইফারি এমসিকিউ,SVP-900,,Board,,1st,2026,200,Bangla,BNMC Licensing,question_bank,Diploma NSM,Midwifery,400,350,25,Test
";
        $this->actingAs($admin)->post(route("admin.import.store", "books"), ["file" => UploadedFile::fake()->createWithContent("b.csv", $csv)])->assertSessionHas("success");
        $book = Book::where("sku", "SVP-900")->firstOrFail();
        $this->assertSame(25, $book->stock);
        $this->assertSame(1, $book->movements()->count());
        $csv2 = "title,code,target_type,target,book_sku,note
Page 10 link,TESTQR1,book,{$book->slug},SVP-900,p10
";
        $this->post(route("admin.import.store", "qr"), ["file" => UploadedFile::fake()->createWithContent("q.csv", $csv2)])->assertSessionHas("success");
        $this->get("/q/TESTQR1")->assertRedirect(route("books.show", $book->slug));
    }

    public function test_training_resources_only_for_confirmed_participants(): void
    {
        $t = \App\Models\Training::first();
        \Illuminate\Support\Facades\File::ensureDirectoryExists(storage_path("app/private/test"));
        file_put_contents(storage_path("app/private/test/t.pdf"), "%PDF-1.4 test");
        $t->update(["resource_file" => "private/test/t.pdf"]);
        $reg = $t->registrations()->create(["registration_no" => "SVA-TR-26-09999", "name" => "A", "phone" => "01766666666", "status" => "pending"]);
        $this->get(route("trainings.resources", [$t->slug, "reg" => $reg->registration_no, "phone" => "01766666666"]))->assertRedirect(route("trainings.show", $t->slug));
        $reg->update(["status" => "approved"]);
        $this->get(route("trainings.resources", [$t->slug, "reg" => $reg->registration_no, "phone" => "01766666666"]))->assertOk();
        @unlink(storage_path("app/private/test/t.pdf"));
    }

    public function test_api_auth_catalogue_and_enrollment(): void
    {
        $this->getJson('/api/v1/home')->assertOk()->assertJsonStructure(['courses', 'books', 'exams', 'notices', 'categories']);
        $this->getJson('/api/v1/courses')->assertOk()->assertJsonStructure(['data', 'meta']);
        $token = $this->postJson('/api/v1/auth/register', ['name' => 'App User', 'phone' => '01755555555', 'password' => 'Pass12345'])->assertCreated()->json('token');
        $h = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('user.phone', '01755555555');

        $course = Course::where('code', 'REC-NGO-01')->first();
        $this->postJson("/api/v1/courses/{$course->slug}/enroll", ['name' => 'App User', 'phone' => '01755555555', 'institution' => 'X', 'bnmc_reg_no' => 'BN-77', 'payment_method' => 'bkash', 'sender_number' => '01755555555', 'transaction_id' => 'APP1', 'amount' => $course->price(), 'agree' => true], $h)->assertCreated();
        $e = Enrollment::where('transaction_id', 'APP1')->first();
        $this->getJson("/api/v1/me/enrollments/{$e->id}/learning", $h)->assertForbidden();

        $exam = Exam::where('access', 'public')->first();
        $start = $this->postJson("/api/v1/exams/{$exam->slug}/start", [], $h)->assertCreated()->json('data');
        $q = $start['questions'][0];
        $this->postJson("/api/v1/attempts/{$start['token']}/answer", ['question_id' => $q['id'], 'option' => $q['options'][0]['value']], $h)->assertOk();
        $this->postJson("/api/v1/attempts/{$start['token']}/submit", [], $h)->assertOk()->assertJsonPath('data.status', 'marked');

        $book = Book::where('stock', '>', 5)->first();
        $this->postJson('/api/v1/cart/quote', ['items' => [['book_id' => $book->id, 'quantity' => 1]], 'delivery_zone' => 'outside'])->assertOk()->assertJsonPath('delivery_charge', 130);
        $this->postJson('/api/v1/orders', ['items' => [['book_id' => $book->id, 'quantity' => 1]], 'name' => 'App User', 'phone' => '01755555555', 'address' => 'Sylhet', 'district' => 'Sylhet', 'delivery_zone' => 'outside', 'payment_method' => 'cod'], $h)->assertCreated();
        $this->getJson('/api/v1/me/orders', $h)->assertOk()->assertJsonCount(1, 'data');
    }
}
