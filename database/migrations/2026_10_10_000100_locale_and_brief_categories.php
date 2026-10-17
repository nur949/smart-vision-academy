<?php

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Version 2 (brief): Bangla-first UI. Adds per-user language, English names
 * for categories, and the five coaching categories from the Coaching/LMS
 * feedback (Oct 2026): Admission, Job, Academic, Licensing Care and English
 * for Nurses & Midwives. Existing courses move into the closest new category;
 * old categories stay in place (inactive) so nothing is lost.
 */
return new class extends Migration
{
    /** slug => [Bangla name, English name, icon, colour, [existing child slugs that move here]] */
    public const CATEGORIES = [
        'admission-care' => ['অ্যাডমিশন কেয়ার', 'Admission Care', 'graduation', '#E5383B', ['nursing-admission', 'post-basic-admission', 'mph-msn-admission']],
        'job-care' => ['জব কেয়ার', 'Job Care', 'briefcase', '#0EA5E9', ['government-nursing', 'ngo-private-hospital', 'question-bank-practice']],
        'academic-care' => ['একাডেমিক কেয়ার', 'Academic Care', 'book-open', '#5B3DF5', ['diploma-academic', 'bsc-academic', 'post-basic-academic', 'mph-msn-guidance', 'practical-viva-and-osce']],
        'licensing-care' => ['লাইসেন্সিং কেয়ার', 'Licensing Care', 'award', '#0f766e', ['bnmc-licensing', 'nclex-preparation']],
        'english-nurses-midwives' => ['ইংরেজি (নার্স ও মিডওয়াইফ)', 'English for Nurses & Midwives', 'globe', '#F59E0B', ['ielts-oet']],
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
