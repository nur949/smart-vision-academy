<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\NewsPost;
use App\Models\OfficialLink;
use App\Models\Taxonomy;
use App\Support\QrMaker;
use Illuminate\Http\Request;

/** More pages: News & Activities, Official Links & QR. */
class MoreController extends Controller
{
    public function news(Request $request)
    {
        $type = $request->get('type');
        $posts = NewsPost::published()->when(isset(Taxonomy::NEWS_TYPES[$type]), fn ($q) => $q->where('type', $type))
            ->orderByDesc('is_featured')->orderByRaw('COALESCE(published_at, created_at) DESC')->paginate(12)->withQueryString();
        $upcoming = NewsPost::published()->where('type', 'event')->where('event_at', '>', now())->orderBy('event_at')->limit(3)->get();

        return view('site.more.news', compact('posts', 'upcoming', 'type'));
    }

    public function newsShow(string $slug)
    {
        $post = NewsPost::published()->where('slug', $slug)->firstOrFail();
        $more = NewsPost::published()->where('id', '!=', $post->id)->where('type', $post->type)->latest('published_at')->limit(3)->get();

        return view('site.more.news-show', compact('post', 'more'));
    }

    public function links()
    {
        $links = OfficialLink::active()->orderBy('sort_order')->get();
        $branches = Branch::active()->ordered()->get();

        return view('site.more.links', compact('links', 'branches'));
    }

    /** Permanent redirect address printed in QR codes; destination is editable in admin. */
    public function go(string $slug)
    {
        $link = OfficialLink::active()->where('slug', $slug)->firstOrFail();
        $link->increment('click_count');

        return redirect()->away($link->url, 302);
    }

    public function qr(Request $request, string $slug)
    {
        $link = OfficialLink::active()->where('slug', $slug)->firstOrFail();

        return response(QrMaker::png($link->permanentUrl(), 800), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="qr-'.$link->slug.'.png"',
        ]);
    }
}
