<?php

use App\Models\AcademicYear;
use App\Models\Category;
use App\Models\Programme;
use Illuminate\Database\Migrations\Migration;

/** Adds the scope items "MPH / MSN guidance" and "Other Nursing and Midwifery Programmes" when missing. */
return new class extends Migration
{
    public function up(): void
    {
        if ($academic = Category::ofType('course')->where('slug', 'academic-higher-education')->first()) {
            Category::firstOrCreate(['slug' => 'mph-msn-guidance'], [
                'type' => 'course', 'parent_id' => $academic->id, 'name' => 'MPH / MSN Guidance', 'sort_order' => 3,
                'color' => $academic->color, 'icon' => $academic->icon,
            ]);
        }
        if (Programme::count() && ! Programme::where('slug', 'other-n-and-m')->exists()) {
            $p = Programme::create(['name' => 'Other Nursing and Midwifery Programmes', 'short_name' => 'Other N and M', 'slug' => 'other-n-and-m', 'sort_order' => 9]);
            foreach (['Certificate', 'Short course'] as $i => $y) {
                AcademicYear::create(['programme_id' => $p->id, 'name' => $y, 'sort_order' => $i]);
            }
        }
    }

    public function down(): void
    {
        Category::where('slug', 'mph-msn-guidance')->delete();
        Programme::where('slug', 'other-n-and-m')->delete();
    }
};
