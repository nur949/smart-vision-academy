<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\QrCode;
use App\Models\QrScan;
use App\Models\Resource;
use App\Models\TrainingRegistration;
use App\Models\User;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;

/** Summary reports with date filters and Excel/CSV export. */
class ReportController extends Controller
{
    public const REPORTS = [
        'overview' => 'Overview',
        'enrollments' => 'Enrollments and payments by course',
        'payments' => 'All payments (courses, books, training)',
        'students' => 'Students by programme and district',
        'stock' => 'Stock and delivery status',
        'sales' => 'Book sales by title',
        'exams' => 'Exam participation',
        'resources' => 'Resources and QR usage',
        'inquiries' => 'Inquiries by department',
    ];

    public function index(Request $request)
    {
        $report = $request->get('report', 'overview');
        abort_unless(isset(self::REPORTS[$report]), 404);
        $from = $request->filled('from') ? $request->date('from')->startOfDay() : now()->subDays(29)->startOfDay();
        $to = $request->filled('to') ? $request->date('to')->endOfDay() : now()->endOfDay();
        $range = [$from, $to];

        [$headers, $rows, $summary] = match ($report) {
            'overview' => $this->overview($range),
            'enrollments' => $this->enrollments($range, $request),
            'payments' => $this->payments($range, $request),
            'students' => $this->students($range),
            'stock' => $this->stock($range, $request),
            'sales' => $this->sales($range, $request),
            'exams' => $this->exams($range),
            'resources' => $this->resources($range),
            'inquiries' => $this->inquiries($range),
        };

        if ($format = $request->get('export')) {
            \App\Models\ActivityLog::record('export', null, 'Exported report: '.self::REPORTS[$report]);
            return Spreadsheet::download($report.'-'.$from->format('Ymd').'-'.$to->format('Ymd'), $headers, $rows, $format === 'xlsx' ? 'xlsx' : 'csv');
        }

        $courseCats = \App\Models\Category::ofType('course')->orderBy('parent_id')->get()->mapWithKeys(fn ($c) => [$c->id => $c->full_name]);
        $bookCats = \App\Models\Category::ofType('book')->orderBy('parent_id')->get()->mapWithKeys(fn ($c) => [$c->id => $c->full_name]);
        return view('admin.reports', ['courseCats' => $courseCats, 'bookCats' => $bookCats, 'reports' => self::REPORTS, 'report' => $report, 'headers' => $headers, 'rows' => $rows, 'summary' => $summary, 'from' => $from, 'to' => $to]);
    }

    protected function overview(array $r): array
    {
        $paidOrders = Order::whereBetween('created_at', $r)->whereNotIn('status', ['cancelled', 'returned']);
        $rows = [
            ['New student accounts', User::students()->whereBetween('created_at', $r)->count()],
            ['Enrollment applications', Enrollment::whereBetween('created_at', $r)->count()],
            ['Enrollments approved', Enrollment::whereBetween('verified_at', $r)->where('status', 'approved')->count()],
            ['Course fees verified (Tk)', (float) Enrollment::whereBetween('verified_at', $r)->whereIn('status', ['approved', 'completed'])->sum('amount')],
            ['Book orders', (clone $paidOrders)->count()],
            ['Book order value (Tk)', (float) (clone $paidOrders)->sum('total')],
            ['Books sold (copies)', (int) OrderItem::whereHas('order', fn ($q) => $q->whereBetween('created_at', $r)->whereNotIn('status', ['cancelled', 'returned']))->sum('quantity')],
            ['Orders delivered', Order::whereBetween('delivered_at', $r)->count()],
            ['Exam attempts', ExamAttempt::whereBetween('created_at', $r)->where('status', '!=', 'in_progress')->count()],
            ['Public test leads (guests)', ExamAttempt::whereBetween('created_at', $r)->whereNull('user_id')->count()],
            ['Training registrations', TrainingRegistration::whereBetween('created_at', $r)->count()],
            ['QR scans', QrScan::whereBetween('created_at', $r)->count()],
            ['Inquiries', Inquiry::whereBetween('created_at', $r)->count()],
            ['Books low on stock (now)', Book::active()->get()->filter->isLowStock()->count()],
        ];
        return [['Metric', 'Value'], $rows, null];
    }

    protected function catIds(Request $request): ?array
    {
        $c = $request->filled('category') ? \App\Models\Category::find((int) $request->get('category')) : null;
        return $c?->familyIds();
    }

    protected function enrollments(array $r, Request $request): array
    {
        $ids = $this->catIds($request);
        $rows = Course::when($ids, fn ($q) => $q->whereIn('category_id', $ids))->orderBy('title')->get()->map(function ($c) use ($r) {
            $q = Enrollment::where('course_id', $c->id)->whereBetween('created_at', $r);
            return [
                $c->title, (clone $q)->count(), (clone $q)->whereIn('status', ['pending', 'correction'])->count(),
                (clone $q)->whereIn('status', ['approved', 'completed'])->count(), (clone $q)->where('status', 'rejected')->count(),
                (float) (clone $q)->whereIn('status', ['approved', 'completed'])->sum('amount'),
            ];
        })->filter(fn ($row) => $row[1] > 0)->values();
        $summary = ['Applications' => $rows->sum(1), 'Approved' => $rows->sum(3), 'Verified fees' => money($rows->sum(5))];
        return [['Course', 'Applications', 'Pending', 'Approved', 'Rejected', 'Verified fees (Tk)'], $rows->all(), $summary];
    }

    protected function sales(array $r, Request $request): array
    {
        $ids = $this->catIds($request);
        $rows = OrderItem::selectRaw('book_id, title, SUM(quantity) qty, SUM(total) revenue, COUNT(DISTINCT order_id) orders')
            ->when($ids, fn ($q) => $q->whereHas('book', fn ($b) => $b->whereIn('category_id', $ids)))
            ->whereHas('order', fn ($q) => $q->whereBetween('created_at', $r)->whereNotIn('status', ['cancelled', 'returned']))
            ->groupBy('book_id', 'title')->orderByDesc('qty')->get()
            ->map(fn ($i) => [$i->title, (int) $i->orders, (int) $i->qty, (float) $i->revenue, Book::find($i->book_id)?->stock]);
        $summary = ['Copies' => $rows->sum(2), 'Revenue' => money($rows->sum(3))];
        return [['Book', 'Orders', 'Copies', 'Revenue (Tk)', 'Stock now'], $rows->all(), $summary];
    }

    /** Every manual payment in one list, with status and method filters. */
    protected function payments(array $r, Request $request): array
    {
        $status = $request->get('status');
        $method = $request->get('method');
        $rows = collect();
        Enrollment::with(['user', 'course'])->whereBetween('created_at', $r)->where('amount', '>', 0)
            ->when($method, fn ($q) => $q->where('payment_method', $method))->get()
            ->each(function ($e) use ($rows) {
                $s = in_array($e->status, ['approved', 'completed', 'expired'], true) ? 'verified' : (in_array($e->status, ['rejected', 'cancelled'], true) ? 'rejected' : 'pending');
                $rows->push(['Course', $e->enrollment_no, $e->user?->name, $e->user?->phone, $e->course?->title, strtoupper((string) $e->payment_method), $e->sender_number, $e->transaction_id, (float) $e->amount, $s, dhaka_time($e->created_at), $e->verified_at ? dhaka_time($e->verified_at) : '']);
            });
        Order::with('items')->whereBetween('created_at', $r)->when($method, fn ($q) => $q->where('payment_method', $method))->get()
            ->each(function ($o) use ($rows) {
                $s = $o->payment_status === 'verified' ? 'verified' : (in_array($o->payment_status, ['failed', 'refunded'], true) || $o->status === 'cancelled' ? 'rejected' : 'pending');
                $rows->push(['Book order', $o->order_no, $o->name, $o->phone, $o->items->count().' items', $o->paymentMethodName(), $o->sender_number, $o->transaction_id, (float) $o->total, $s, dhaka_time($o->created_at), '']);
            });
        TrainingRegistration::with('training')->whereBetween('created_at', $r)->where('amount', '>', 0)
            ->when($method, fn ($q) => $q->where('payment_method', $method))->get()
            ->each(function ($t) use ($rows) {
                $s = in_array($t->status, ['approved', 'attended'], true) ? 'verified' : (in_array($t->status, ['rejected', 'cancelled'], true) ? 'rejected' : 'pending');
                $rows->push(['Training', $t->registration_no, $t->name, $t->phone, $t->training?->title, strtoupper((string) $t->payment_method), $t->sender_number, $t->transaction_id, (float) $t->amount, $s, dhaka_time($t->created_at), '']);
            });
        if ($status) {
            $rows = $rows->where(9, $status)->values();
        }
        $summary = ['Payments' => $rows->count(), 'Verified' => money($rows->where(9, 'verified')->sum(8)), 'Pending' => money($rows->where(9, 'pending')->sum(8))];
        return [['Type', 'Reference', 'Name', 'Mobile', 'For', 'Method', 'Sender', 'Transaction ID', 'Amount (Tk)', 'Status', 'Submitted', 'Verified'], $rows->all(), $summary];
    }

    protected function students(array $r): array
    {
        $rows = User::students()->whereBetween('created_at', $r)->get()->groupBy(fn ($u) => $u->district ?: 'Not given')
            ->map(fn ($g, $d) => [$d, $g->count(), $g->filter(fn ($u) => $u->enrollments()->where('status', 'approved')->exists())->count()])->sortByDesc(1)->values();
        $byProgramme = \App\Models\Programme::orderBy('sort_order')->get()->map(fn ($p) => ['Programme: '.$p->name, Enrollment::whereBetween('created_at', $r)->whereHas('course', fn ($c) => $c->where('programme_id', $p->id))->distinct('user_id')->count('user_id'), '']);
        return [['District / programme', 'New students', 'With active course'], $rows->merge($byProgramme)->all(), ['New students' => $rows->sum(1)]];
    }

    protected function stock(array $r, Request $request): array
    {
        $ids = $this->catIds($request);
        $rows = Book::when($ids, fn ($q) => $q->whereIn('category_id', $ids))->orderBy('title')->get()->map(function ($b) use ($r) {
            $items = OrderItem::where('book_id', $b->id)->whereHas('order', fn ($o) => $o->whereBetween('created_at', $r));
            $delivered = (clone $items)->whereHas('order', fn ($o) => $o->where('status', 'delivered'))->sum('quantity');
            $transit = (clone $items)->whereHas('order', fn ($o) => $o->whereIn('status', ['confirmed', 'processing', 'shipped']))->sum('quantity');
            $in = \App\Models\StockMovement::where('book_id', $b->id)->whereBetween('created_at', $r)->where('change', '>', 0)->sum('change');
            return [$b->sku, $b->title, (int) $in, (int) $transit, (int) $delivered, $b->stock, $b->isLowStock() ? ($b->stock <= 0 ? 'Out of stock' : 'Low') : 'OK'];
        });
        return [['SKU', 'Book', 'Stock in', 'In delivery', 'Delivered', 'Stock now', 'Level'], $rows->all(), ['Low or out' => $rows->where(6, '!=', 'OK')->count()]];
    }

    protected function exams(array $r): array
    {
        $rows = ExamAttempt::with('exam')->whereBetween('created_at', $r)->where('status', '!=', 'in_progress')->get()->groupBy('exam_id')
            ->map(fn ($g) => [$g->first()->exam?->title, $g->count(), $g->whereNull('user_id')->count(), round((float) $g->avg('final_marks'), 2), (float) $g->max('final_marks'), $g->where('passed', true)->count(), $g->where('status', 'submitted')->count()])
            ->sortByDesc(1)->values();
        return [['Exam', 'Attempts', 'Guest attempts', 'Average', 'Highest', 'Passed', 'Waiting marks'], $rows->all(), ['Attempts' => $rows->sum(1)]];
    }

    protected function resources(array $r): array
    {
        $rows = Resource::orderByDesc('view_count')->limit(200)->get()->map(fn ($x) => ['Resource', $x->title, $x->typeLabel(), $x->view_count, $x->download_count, '']);
        $qr = QrCode::withCount(['scans' => fn ($q) => $q->whereBetween('created_at', $r)])->orderByDesc('scans_count')->get()
            ->map(fn ($c) => ['QR code', $c->title.' ('.$c->code.')', $c->targetLabel(), $c->scans_count, '', $c->scan_count]);
        return [['Kind', 'Title', 'Type / destination', 'Views or scans in range', 'Downloads (all time)', 'Scans (all time)'], $qr->merge($rows)->all(), null];
    }

    protected function inquiries(array $r): array
    {
        $rows = collect(\App\Models\Taxonomy::DEPARTMENTS)->map(function ($label, $key) use ($r) {
            $q = Inquiry::where('department', $key)->whereBetween('created_at', $r);
            return [$label, (clone $q)->count(), (clone $q)->where('status', 'new')->count(), (clone $q)->where('status', 'resolved')->count()];
        })->values();
        return [['Department', 'Inquiries', 'New', 'Resolved'], $rows->all(), ['Total' => $rows->sum(1)]];
    }
}
