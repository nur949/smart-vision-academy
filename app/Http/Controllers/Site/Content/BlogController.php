<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'category' => 'nullable|string|max:30',
            'q' => 'nullable|string|max:100',
        ]);
        $category = isset(BlogPost::CATEGORIES[$data['category'] ?? '']) ? $data['category'] : null;
        $search = trim((string) ($data['q'] ?? ''));

        $posts = BlogPost::published()
            ->with('author:id,name,avatar')
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.addcslashes($search, '\\%_').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like));
            })
            ->latestFirst()
            ->paginate(12)
            ->withQueryString();

        $featured = ! $category && $search === '' && $posts->currentPage() === 1
            ? $posts->getCollection()->firstWhere('is_featured', true)
            : null;

        return view('site.content.blog.index', compact('posts', 'featured', 'category', 'search'));
    }

    public function show(string $slug)
    {
        $post = BlogPost::published()->with('author')->where('slug', $slug)->firstOrFail();
        $related = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->orderByRaw('category = ? desc', [$post->category])
            ->latestFirst()
            ->limit(3)
            ->get(['id', 'title', 'slug', 'category', 'cover', 'published_at', 'reading_minutes']);

        return view('site.content.blog.show', compact('post', 'related'));
    }
}
