<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Course;

class BranchController extends Controller
{
    public function index()
    {
        $branches = Branch::active()->ordered()->get();

        return view('site.content.branches.index', compact('branches'));
    }

    public function show(string $slug)
    {
        $branch = Branch::active()->where('slug', $slug)->firstOrFail();

        $courses = Course::active()
            ->with(['category.parent', 'instructor'])
            ->where(function ($q) use ($branch) {
                $q->whereHas('batches', fn ($b) => $b->where('branch_id', $branch->id)->where('is_active', true))
                    ->orWhereIn('mode', ['offline', 'hybrid']);
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(9)
            ->get();

        $others = Branch::active()->ordered()->where('id', '!=', $branch->id)->get(['id', 'name', 'name_bn', 'slug']);

        return view('site.content.branches.show', compact('branch', 'courses', 'others'));
    }
}
