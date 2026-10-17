<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Order;
use App\Models\QrCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every admin screen renders for the Super Admin, and roles only see their modules. */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function admin(): User
    {
        return User::where('role', 'super_admin')->first();
    }

    public function test_every_admin_screen_renders(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $urls = [
            route('admin.dashboard'), route('admin.search', ['q' => 'demo']), route('admin.profile'),
            route('admin.payments'), route('admin.payments', ['tab' => 'orders']), route('admin.payments', ['tab' => 'training']), route('admin.payments', ['tab' => 'verified']),
            route('admin.students.index'), route('admin.students.create'),
            route('admin.enrollments.index'), route('admin.enrollments.create'), route('admin.enrollments.index', ['status' => 'pending']),
            route('admin.exams.index'), route('admin.exams.create'), route('admin.attempts.index'),
            route('admin.questions.import'), route('admin.orders.index'), route('admin.stock.index'),
            route('admin.qr.index'), route('admin.qr.create'), route('admin.users.index'), route('admin.users.create'),
            route('admin.activity'), route('admin.backups.index'),
        ];
        foreach (array_keys(\App\Http\Controllers\Admin\ReportController::REPORTS) as $r) {
            $urls[] = route('admin.reports', ['report' => $r]);
        }
        foreach (array_keys(config('settings')) as $g) {
            $urls[] = route('admin.settings', $g);
        }
        foreach (config('admin.resources') as $key => $res) {
            $urls[] = route('admin.resource.index', $key);
            if (($res['can_create'] ?? true) !== false) {
                $urls[] = route('admin.resource.create', $key);
            }
            if ($first = $res['model']::query()->first()) {
                $urls[] = route('admin.resource.edit', [$key, $first->id]);
            }
            if ($res['export'] ?? false) {
                $urls[] = route('admin.resource.index', [$key, 'export' => 'csv']);
            }
        }
        $student = User::students()->first();
        $urls[] = route('admin.students.show', $student);
        $urls[] = route('admin.students.edit', $student);
        $urls[] = route('admin.enrollments.show', Enrollment::first());
        $exam = Exam::first();
        $urls[] = route('admin.exams.edit', $exam);
        $urls[] = route('admin.exams.questions', $exam);
        $urls[] = route('admin.exams.results', $exam);
        $urls[] = route('admin.qr.edit', QrCode::first());
        $urls[] = route('admin.qr.download', [QrCode::first(), 'png']);
        $urls[] = route('admin.qr.download', [QrCode::first(), 'svg']);
        $urls[] = route('admin.questions.template');
        $urls[] = route('admin.enrollments.index', ['export' => 'xlsx']);
        $urls[] = route('admin.users.edit', $admin);
        foreach (['courses', 'books', 'resources', 'qr'] as $t) {
            $urls[] = route('admin.import', $t);
            $urls[] = route('admin.import.template', $t);
        }
        $urls[] = route('admin.exams.index', ['export' => 'csv']);
        $urls[] = route('admin.reports', ['report' => 'payments', 'status' => 'pending', 'export' => 'xlsx']);

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_roles_are_limited_to_their_modules(): void
    {
        $instructor = User::where('role', 'instructor')->first();
        $this->actingAs($instructor)->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.exams.index'))->assertOk();
        $this->get(route('admin.orders.index'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.resource.index', 'books'))->assertForbidden();

        $pub = User::where('role', 'publications_admin')->first();
        $this->actingAs($pub)->get(route('admin.orders.index'))->assertOk();
        $this->get(route('admin.enrollments.index'))->assertForbidden();
        $this->get(route('admin.backups.index'))->assertForbidden();

        $student = User::students()->first();
        $this->actingAs($student)->get(route('admin.dashboard'))->assertRedirect(route('student.dashboard'));
    }

    public function test_admin_login_and_two_factor_challenge(): void
    {
        $this->post(route('admin.login.submit'), ['email' => 'admin@smartvisionacademy.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post(route('admin.login.submit'), ['email' => 'student@example.com', 'password' => 'Student@2026'])->assertSessionHasErrors('email');

        $admin = $this->admin();
        $admin->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now(), 'password' => bcrypt('Secret12345A')])->save();
        $this->post(route('admin.login.submit'), ['email' => $admin->email, 'password' => 'Secret12345A'])->assertRedirect(route('admin.2fa.challenge'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.2fa.challenge'));
        $code = \App\Support\Totp::code('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', intdiv(time(), 30));
        $this->post(route('admin.2fa.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_backup_can_be_created(): void
    {
        $this->actingAs($this->admin())->post(route('admin.backups.store'), ['type' => 'database'])->assertSessionHas('success');
        $backup = \App\Models\Backup::first();
        $this->assertFileExists($backup->path());
        $this->get(route('admin.backups.download', $backup))->assertOk();
        @unlink($backup->path());
    }
}
