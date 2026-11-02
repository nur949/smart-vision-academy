<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AnatomyModel;
use App\Models\FlashcardCard;
use App\Models\FlashcardDeck;
use App\Models\FlashcardReview;
use App\Models\Mnemonic;
use App\Models\StudyNote;
use App\Models\Subject;
use Illuminate\Http\Request;

/** Free study tools under /tools/study: flashcards, MCQ maker, mnemonics, 3D anatomy, reference charts, planner, Pomodoro. */
class ToolStudyController extends Controller
{
    // New cards introduced per sitting, so a fresh 40-card deck does not land all at once.
    private const NEW_PER_SESSION = 20;

    public function index()
    {
        // The cache store only accepts plain values (serializable_classes is off), so cache counts, not models.
        [$deckCount, $cardCount] = cache()->remember(FlashcardDeck::CACHE_KEY.':counts', 600, fn () => [
            FlashcardDeck::active()->count(),
            FlashcardCard::active()->whereHas('deck', fn ($q) => $q->where('is_active', true))->count(),
        ]);

        return view('site.toolstudy.index', [
            'deckCount' => $deckCount,
            'cardCount' => $cardCount,
            'mnemonicCount' => cache()->remember('toolstudy:mnemonic-count', 600, fn () => Mnemonic::active()->count()),
        ]);
    }

    public function flashcards(Request $request)
    {
        $decks = $this->decks();
        $stats = $request->user() ? FlashcardReview::deckStats($request->user()->id) : collect();

        return view('site.toolstudy.flashcards', compact('decks', 'stats'));
    }

    public function deck(Request $request, string $slug)
    {
        $deck = FlashcardDeck::active()->where('slug', $slug)->with('subject:id,name,name_bn')->firstOrFail();
        $cards = $deck->cards()->active()->ordered()->get(['id', 'deck_id', 'front', 'back', 'front_bn', 'back_bn', 'image']);
        $user = $request->user();
        $browse = ! $user || $request->query('mode') === 'browse';

        $queue = [];
        $stats = ['due' => 0, 'new' => 0, 'next' => null];
        if (! $browse) {
            $reviews = FlashcardReview::where('user_id', $user->id)->whereIn('card_id', $cards->pluck('id'))->get()->keyBy('card_id');
            $dueCards = $cards->filter(fn ($c) => $reviews->has($c->id) && $reviews[$c->id]->due_at?->lte(now()))
                ->sortBy(fn ($c) => $reviews[$c->id]->due_at);
            $newCards = $cards->reject(fn ($c) => $reviews->has($c->id));
            $stats = [
                'due' => $dueCards->count(),
                'new' => $newCards->count(),
                'next' => $reviews->pluck('due_at')->filter(fn ($d) => $d->isFuture())->min(),
            ];
            $queue = $dueCards->concat($newCards->take(self::NEW_PER_SESSION))->map->toPlayer()->values()->all();
        }

        return view('site.toolstudy.deck', [
            'deck' => $deck,
            'cards' => $cards,
            'browse' => $browse,
            'player' => $browse ? $cards->map->toPlayer()->values()->all() : $queue,
            'stats' => $stats,
        ]);
    }

    public function mcq()
    {
        return view('site.toolstudy.mcq');
    }

    public function mnemonics(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q')), 0, 80);
        $subjectId = (int) $request->query('subject') ?: null;

        $items = Mnemonic::active()
            ->with('subject:id,name,name_bn')
            ->when($subjectId, fn ($query) => $query->where('subject_id', $subjectId))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('title', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('mnemonic', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('expansion', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhere('tags', 'like', '%'.addcslashes($q, '%_\\').'%')))
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        $subjects = Subject::hydrate(cache()->remember('toolstudy:mnemonic-subjects', 600, fn () => Subject::whereIn('id', Mnemonic::active()->whereNotNull('subject_id')->distinct()->pluck('subject_id'))
            ->orderBy('name')->get(['id', 'name', 'name_bn'])->map->getAttributes()->all()));

        return view('site.toolstudy.mnemonics', compact('items', 'q', 'subjectId', 'subjects'));
    }

    public function anatomy(Request $request)
    {
        $system = $request->query('system');
        $system = isset(AnatomyModel::SYSTEMS[$system]) ? $system : null;
        $models = AnatomyModel::active()->when($system, fn ($q) => $q->where('system', $system))->ordered()->get();
        $systems = AnatomyModel::active()->whereNotNull('system')->distinct()->pluck('system')->all();

        return view('site.toolstudy.anatomy', compact('models', 'system', 'systems'));
    }

    public function notes(string $kind)
    {
        abort_unless(isset(StudyNote::KINDS[$kind]), 404);
        $notes = StudyNote::hydrate(cache()->remember(StudyNote::cacheKey($kind), 3600, fn () => StudyNote::active()
            ->where('kind', $kind)->ordered()->get(['id', 'kind', 'title', 'title_bn', 'category', 'summary', 'body', 'steps'])->map->getAttributes()->all()));

        return view('site.toolstudy.notes', [
            'kind' => $kind,
            'notes' => $notes,
            'categories' => $notes->pluck('category')->filter()->unique()->values(),
        ]);
    }

    public function planner(Request $request)
    {
        if ($request->user()) {
            return redirect()->route('student.planner');
        }

        return view('site.toolstudy.planner');
    }

    public function pomodoro()
    {
        return view('site.toolstudy.pomodoro');
    }

    /** [url, lastmod, priority] rows in the same shape PageController::sitemap() uses. */
    public static function sitemapUrls(): array
    {
        $urls = [[route('tools.study'), null, '0.6']];
        foreach (['flashcards', 'mcq', 'mnemonics', 'anatomy', 'pharmacology', 'microbiology', 'pathophysiology', 'pomodoro'] as $name) {
            $urls[] = [route('tools.study.'.$name), null, '0.5'];
        }
        foreach (FlashcardDeck::active()->ordered()->get(['slug', 'updated_at']) as $deck) {
            $urls[] = [route('tools.study.deck', $deck->slug), $deck->updated_at, '0.5'];
        }

        return $urls;
    }

    private function decks()
    {
        return FlashcardDeck::active()
            ->with('subject:id,name,name_bn')
            ->withCount(['cards' => fn ($q) => $q->where('is_active', true)])
            ->ordered()
            ->get();
    }
}
