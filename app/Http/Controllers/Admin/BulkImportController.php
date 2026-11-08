<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Programme;
use App\Models\QrCode;
use App\Models\Resource;
use App\Models\Subject;
use App\Models\Taxonomy;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk data entry from Excel/CSV templates for courses, books, resources and
 * QR records. Rows are matched by code / SKU / slug, so re-importing a sheet
 * updates existing records instead of creating duplicates.
 */
class BulkImportController extends Controller
{
    public const TYPES = [
        'courses' => ['Courses', 'courses', ['title', 'code', 'category', 'programme', 'year', 'subject', 'fee', 'discount_fee', 'duration', 'mode', 'seats', 'deadline', 'access_days', 'class_count', 'exam_count', 'excerpt', 'eligibility', 'benefits']],
        'books' => ['Books', 'books', ['title', 'sku', 'isbn', 'author', 'editor', 'edition', 'publish_year', 'pages', 'language', 'category', 'book_type', 'programme', 'subject', 'price', 'discount_price', 'stock', 'excerpt']],
        'resources' => ['Resources', 'resources', ['title', 'type', 'access', 'description', 'video_url', 'external_url', 'book_sku', 'course_code', 'subject']],
        'qr' => ['QR codes', 'resources', ['title', 'code', 'target_type', 'target', 'book_sku', 'note']],
    ];

    protected const SAMPLES = [
        'courses' => ['BNMC Licensing Crash Course', 'BNMC-CR-01', 'BNMC Licensing', 'Diploma NSM', '3rd Year', 'Fundamentals of Nursing', '3500', '2900', '6 weeks', 'online', '100', '2026-12-15', '90', '24', '8', 'Short revision course before the licensing exam.', 'Diploma or BSc nursing graduates.', '24 live classes|8 model tests|PDF notes'],
        'books' => ['Midwifery MCQ Practice Book', 'SVP-101', '978-984-00000-0-0', 'Smart Vision Editorial Board', '', '1st Edition', '2026', '220', 'Bangla and English', 'BNMC Licensing', 'question_bank', 'Diploma NSM', 'Midwifery', '400', '350', '50', 'One thousand midwifery MCQs with answers.'],
        'resources' => ['Midwifery Chapter 2 Video', 'video', 'public', 'Recorded class on the stages of labour.', 'https://www.youtube.com/watch?v=VIDEOID', '', 'SVP-101', '', 'Midwifery'],
        'qr' => ['Midwifery book, page 45 video', '', 'resource', 'midwifery-chapter-2-video', 'SVP-101', 'Printed on page 45'],
    ];

    protected function permFor(string $type): string
    {
        return self::TYPES[$type][1];
    }

    public function form(Request $request, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        abort_unless($request->user()->hasPermission($this->permFor($type)), 403);
        return view('admin.import', ['type' => $type, 'def' => self::TYPES[$type], 'types' => array_filter(self::TYPES, fn ($t) => $request->user()->hasPermission($t[1]))]);
    }

    public function template(Request $request, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        return Spreadsheet::download($type.'-import-template', self::TYPES[$type][2], [self::SAMPLES[$type]], $request->get('format') === 'csv' ? 'csv' : 'xlsx');
    }

    public function import(Request $request, string $type)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        abort_unless($request->user()->hasPermission($this->permFor($type)), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,txt|max:10240']);
        $f = $request->file('file');
        try {
            $rows = Spreadsheet::read($f->getRealPath(), strtolower($f->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv');
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not read the file. Save it as .xlsx or UTF-8 CSV.');
        }

        $created = $updated = 0;
        $errors = [];
        DB::transaction(function () use ($rows, $type, &$created, &$updated, &$errors) {
            foreach ($rows as $i => $r) {
                $line = $i + 2;
                $r = array_map(fn ($v) => clean_dashes(trim((string) $v)), $r);
                if (($r['title'] ?? '') === '') {
                    $errors[] = "Row {$line}: title is empty.";
                    continue;
                }
                try {
                    [$model, $isNew] = $this->{'row'.ucfirst($type)}($r);
                    $isNew ? $created++ : $updated++;
                } catch (\InvalidArgumentException $e) {
                    $errors[] = "Row {$line}: ".$e->getMessage();
                }
            }
        });

        ActivityLog::record('import.'.$type, null, "Bulk import {$type}: {$created} created, {$updated} updated, ".count($errors).' skipped');
        return back()->with(($created + $updated) ? 'success' : 'error', "{$created} created, {$updated} updated.".($errors ? ' '.count($errors).' rows skipped.' : ''))
            ->with('import_errors', array_slice($errors, 0, 50));
    }

    /* ---------------- lookups ---------------- */

    protected function category(?string $name, string $type): ?int
    {
        if (! $name) {
            return null;
        }
        $c = Category::ofType($type)->where('name', $name)->first();
        if (! $c) {
            $c = Category::create(['type' => $type, 'name' => $name, 'slug' => $this->slug(Category::class, ($type === 'book' ? 'books-' : '').$name)]);
        }
        return $c->id;
    }

    protected function programme(?string $name): ?Programme
    {
        return $name ? Programme::where('name', $name)->orWhere('short_name', $name)->first() : null;
    }

    protected function subject(?string $name, ?Programme $p): ?int
    {
        if (! $name) {
            return null;
        }
        return (Subject::where('name', $name)->first() ?? Subject::create(['name' => $name, 'programme_id' => $p?->id]))->id;
    }

    protected function slug(string $model, string $text): string
    {
        $base = Str::slug($text) ?: Str::lower(Str::random(8));
        $slug = $base;
        $n = 2;
        while ($model::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }
        return $slug;
    }

    protected function num($v): ?float
    {
        return $v === '' || $v === null ? null : (float) str_replace(',', '', $v);
    }

    /* ---------------- row handlers ---------------- */

    protected function rowCourses(array $r): array
    {
        $course = ! empty($r['code']) ? Course::where('code', strtoupper($r['code']))->first() : null;
        $isNew = ! $course;
        $course ??= new Course(['slug' => $this->slug(Course::class, $r['title'])]);
        $p = $this->programme($r['programme'] ?? null);
        $year = $p && ! empty($r['year']) ? AcademicYear::where('programme_id', $p->id)->where('name', $r['year'])->value('id') : null;
        $mode = strtolower($r['mode'] ?? 'online');
        if (! isset(Taxonomy::COURSE_MODES[$mode])) {
            throw new \InvalidArgumentException('mode must be online, offline or hybrid.');
        }
        $course->fill([
            'title' => $r['title'], 'code' => ! empty($r['code']) ? strtoupper($r['code']) : null,
            'category_id' => $this->category($r['category'] ?? null, 'course'), 'programme_id' => $p?->id, 'academic_year_id' => $year,
            'subject_id' => $this->subject($r['subject'] ?? null, $p), 'fee' => $this->num($r['fee'] ?? 0) ?? 0,
            'discount_fee' => $this->num($r['discount_fee'] ?? null), 'duration' => $r['duration'] ?? null, 'mode' => $mode,
            'seats' => $this->num($r['seats'] ?? null), 'deadline' => ! empty($r['deadline']) ? date('Y-m-d', strtotime($r['deadline'])) : null,
            'access_days' => $this->num($r['access_days'] ?? null), 'class_count' => $this->num($r['class_count'] ?? null),
            'exam_count' => $this->num($r['exam_count'] ?? null), 'excerpt' => $r['excerpt'] ?? null, 'eligibility' => $r['eligibility'] ?? null,
            'benefits' => ! empty($r['benefits']) ? array_values(array_filter(array_map('trim', explode('|', $r['benefits'])))) : $course->benefits,
        ]);
        $course->save();
        return [$course, $isNew];
    }

    protected function rowBooks(array $r): array
    {
        $book = ! empty($r['sku']) ? Book::where('sku', strtoupper($r['sku']))->first() : null;
        $isNew = ! $book;
        $book ??= new Book(['slug' => $this->slug(Book::class, $r['title'])]);
        $type = strtolower($r['book_type'] ?? '');
        if ($type !== '' && ! isset(Taxonomy::BOOK_TYPES[$type])) {
            throw new \InvalidArgumentException('book_type must be one of: '.implode(', ', array_keys(Taxonomy::BOOK_TYPES)).'.');
        }
        $p = $this->programme($r['programme'] ?? null);
        $book->fill([
            'title' => $r['title'], 'sku' => ! empty($r['sku']) ? strtoupper($r['sku']) : null, 'isbn' => $r['isbn'] ?? null,
            'author' => $r['author'] ?? null, 'editor' => $r['editor'] ?? null, 'edition' => $r['edition'] ?? null,
            'publish_year' => $this->num($r['publish_year'] ?? null), 'pages' => $this->num($r['pages'] ?? null), 'language' => $r['language'] ?? null,
            'category_id' => $this->category($r['category'] ?? null, 'book'), 'book_type' => $type ?: null, 'programme_id' => $p?->id,
            'subject_id' => $this->subject($r['subject'] ?? null, $p), 'price' => $this->num($r['price'] ?? 0) ?? 0,
            'discount_price' => $this->num($r['discount_price'] ?? null), 'excerpt' => $r['excerpt'] ?? null,
        ]);
        $book->save();
        // The shop menus list a book under its categories; keep the primary one among them.
        if ($book->category_id) {
            $book->categories()->syncWithoutDetaching([$book->category_id]);
        }
        // Stock goes through the ledger so every change is recorded.
        if (($r['stock'] ?? '') !== '') {
            $target = (int) $this->num($r['stock']);
            if ($target !== (int) $book->stock) {
                $book->adjustStock($target - (int) $book->stock, $isNew ? 'purchase' : 'adjustment', null, 'Bulk import');
            }
        }
        return [$book, $isNew];
    }

    protected function rowResources(array $r): array
    {
        $type = strtolower($r['type'] ?? 'pdf');
        $access = strtolower($r['access'] ?? 'public');
        if (! isset(Taxonomy::RESOURCE_TYPES[$type])) {
            throw new \InvalidArgumentException('type must be one of: '.implode(', ', array_keys(Taxonomy::RESOURCE_TYPES)).'.');
        }
        if (! isset(Taxonomy::ACCESS_LEVELS[$access])) {
            throw new \InvalidArgumentException('access must be public, login, course or batch.');
        }
        $slug = Str::slug($r['title']);
        $res = $slug ? Resource::where('slug', $slug)->first() : null;
        $isNew = ! $res;
        $res ??= new Resource(['slug' => $this->slug(Resource::class, $r['title'])]);
        $res->fill([
            'title' => $r['title'], 'type' => $type, 'access' => $access, 'description' => $r['description'] ?? null,
            'video_url' => $r['video_url'] ?? null ?: null, 'external_url' => $r['external_url'] ?? null ?: null,
            'book_id' => ! empty($r['book_sku']) ? Book::where('sku', strtoupper($r['book_sku']))->value('id') : $res->book_id,
            'course_id' => ! empty($r['course_code']) ? Course::where('code', strtoupper($r['course_code']))->value('id') : $res->course_id,
            'subject_id' => $this->subject($r['subject'] ?? null, null) ?? $res->subject_id,
        ]);
        $res->save();
        return [$res, $isNew];
    }

    protected function rowQr(array $r): array
    {
        $type = strtolower($r['target_type'] ?? 'resource');
        if (! isset(QrCode::TARGETS[$type])) {
            throw new \InvalidArgumentException('target_type must be resource, exam, book, course, page or url.');
        }
        $target = $r['target'] ?? '';
        $targetId = null;
        $targetUrl = null;
        if ($type === 'url') {
            if (! preg_match('#^https?://#i', $target)) {
                throw new \InvalidArgumentException('target must be a full web address for url QR codes.');
            }
            $targetUrl = $target;
        } else {
            $model = ['resource' => Resource::class, 'exam' => Exam::class, 'book' => Book::class, 'course' => Course::class, 'page' => \App\Models\Page::class][$type];
            $targetId = $model::where('slug', $target)->value('id');
            if (! $targetId) {
                throw new \InvalidArgumentException("no {$type} found with URL slug \"{$target}\".");
            }
        }
        $qr = ! empty($r['code']) ? QrCode::where('code', strtoupper($r['code']))->first() : null;
        $isNew = ! $qr;
        $qr ??= new QrCode(['code' => ! empty($r['code']) ? strtoupper($r['code']) : null, 'is_active' => true]);
        $qr->fill([
            'title' => $r['title'], 'target_type' => $type, 'target_id' => $targetId, 'target_url' => $targetUrl,
            'book_id' => ! empty($r['book_sku']) ? Book::where('sku', strtoupper($r['book_sku']))->value('id') : $qr->book_id,
            'note' => $r['note'] ?? null,
        ]);
        $qr->save();
        return [$qr, $isNew];
    }
}
