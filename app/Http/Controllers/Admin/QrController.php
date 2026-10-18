<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Page;
use App\Models\QrCode;
use App\Models\Resource;
use App\Support\QrMaker;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Dynamic QR codes: the printed code always points at /q/{code}; staff can
 * change where it leads at any time without reprinting.
 */
class QrController extends Controller
{
    public function index(Request $request)
    {
        $query = QrCode::with('book');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('code', 'like', "%$q%"));
        }
        if ($b = $request->get('book')) {
            $query->where('book_id', $b);
        }
        if ($request->get('export')) {
            $rows = $query->get()->map(fn ($c) => [$c->code, $c->title, $c->permanentUrl(), $c->targetLabel(), $c->book?->title, $c->scan_count, $c->last_scanned_at ? dhaka_time($c->last_scanned_at) : '', $c->is_active ? 'Active' : 'Inactive']);
            return Spreadsheet::download('qr-codes-'.now()->format('Y-m-d'), ['Code', 'Title', 'Permanent URL', 'Destination', 'Book', 'Scans', 'Last scan', 'Status'], $rows, $request->get('export') === 'xlsx' ? 'xlsx' : 'csv');
        }
        $codes = $query->latest()->paginate(24)->withQueryString();
        $books = Book::orderBy('title')->pluck('title', 'id');
        return view('admin.qr.index', compact('codes', 'books'));
    }

    public function create(Request $request)
    {
        return view('admin.qr.form', ['qr' => new QrCode(['target_type' => $request->get('type', 'resource'), 'target_id' => $request->get('id'), 'is_active' => true, 'book_id' => $request->get('book')])] + $this->options());
    }

    public function store(Request $request)
    {
        $qr = new QrCode();
        $this->save($request, $qr);
        ActivityLog::record('qr.create', $qr, "Created QR {$qr->code}: {$qr->title}");
        return redirect()->route('admin.qr.edit', $qr)->with('success', 'QR code created. Download it for print below.');
    }

    public function edit(QrCode $qr)
    {
        $qr->loadCount('scans');
        $daily = $qr->scans()->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('DATE(created_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        return view('admin.qr.form', ['qr' => $qr, 'daily' => $daily] + $this->options());
    }

    public function update(Request $request, QrCode $qr)
    {
        $before = $qr->targetLabel();
        $this->save($request, $qr);
        $after = $qr->targetLabel();
        ActivityLog::record('qr.update', $qr, "Updated QR {$qr->code}".($before !== $after ? ": destination changed from {$before} to {$after}" : ''));
        return back()->with('success', 'QR code saved. The printed code now opens the new destination.');
    }

    public function destroy(QrCode $qr)
    {
        ActivityLog::record('qr.delete', $qr, "Deleted QR {$qr->code}: {$qr->title}");
        $qr->delete();
        return redirect()->route('admin.qr.index')->with('success', 'QR code deleted. Printed copies will show a "not found" page.');
    }

    public function download(Request $request, QrCode $qr, string $format)
    {
        $name = 'qr-'.$qr->code.'-'.Str::slug($qr->title ?: 'code');
        if ($format === 'svg') {
            return response(QrMaker::svg($qr->permanentUrl(), 1000), 200, [
                'Content-Type' => 'image/svg+xml',
                'Content-Disposition' => 'attachment; filename="'.$name.'.svg"',
            ]);
        }
        return response(QrMaker::png($qr->permanentUrl(), (int) $request->get('size', 1000)), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$name.'.png"',
        ]);
    }

    public function preview(QrCode $qr)
    {
        return response(QrMaker::svg($qr->permanentUrl(), 300), 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, max-age=3600']);
    }

    protected function options(): array
    {
        return [
            'targets' => [
                'resource' => Resource::orderBy('title')->pluck('title', 'id'),
                'exam' => Exam::orderBy('title')->pluck('title', 'id'),
                'book' => Book::orderBy('title')->pluck('title', 'id'),
                'course' => Course::orderBy('title')->pluck('title', 'id'),
                'page' => Page::orderBy('title')->pluck('title', 'id'),
            ],
            'books' => Book::orderBy('title')->pluck('title', 'id'),
        ];
    }

    protected function save(Request $request, QrCode $qr): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'target_type' => ['required', Rule::in(array_keys(QrCode::TARGETS))],
            'target_id' => 'nullable|integer',
            'target_url' => 'nullable|required_if:target_type,url|url:http,https|max:500',
            'book_id' => 'nullable|exists:books,id',
            'note' => 'nullable|string|max:255',
            'access_level' => ['nullable', Rule::in(['inherit', 'public', 'login', 'restricted'])],
        ]);
        $data['target_id'] = $data['target_type'] === 'url' ? null : (int) $request->input('target_'.$data['target_type']);
        if ($data['target_type'] !== 'url' && ! $data['target_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['target_id' => 'Choose where this QR code should lead.']);
        }
        $data['target_url'] = $data['target_type'] === 'url' ? $data['target_url'] : null;
        $data['access_level'] = $data['access_level'] ?? 'inherit';
        $data['is_active'] = $request->boolean('is_active');
        $data['title'] = clean_dashes($data['title']);
        $qr->fill($data)->save();
    }
}
