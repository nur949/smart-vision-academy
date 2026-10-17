<?php

namespace App\Http\Controllers\Api;

use App\Models\Book;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\Notice;
use App\Models\Order;
use App\Models\Resource;
use App\Models\User;

/** Shapes models into stable JSON for the mobile apps (API v1). */
class Present
{
    public static function user(User $u): array
    {
        return [
            'id' => $u->id, 'name' => $u->name, 'phone' => $u->phone, 'email' => $u->email, 'role' => $u->role,
            'avatar' => media($u->avatar), 'institution' => $u->institution, 'bnmc_reg_no' => $u->bnmc_reg_no,
            'district' => $u->district, 'address' => $u->address, 'gender' => $u->gender,
            'date_of_birth' => optional($u->date_of_birth)->toDateString(),
        ];
    }

    public static function course(Course $c, bool $full = false): array
    {
        $data = [
            'id' => $c->id, 'slug' => $c->slug, 'title' => $c->title, 'code' => $c->code, 'excerpt' => $c->excerpt,
            'thumbnail' => media($c->thumbnail), 'category' => $c->category?->only(['id', 'name', 'slug']),
            'mode' => $c->mode, 'duration' => $c->duration, 'class_count' => $c->class_count, 'exam_count' => $c->exam_count,
            'fee' => (float) $c->fee, 'price' => $c->price(), 'has_discount' => $c->hasDiscount(), 'is_free' => $c->isFree(),
            'deadline' => optional($c->deadline)->toDateString(), 'is_open' => $c->isOpen(), 'url' => $c->url(),
        ];
        if ($full) {
            $data += [
                'description_html' => $c->description, 'syllabus_html' => $c->syllabus, 'eligibility' => $c->eligibility,
                'benefits' => $c->benefits ?? [], 'faqs' => $c->faqs ?? [], 'seats' => $c->seats, 'seats_left' => $c->seatsLeft(),
                'access_days' => $c->access_days, 'needs_bnmc' => $c->needs_bnmc, 'intro_video_embed' => video_embed($c->intro_video),
                'programme' => $c->programme?->only(['id', 'name']), 'year' => $c->year?->only(['id', 'name']), 'subject' => $c->subject?->only(['id', 'name']),
                'instructor' => $c->instructor ? ['name' => $c->instructor->name, 'designation' => $c->instructor->designation, 'avatar' => media($c->instructor->avatar)] : null,
                'batches' => $c->openBatches->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'schedule' => $b->schedule, 'start_date' => optional($b->start_date)->toDateString()])->values(),
                'modules' => $c->modules->map(fn ($m) => ['title' => $m->title, 'lessons' => $m->lessons->map(fn ($l) => ['title' => $l->title, 'type' => $l->type, 'duration_minutes' => $l->duration_minutes, 'is_preview' => $l->is_preview])->values()])->values(),
            ];
        }
        return $data;
    }

    public static function book(Book $b, bool $full = false): array
    {
        $data = [
            'id' => $b->id, 'slug' => $b->slug, 'title' => $b->title, 'subtitle' => $b->subtitle, 'author' => $b->author,
            'cover' => media($b->cover), 'type' => $b->book_type, 'type_label' => $b->typeLabel(), 'category' => $b->category?->only(['id', 'name', 'slug']),
            'price' => (float) $b->price, 'sale_price' => $b->price(), 'has_discount' => $b->hasDiscount(), 'in_stock' => $b->inStock(),
            'stock' => $b->stock, 'url' => $b->url(),
        ];
        if ($full) {
            $data += [
                'description_html' => $b->description, 'highlights' => $b->highlights ?? [], 'editor' => $b->editor, 'edition' => $b->edition,
                'publish_year' => $b->publish_year, 'isbn' => $b->isbn, 'sku' => $b->sku, 'pages' => $b->pages, 'language' => $b->language,
                'sample_url' => media($b->sample_file), 'resources' => $b->resources->map(fn ($r) => self::resource($r))->values(),
            ];
        }
        return $data;
    }

    public static function enrollment(Enrollment $e): array
    {
        return [
            'id' => $e->id, 'enrollment_no' => $e->enrollment_no, 'status' => $e->status, 'status_label' => $e->statusLabel(),
            'has_access' => $e->grantsAccess(), 'course' => $e->course ? self::course($e->course) : null,
            'batch' => $e->batch?->only(['id', 'name', 'schedule']), 'amount' => (float) $e->amount,
            'payment_method' => $e->payment_method, 'transaction_id' => $e->transaction_id, 'remarks' => $e->remarks,
            'access_starts_at' => optional($e->access_starts_at)->toIso8601String(), 'access_ends_at' => optional($e->access_ends_at)->toIso8601String(),
            'progress' => $e->grantsAccess() ? $e->progress() : 0, 'created_at' => $e->created_at->toIso8601String(),
        ];
    }

    public static function lesson(Lesson $l, bool $full = false, bool $done = false): array
    {
        $data = [
            'id' => $l->id, 'title' => $l->title, 'type' => $l->type, 'type_label' => $l->typeLabel(),
            'duration_minutes' => $l->duration_minutes, 'live_at' => optional($l->live_at)->toIso8601String(), 'completed' => $done,
        ];
        if ($full) {
            $data += [
                'video_embed_url' => $l->embedUrl(), 'video_url' => $l->video_url, 'live_url' => $l->live_url, 'body_html' => $l->body,
                'has_file' => (bool) $l->file, 'file_url' => $l->file ? route('api.lessons.file', $l) : null, 'allow_download' => $l->allow_download,
                'exam' => $l->exam ? ['slug' => $l->exam->slug, 'title' => $l->exam->title] : null,
            ];
        }
        return $data;
    }

    public static function exam(Exam $x): array
    {
        return [
            'id' => $x->id, 'slug' => $x->slug, 'title' => $x->title, 'type' => $x->type, 'access' => $x->access,
            'description' => $x->description, 'instructions' => $x->instructions, 'questions' => $x->questions_count ?? $x->questions()->count(),
            'duration_minutes' => $x->duration_minutes, 'negative_mark' => (float) $x->negative_mark, 'pass_mark' => $x->pass_mark !== null ? (float) $x->pass_mark : null,
            'starts_at' => optional($x->starts_at)->toIso8601String(), 'ends_at' => optional($x->ends_at)->toIso8601String(),
            'max_attempts' => $x->max_attempts, 'status' => $x->statusLabel(), 'results_released' => $x->resultsReleased(),
            'course_id' => $x->course_id,
        ];
    }

    public static function attempt(ExamAttempt $a, bool $withQuestions = false): array
    {
        $visible = $a->status !== 'in_progress' && $a->resultVisible();
        $data = [
            'attempt_code' => $a->attempt_code, 'token' => $a->token, 'status' => $a->status,
            'exam' => ['slug' => $a->exam->slug, 'title' => $a->exam->title],
            'started_at' => optional($a->started_at)->toIso8601String(), 'deadline_at' => optional($a->deadline_at)->toIso8601String(),
            'seconds_left' => $a->status === 'in_progress' ? $a->secondsLeft() : 0,
            'result_visible' => $visible,
            'result' => $visible ? [
                'final_marks' => (float) $a->final_marks, 'total_marks' => (float) $a->total_marks, 'percentage' => (float) $a->percentage,
                'correct' => $a->correct, 'wrong' => $a->wrong, 'unanswered' => $a->unanswered, 'gross_marks' => (float) $a->gross_marks,
                'negative_marks' => (float) $a->negative_marks, 'written_marks' => (float) $a->written_marks, 'passed' => $a->passed,
                'merit_position' => $a->merit_position, 'duration_seconds' => $a->duration_seconds,
            ] : null,
        ];
        if ($withQuestions) {
            $exam = $a->exam->loadMissing('questions');
            $byId = $exam->questions->keyBy('id');
            $answers = $a->answers()->get()->keyBy('question_id');
            $data['questions'] = collect($a->question_order)->map(function ($id, $i) use ($byId, $a, $answers) {
                $q = $byId->get($id);
                if (! $q) {
                    return null;
                }
                $perm = $a->option_orders[$q->id] ?? array_keys($q->options ?? []);
                return [
                    'id' => $q->id, 'number' => $i + 1, 'type' => $q->type, 'text' => $q->question, 'image' => media($q->image),
                    'marks' => (float) ($q->pivot->marks ?? $q->marks),
                    'options' => $q->isMcq() ? collect($perm)->map(fn ($orig) => ['value' => $orig, 'text' => $q->options[$orig] ?? ''])->values() : null,
                    'selected' => $answers->get($q->id)?->selected_option, 'answer_text' => $answers->get($q->id)?->answer_text,
                ];
            })->filter()->values();
        }
        return $data;
    }

    public static function order(Order $o): array
    {
        return [
            'order_no' => $o->order_no, 'status' => $o->status, 'status_label' => $o->statusLabel(),
            'payment_method' => $o->payment_method, 'payment_status' => $o->payment_status, 'payment_label' => $o->paymentLabel(),
            'subtotal' => (float) $o->subtotal, 'delivery_charge' => (float) $o->delivery_charge, 'discount' => (float) $o->discount, 'total' => (float) $o->total,
            'name' => $o->name, 'phone' => $o->phone, 'address' => $o->address, 'district' => $o->district,
            'courier' => $o->courier, 'tracking_no' => $o->tracking_no, 'steps' => $o->steps(),
            'items' => $o->items->map(fn ($i) => ['book_id' => $i->book_id, 'title' => $i->title, 'price' => (float) $i->price, 'quantity' => $i->quantity, 'total' => (float) $i->total])->values(),
            'created_at' => $o->created_at->toIso8601String(),
        ];
    }

    public static function notice(Notice $n, bool $full = false): array
    {
        return [
            'id' => $n->id, 'slug' => $n->slug, 'title' => $n->title, 'category' => $n->category, 'category_label' => $n->categoryLabel(),
            'is_pinned' => $n->is_pinned, 'published_at' => optional($n->publishedAt())->toIso8601String(),
            'attachment' => media($n->attachment), 'external_url' => $n->external_url,
        ] + ($full ? ['body_html' => $n->body] : []);
    }

    public static function resource(Resource $r): array
    {
        return [
            'id' => $r->id, 'slug' => $r->slug, 'title' => $r->title, 'type' => $r->type, 'type_label' => $r->typeLabel(),
            'access' => $r->access, 'description' => $r->description, 'thumbnail' => media($r->thumbnail) ?? youtube_thumb($r->video_url),
            'video_embed_url' => video_embed($r->video_url), 'external_url' => $r->external_url,
            'file_url' => $r->file ? route('api.resources.file', $r->slug) : null, 'exam_slug' => $r->exam?->slug, 'url' => $r->url(),
        ];
    }
}
