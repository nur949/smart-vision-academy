<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\CareerPost;
use App\Models\Category;
use App\Models\ConsultancyService;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\InquiryUpdate;
use App\Models\Notice;
use App\Models\Page;
use App\Models\Resource;
use App\Models\Stat;
use App\Models\Taxonomy;
use App\Models\TeamMember;
use App\Models\Training;
use App\Support\Mailer;
use App\Support\Notifier;
use App\Support\Numbering;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageController extends Controller
{
    public function about()
    {
        return view('site.pages.about', [
            'team' => TeamMember::active()->ordered()->get()->groupBy('group'),
            'stats' => Stat::active()->ordered()->get(),
            'faqs' => Faq::active()->where('group', 'general')->ordered()->get(),
        ]);
    }

    public function career(Request $request)
    {
        $posts = CareerPost::active()->when($request->get('type'), fn ($q, $t) => $q->where('type', $t))
            ->when(trim((string) $request->get('q')), fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%$term%")->orWhere('excerpt', 'like', "%$term%")))
            ->orderByDesc('is_featured')->ordered()->paginate(12)->withQueryString();
        // Entry cards: services with a full detail page (overview, support, process).
        $services = ConsultancyService::active()->whereNotNull('support')->ordered()->get();
        $resources = Resource::listed()->with('book:id,cover')->where('type', 'cv')->latest()->limit(6)->get();
        $books = Book::active()->where('book_type', 'career')->limit(4)->get();

        return view('site.pages.career', compact('posts', 'resources', 'books', 'services'));
    }

    public function careerPost(string $slug)
    {
        $post = CareerPost::active()->where('slug', $slug)->firstOrFail();
        $more = CareerPost::active()->where('id', '!=', $post->id)->where(fn ($q) => $q->where('type', $post->type)->orWhere('consultancy_service_id', $post->consultancy_service_id))->ordered()->limit(3)->get();
        $post->load('service');

        return view('site.pages.career-post', compact('post', 'more'));
    }

    public function research()
    {
        return view('site.pages.research', ['services' => ConsultancyService::active()->ordered()->get()]);
    }

    /** Service detail: overview, audience, support, process, mentor, fees, FAQ, enquiry. */
    public function service(string $slug)
    {
        $service = ConsultancyService::active()->where('slug', $slug)->firstOrFail();
        $articles = CareerPost::active()->where('consultancy_service_id', $service->id)->ordered()->limit(6)->get();
        $others = ConsultancyService::active()->where('id', '!=', $service->id)->ordered()->get();

        return view('site.pages.service', compact('service', 'articles', 'others'));
    }

    public function notices(Request $request)
    {
        $archive = $request->get('view') === 'archive';
        $query = $archive ? Notice::archived() : Notice::current();
        if ($c = $request->get('category')) {
            $query->where('category', $c);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where('title', 'like', "%$q%");
        }
        $notices = $query->with(['branch', 'course'])->orderByDesc('is_pinned')->orderByRaw('COALESCE(publish_at, created_at) DESC')->paginate(20)->withQueryString();
        // Clears the red "new notice" dot in the navbar.
        $request->user()?->forceFill(['notices_seen_at' => now()])->save();
        cookie()->queue(cookie()->forever('notices_seen', now()->toIso8601String()));

        return view('site.pages.notices', compact('notices', 'archive'));
    }

    public function notice(string $slug)
    {
        $notice = Notice::published()->where('is_public', true)->where('slug', $slug)->firstOrFail();
        $more = Notice::current()->where('id', '!=', $notice->id)->latest()->limit(5)->get();

        return view('site.pages.notice', compact('notice', 'more'));
    }

    public function faq()
    {
        return view('site.pages.faq', ['faqs' => Faq::active()->ordered()->get()->groupBy('group')]);
    }

    public function contact()
    {
        return view('site.pages.contact', ['faqs' => Faq::active()->ordered()->limit(8)->get()]);
    }

    /** All public forms post here; the department decides where the email goes. */
    public function inquiry(Request $request)
    {
        if ($request->filled('website')) { // honeypot
            return back()->with('success', __('Thank you. We will reply soon.'));
        }
        $data = $request->validate([
            'department' => ['required', Rule::in(array_keys(Taxonomy::DEPARTMENTS))],
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|max:5000',
            'consultancy_service_id' => 'nullable|exists:consultancy_services,id',
            'training_id' => 'nullable|exists:trainings,id',
            'qualification' => 'nullable|string|max:190',
            'preferred_contact' => ['nullable', Rule::in(['phone', 'whatsapp', 'email', 'online', 'campus'])],
            'preferred_time' => 'nullable|string|max:120',
        ]);
        $service = isset($data['consultancy_service_id']) ? ConsultancyService::find($data['consultancy_service_id']) : null;
        if ($service) {
            // Route by service: career and higher education to career, research to research.
            $data['department'] = $service->group === 'research' ? 'research' : 'career';
        }
        $phone = bd_phone($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => __('Enter a valid Bangladeshi mobile number.')]);
        }
        $inq = Inquiry::create([
            'reference' => Numbering::inquiry(), 'department' => $data['department'], 'name' => clean_dashes($data['name']),
            'phone' => $phone, 'email' => $data['email'] ?? null, 'subject' => isset($data['subject']) ? clean_dashes($data['subject']) : null,
            'message' => clean_dashes($data['message']), 'source' => mb_substr((string) url()->previous(), 0, 250), 'user_id' => $request->user()?->id,
            'consultancy_service_id' => $service?->id, 'training_id' => $data['training_id'] ?? null,
            'qualification' => $data['qualification'] ?? null, 'preferred_contact' => $data['preferred_contact'] ?? null, 'preferred_time' => $data['preferred_time'] ?? null,
        ]);
        InquiryUpdate::create(['inquiry_id' => $inq->id, 'status' => 'new', 'note' => 'Submitted on the website', 'created_at' => now()]);
        Mailer::event($inq->email, 'Enquiry received | '.$inq->reference, 'We received your enquiry', [
            'Reference' => $inq->reference, 'Service' => $service?->title ?? $inq->departmentLabel(), 'Your request' => Str::limit($inq->message, 300),
            'Preferred time' => $inq->preferred_time, 'Next step' => 'Our team will contact you. A preferred time is a request until we confirm it.',
        ], $inq->department);
        Notifier::staff($inq->department, '['.$inq->departmentLabel().'] '.($inq->subject ?: 'New inquiry').' from '.$inq->name, [
            'Reference' => $inq->reference, 'Department' => $inq->departmentLabel(), 'Name' => $inq->name, 'Mobile' => $inq->phone,
            'Email' => $inq->email, 'Subject' => $inq->subject, 'Message' => $inq->message, 'Sent from' => $inq->source,
        ], $inq->email);
        $msg = __('Thank you, :name. Your message reference is :ref. We will reply soon.', ['name' => $inq->name, 'ref' => $inq->reference]);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function page(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return view('site.pages.page', compact('page'));
    }

    public function sitemap()
    {
        $urls = collect([
            [route('home'), now(), '1.0'], [route('courses.index'), now(), '0.9'], [route('books.index'), now(), '0.9'],
            [route('practice.index'), now(), '0.8'], [route('faq'), null, '0.5'], [route('orders.track'), null, '0.3'],
            [route('exams.index'), now(), '0.8'], [route('resources.index'), now(), '0.7'], [route('notices.index'), now(), '0.7'],
            [route('about'), null, '0.6'], [route('career'), null, '0.6'], [route('trainings.index'), null, '0.6'],
            [route('research'), null, '0.5'], [route('contact'), null, '0.5'],
        ]);
        foreach (Category::active()->ofType('course')->whereNull('parent_id')->get(['slug']) as $cat) {
            $urls->push([route('courses.index', ['category' => $cat->slug]), null, '0.7']);
        }
        foreach (Category::active()->ofType('book')->whereNull('parent_id')->get(['slug']) as $cat) {
            $urls->push([route('books.index', ['category' => $cat->slug]), null, '0.6']);
        }
        foreach (Course::active()->get(['slug', 'updated_at']) as $c) {
            $urls->push([route('courses.show', $c->slug), $c->updated_at, '0.8']);
        }
        foreach (Book::active()->get(['slug', 'updated_at']) as $b) {
            $urls->push([route('books.show', $b->slug), $b->updated_at, '0.8']);
        }
        foreach (Exam::where('is_active', true)->whereIn('access', ['public', 'login'])->get(['slug', 'updated_at']) as $e) {
            $urls->push([route('exams.show', $e->slug), $e->updated_at, '0.6']);
        }
        foreach (Resource::listed()->get(['slug', 'updated_at']) as $r) {
            $urls->push([route('resources.show', $r->slug), $r->updated_at, '0.5']);
        }
        foreach (Notice::current()->get(['slug', 'updated_at']) as $n) {
            $urls->push([route('notices.show', $n->slug), $n->updated_at, '0.5']);
        }
        foreach (CareerPost::active()->get(['slug', 'updated_at']) as $p) {
            $urls->push([route('career.show', $p->slug), $p->updated_at, '0.5']);
        }
        foreach (Training::active()->get(['slug', 'updated_at']) as $t) {
            $urls->push([route('trainings.show', $t->slug), $t->updated_at, '0.5']);
        }
        foreach (Page::where('is_active', true)->get(['slug', 'updated_at']) as $p) {
            $urls->push([route('page', $p->slug), $p->updated_at, '0.3']);
        }
        // Feature-module landing pages, then the modules that list their own detail pages.
        foreach ([
            'guide.finder' => '0.7', 'guide.schedule' => '0.6', 'guide.syllabus' => '0.7', 'blog.index' => '0.7', 'jobs.index' => '0.8', 'jobs.resources' => '0.6', 'gk.index' => '0.6', 'tools.index' => '0.8', 'tools.reference' => '0.7',
            'tools.clinical' => '0.6', 'exampro.hub' => '0.8', 'exampro.daily' => '0.7', 'exampro.free' => '0.7', 'exampro.scholarship' => '0.7',
            'engage.leaderboard' => '0.6', 'community.index' => '0.6', 'forum.index' => '0.7', 'webinars.index' => '0.6', 'alumni.index' => '0.5',
            'stories.index' => '0.7', 'stories.success' => '0.6', 'stories.results' => '0.6', 'teachers.index' => '0.7',
        ] as $name => $prio) {
            if (Route::has($name)) {
                $urls->push([route($name), null, $prio]);
            }
        }
        foreach (TeamMember::publicProfiles()->get(['slug', 'updated_at']) as $t) {
            $urls->push([route('teachers.show', $t->slug), $t->updated_at, '0.6']);
        }
        foreach (\App\Models\JobPost::published()->get(['slug', 'updated_at']) as $j) {
            $urls->push([route('jobs.show', $j->slug), $j->updated_at, '0.6']);
        }
        $urls->push([route('employers.index'), null, '0.5']);
        foreach (\App\Models\Employer::where('status', 'approved')->get(['slug', 'updated_at']) as $e) {
            $urls->push([route('employers.show', $e->slug), $e->updated_at, '0.5']);
        }
        foreach ([
            [\App\Support\ContentSitemap::class, 'urls'],
            [\App\Http\Controllers\Site\ToolStudyController::class, 'sitemapUrls'],
            [\App\Support\ClinicalTools::class, 'sitemap'],
            [\App\Http\Controllers\Site\ToolReferenceController::class, 'sitemapUrls'],
        ] as $source) {
            if (is_callable($source)) {
                $urls = $urls->merge(collect($source())->map(fn ($u) => array_values((array) $u) + [null, null, '0.5']));
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls->unique(fn ($u) => $u[0]) as [$loc, $mod, $prio]) {
            $mod = is_string($mod) ? \Illuminate\Support\Carbon::parse($mod) : $mod;
            $xml .= '<url><loc>'.e($loc).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '').'<priority>'.($prio ?: '0.5').'</priority></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots()
    {
        $lines = ['User-agent: *', 'Disallow: /'.config('app.admin_path'), 'Disallow: /my', 'Disallow: /cart', 'Disallow: /checkout', 'Disallow: /attempt', 'Disallow: /result', 'Allow: /'];
        if ($extra = setting('robots_extra')) {
            $lines[] = $extra;
        }
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
