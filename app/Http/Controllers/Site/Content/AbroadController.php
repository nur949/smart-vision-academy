<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\AbroadGuide;

class AbroadController extends Controller
{
    public function index()
    {
        $guides = AbroadGuide::active()->ordered()->get(['id', 'country', 'slug', 'flag', 'title', 'summary', 'exams']);

        return view('site.content.abroad.index', compact('guides'));
    }

    public function show(string $slug)
    {
        $guide = AbroadGuide::active()->where('slug', $slug)->firstOrFail();
        $guide->load(['courses' => fn ($q) => $q->where('courses.is_active', true)->with(['category.parent', 'instructor'])]);
        $others = AbroadGuide::active()->ordered()->where('id', '!=', $guide->id)->get(['id', 'country', 'slug', 'flag']);

        return view('site.content.abroad.show', compact('guide', 'others'));
    }
}
