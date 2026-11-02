<?php

namespace App\Http\Controllers\Site\Content;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\SalaryScale;

class SalaryController extends Controller
{
    public function index()
    {
        $scales = SalaryScale::active()->ordered()->get()->groupBy('sector');

        $courses = Course::active()
            ->with(['category.parent', 'instructor'])
            ->where(fn ($q) => $q->where('title', 'like', '%Staff Nurse%')->orWhere('title', 'like', '%Nursing Supervisor%')->orWhere('title', 'like', '%Midwife%'))
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        return view('site.content.salary.index', compact('scales', 'courses'));
    }
}
