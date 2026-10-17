<?php

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Version 2 (brief): Bangla-first UI. Adds per-user language, English names
 * for categories, and the eight course categories from the brief. Existing
 * courses are moved into the closest new category; old categories stay in
 * place (inactive) so nothing is lost.
 */
return new class extends Migration
{
    /** slug => [Bangla name, English name, icon, colour, [existing child slugs that move here]] */
    public const CATEGORIES = [
        'nursing-admission-free' => ['নার্সিং ভর্তি ফ্রি কোর্স', 'Free Nursing Admission Courses', 'gift', '#1CAB55', []],
        'nursing-admission-full' => ['নার্সিং ভর্তি পূর্ণাঙ্গ কোর্স', 'Nursing Admission Full Courses', 'graduation', '#E5383B', ['nursing-admission', 'post-basic-admission', 'mph-msn-admission']],
        'nursing-exam-prep' => ['নার্সিং পরীক্ষা প্রস্তুতি', 'Nursing Exam Preparation', 'book-open', '#5B3DF5', ['diploma-academic', 'bsc-academic', 'post-basic-academic', 'practical-viva-and-osce', 'bnmc-licensing', 'nclex-preparation', 'ielts-oet', 'mph-msn-guidance']],
        'midwifery-prep' => ['মিডওয়াইফারি প্রস্তুতি', 'Midwifery Preparation', 'heart-pulse', '#D946EF', []],
        'senior-staff-nurse' => ['সিনিয়র স্টাফ নার্স নিয়োগ প্রস্তুতি', 'Senior Staff Nurse Recruitment', 'briefcase', '#0EA5E9', ['government-nursing', 'ngo-private-hospital', 'question-bank-practice']],
        'medtech-pharmacist' => ['মেডিকেল টেকনোলজিস্ট ও ফার্মাসিস্ট নিয়োগ প্রস্তুতি', 'Medical Technologist and Pharmacist Recruitment', 'microscope', '#F59E0B', []],
        'sacmo-health-assistant' => ['SACMO ও স্বাস্থ্য সহকারী নিয়োগ প্রস্তুতি', 'SACMO and Health Assistant Recruitment', 'stethoscope', '#14B8A6', []],
        'govt-job-prep' => ['সরকারি চাকরি প্রস্তুতি', 'Government Job Preparation', 'building', '#334155', []],
    ];

    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'locale')) {
                $t->string('locale', 5)->nullable();
            }
            if (! Schema::hasColumn('users', 'notices_seen_at')) {
                $t->timestamp('notices_seen_at')->nullable();
            }
        });
        Schema::table('categories', function (Blueprint $t) {
            if (! Schema::hasColumn('categories', 'name_en')) {
                $t->string('name_en')->nullable()->after('name');
            }
        });
        self::apply();
    }

    public static function apply(): void
    {
        $i = 0;
        foreach (self::CATEGORIES as $slug => [$bn, $en, $icon, $color, $moves]) {
            $cat = Category::firstOrCreate(['type' => 'course', 'slug' => $slug], ['name' => $bn, 'name_en' => $en, 'icon' => $icon, 'color' => $color, 'sort_order' => $i, 'is_active' => true]);
            $cat->update(['parent_id' => null, 'sort_order' => $i]);
            $ids = Category::where('type', 'course')->whereIn('slug', $moves)->pluck('id');
            if ($ids->isNotEmpty()) {
                Course::whereIn('category_id', $ids)->update(['category_id' => $cat->id]);
            }
            $i++;
        }
        // Free courses go to the free category.
        $free = Category::where('type', 'course')->where('slug', 'nursing-admission-free')->value('id');
        Course::where('fee', 0)->update(['category_id' => $free]);
        // Retire the old tree: deactivate categories that no longer hold courses.
        $keep = array_keys(self::CATEGORIES);
        Category::where('type', 'course')->whereNotIn('slug', $keep)->update(['is_active' => false]);
        \Illuminate\Support\Facades\Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['locale', 'notices_seen_at']));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('name_en'));
    }
};
