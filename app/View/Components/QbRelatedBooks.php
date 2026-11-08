<?php

namespace App\View\Components;

use App\Models\Book;
use App\Models\Paper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\Component;

/** Up to four shop books that fit a question paper: same subject, then programme, then the matching shop menu. */
class QbRelatedBooks extends Component
{
    /** Question bank group => the shop's top-level book menu for it. */
    private const SHOP_MENUS = ['admission' => 'pub-admission', 'jobs' => 'pub-job', 'academic' => 'pub-academic', 'licensing' => 'pub-licensing'];

    public Collection $books;

    public function __construct(public Paper $paper)
    {
        $this->books = $this->match();
    }

    public function shouldRender(): bool
    {
        return $this->books->isNotEmpty();
    }

    public function render()
    {
        return view('components.qb-related-books');
    }

    private function match(): Collection
    {
        $groups = $this->paper->categories->pluck('group')->filter()->unique()->sort()->values()->all();
        $categoryIds = $this->shopCategoryIds($groups);
        $subjectId = $this->paper->subject_id;
        $programmeId = $this->paper->programme_id;
        if (! $subjectId && ! $programmeId && ! $categoryIds) {
            return collect();
        }

        $score = [];
        $bindings = [];
        if ($subjectId) {
            $score[] = 'CASE WHEN books.subject_id = ? THEN 4 ELSE 0 END';
            $bindings[] = $subjectId;
        }
        if ($programmeId) {
            $score[] = 'CASE WHEN books.programme_id = ? THEN 2 ELSE 0 END';
            $bindings[] = $programmeId;
        }
        if ($categoryIds) {
            $in = implode(',', array_fill(0, count($categoryIds), '?'));
            $score[] = "CASE WHEN books.category_id IN ($in) OR EXISTS (SELECT 1 FROM book_category bc WHERE bc.book_id = books.id AND bc.category_id IN ($in)) THEN 1 ELSE 0 END";
            array_push($bindings, ...$categoryIds, ...$categoryIds);
        }

        return Book::active()
            ->where(function ($w) use ($subjectId, $programmeId, $categoryIds) {
                $w->when($subjectId, fn ($q) => $q->orWhere('subject_id', $subjectId))
                    ->when($programmeId, fn ($q) => $q->orWhere('programme_id', $programmeId))
                    ->when($categoryIds, fn ($q) => $q->orWhereIn('category_id', $categoryIds)
                        ->orWhereExists(fn ($e) => $e->from('book_category')->whereColumn('book_category.book_id', 'books.id')->whereIn('book_category.category_id', $categoryIds)));
            })
            ->orderByRaw(implode(' + ', $score).' DESC', $bindings)
            // Exam preparation books before stationery such as OMR sheets.
            ->orderByRaw("CASE WHEN book_type IN ('guide', 'question_bank', 'model_test') THEN 0 WHEN book_type = 'omr' THEN 2 ELSE 1 END")
            ->orderByDesc('is_featured')->orderByDesc('sold_count')->orderBy('id')
            ->limit(4)
            ->get(['id', 'slug', 'title', 'cover', 'edition', 'author', 'price', 'discount_price', 'stock']);
    }

    /** Active shop book menus (and their sub-menus) for these question bank groups, cached ten minutes. */
    private function shopCategoryIds(array $groups): array
    {
        $slugs = array_values(array_filter(array_map(fn ($g) => self::SHOP_MENUS[$g] ?? null, $groups)));
        if (! $slugs) {
            return [];
        }

        return Cache::remember('qb.book-menus.'.implode('.', $slugs), 600, function () use ($slugs) {
            $roots = DB::table('categories')->where('type', 'book')->where('is_active', true)->whereIn('slug', $slugs)->pluck('id');

            return $roots->isEmpty() ? [] : DB::table('categories')->where('type', 'book')->where('is_active', true)
                ->where(fn ($w) => $w->whereIn('id', $roots)->orWhereIn('parent_id', $roots))->pluck('id')->map(fn ($id) => (int) $id)->all();
        });
    }
}
