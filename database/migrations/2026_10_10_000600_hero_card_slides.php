<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hero slides as live HTML cards (Bangla text, course price and counts)
 * instead of flat English banner images. Old image slides keep working:
 * layout "image" shows the picture as before.
 */
return new class extends Migration
{
    /** Seeded English banner titles that are replaced by card slides. */
    public const OLD = [
        'Complete preparation for the BNMC licensing exam',
        'Year-wise and subject-wise academic coaching',
        'Free classes and free model tests',
    ];

    /** [course code or null, title, subtitle, tag, colour, photo, button text, link] */
    public const CARDS = [
        ['BNMC-LIC-01', 'BNMC লাইসেন্সিং পরীক্ষার পূর্ণ প্রস্তুতি', 'সিলেবাসের প্রতিটি অধ্যায় লাইভ ক্লাসে, সাথে লেকচার শিট আর প্রতি সপ্তাহে মডেল টেস্ট।', 'ভর্তি চলছে', '#C62F33', 'uploads/seed/pexels/course-bnmc.jpg', 'ভর্তি হও', null],
        ['ADM-NUR-27', 'নার্সিং ভর্তি পরীক্ষা ২০২৭', 'বাংলা, ইংরেজি, গণিত, সাধারণ জ্ঞান আর বিজ্ঞান, ভর্তি পরীক্ষার পুরো সিলেবাস এক কোর্সে।', 'নতুন ব্যাচ', '#4A2FD6', 'uploads/seed/pexels/course-admission.jpg', 'বিস্তারিত দেখো', null],
        [null, 'ফ্রি MCQ প্র্যাকটিস, যখন খুশি', 'বিষয় আর টপিক বেছে নিজের প্রশ্নসেট বানাও। প্রতিটি উত্তরের সাথে ব্যাখ্যা, নেগেটিভ মার্কিংসহ।', 'সম্পূর্ণ ফ্রি', '#148A47', 'uploads/seed/pexels/course-diploma.jpg', 'প্র্যাকটিস শুরু করো', '/practice'],
    ];

    public function up(): void
    {
        Schema::table('sliders', function (Blueprint $t) {
            if (! Schema::hasColumn('sliders', 'layout')) {
                $t->string('layout', 10)->default('image');
                $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
                $t->string('tag', 60)->nullable();
                $t->string('color', 20)->nullable();
            }
        });
        self::apply();
    }

    public static function apply(): void
    {
        if (DB::table('sliders')->where('layout', 'card')->exists()) {
            return;
        }
        // Only retire the seeded banners; slides the Academy added stay.
        DB::table('sliders')->whereIn('title', self::OLD)->update(['is_active' => false]);
        $now = now();
        foreach (self::CARDS as $i => [$code, $title, $sub, $tag, $color, $photo, $btn, $url]) {
            $course = $code ? DB::table('courses')->where('code', $code)->first(['id', 'slug']) : null;
            if ($code && ! $course) {
                $course = DB::table('courses')->where('is_active', true)->orderByDesc('is_featured')->orderBy('sort_order')->skip($i)->first(['id', 'slug']);
            }
            DB::table('sliders')->insert([
                'layout' => 'card', 'title' => $title, 'subtitle' => $sub, 'tag' => $tag, 'color' => $color,
                'image' => is_file(public_path($photo)) ? $photo : null, 'course_id' => $course?->id,
                'button_text' => $btn, 'button_url' => $url ?? ($course ? '/courses/'.$course->slug : '/all-course'),
                'sort_order' => $i - 10, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
    }
};
