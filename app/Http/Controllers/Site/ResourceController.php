<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\QrCode;
use App\Models\QrScan;
use App\Models\Resource;
use App\Models\ResourceComment;
use App\Models\Taxonomy;
use App\Support\Uploader;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    public function index(Request $request)
    {
        $query = Resource::listed()->with('book:id,cover');
        if ($t = $request->get('type')) {
            $query->where('type', $t);
        }
        if (isset(Taxonomy::PURPOSES[$p = $request->get('purpose')])) {
            $query->where('purpose', $p);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('description', 'like', "%$q%"));
        }
        $resources = $query->orderByDesc('is_featured')->latest()->paginate(18)->withQueryString();
        $types = collect(Taxonomy::RESOURCE_TYPES)->only(Resource::listed()->distinct()->pluck('type'));
        return view('site.resources.index', compact('resources', 'types'));
    }

    public function show(Request $request, string $slug)
    {
        $resource = Resource::where('slug', $slug)->with(['book', 'course', 'exam', 'batch.course'])->firstOrFail();
        $error = $resource->accessError($request->user());
        if ($error === 'login') {
            return redirect()->guest(route('login'))->with('status', __('Please log in to open this resource.'));
        }
        if (! $error) {
            $resource->increment('view_count');
        }
        $related = Resource::listed()->with('book:id,cover')->where('id', '!=', $resource->id)->where(fn ($q) => $q->where('type', $resource->type)->orWhere('book_id', $resource->book_id))->limit(3)->get();
        $comments = $error ? collect() : $resource->comments()->approved()->with('user:id,name,avatar')->latest()->limit(50)->get();
        $likedByMe = $resource->isLikedBy($request->user());

        return view('site.resources.show', compact('resource', 'error', 'related', 'comments', 'likedByMe'));
    }

    public function like(Request $request, string $slug)
    {
        $resource = Resource::where('slug', $slug)->firstOrFail();
        abort_if($resource->accessError($request->user()) !== null, 403);

        $resource->likes()->toggle($request->user()->id);
        $resource->forceFill(['like_count' => $resource->likes()->count()])->saveQuietly();

        return back()->withFragment('res-engage');
    }

    public function comment(Request $request, string $slug)
    {
        $resource = Resource::where('slug', $slug)->firstOrFail();
        abort_if($resource->accessError($request->user()) !== null, 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:1000']]);
        $resource->comments()->create([
            'user_id' => $request->user()->id,
            'body' => trim(strip_tags($data['body'])),
        ]);
        $resource->forceFill(['comment_count' => $resource->comments()->approved()->count()])->saveQuietly();

        return back()->withFragment('res-comments')->with('status', __('Your comment has been posted.'));
    }

    public function deleteComment(Request $request, string $slug, ResourceComment $comment)
    {
        $resource = Resource::where('slug', $slug)->firstOrFail();
        abort_unless($comment->resource_id === $resource->id, 404);
        abort_unless($request->user()->id === $comment->user_id || $request->user()->isStaff(), 403);

        $comment->delete();
        $resource->forceFill(['comment_count' => $resource->comments()->approved()->count()])->saveQuietly();

        return back()->withFragment('res-comments');
    }

    /** Stream a resource file after the access check. */
    public function file(Request $request, string $slug)
    {
        $resource = Resource::where('slug', $slug)->firstOrFail();
        $error = $resource->accessError($request->user());
        if ($error === 'login') {
            return redirect()->guest(route('login'));
        }
        abort_if($error, 403, $error ?? '');
        $abs = Uploader::absolute($resource->file);
        abort_unless($abs, 404);
        $download = $request->boolean('download') && $resource->allow_download;
        if ($download) {
            $resource->increment('download_count');
            return response()->download($abs, \Illuminate\Support\Str::slug($resource->title).'.'.pathinfo($abs, PATHINFO_EXTENSION));
        }
        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, max-age=600', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Permanent QR address printed in books: /q/{code}. */
    public function qr(Request $request, string $code)
    {
        $qr = QrCode::where('code', strtoupper($code))->first();
        if (! $qr || ! $qr->is_active || ! ($dest = $qr->destination())) {
            return response()->view('site.qr-missing', ['qr' => $qr], 404);
        }
        // Per-QR access gate, independent of the target. QR is never a substitute for paid-course access.
        $level = $qr->access_level ?? 'inherit';
        if (in_array($level, ['login', 'restricted'], true) && ! $request->user()) {
            return redirect()->guest(route('login'))->with('status', __('Please sign in to open this resource.'));
        }
        if ($level === 'restricted') {
            $target = $qr->target();
            if ($target instanceof \App\Models\Resource && $target->accessError($request->user())) {
                return response()->view('site.qr-missing', ['qr' => $qr, 'restricted' => true], 403);
            }
        }
        $qr->increment('scan_count');
        $qr->forceFill(['last_scanned_at' => now()])->saveQuietly();
        QrScan::create([
            'qr_code_id' => $qr->id,
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 250),
            'created_at' => now(),
        ]);
        return redirect()->away($dest, 302);
    }
}
