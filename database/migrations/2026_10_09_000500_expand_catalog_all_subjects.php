<?php

use App\Models\Course;
use App\Models\Setting;
use App\Models\Slider;
use Database\Seeders\CatalogExpansionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Widens the public copy from "nursing only" to every programme and subject in
 * the scope, adds sample courses/books/subjects for each category and seeds the
 * home page banner slides. Copy is only replaced while it still matches the
 * earlier seeded text, so admin edits are kept.
 */
return new class extends Migration
{
    public const COPY = [
        'hero_title' => ['নার্সিং ভর্তি, *BNMC লাইসেন্সিং* আর চাকরির প্রস্তুতি এক জায়গায়', 'ভর্তি, লাইসেন্সিং, চাকরি আর *সব বিষয়ের* একাডেমিক প্রস্তুতি'],
        'hero_text' => ['লাইভ ও রেকর্ড করা ক্লাস, প্রতি সপ্তাহে ফ্রি মডেল টেস্ট আর মেধাতালিকা, পরীক্ষার ধরন মেনে লেখা বই। ঢাকা থেকে চৌষট্টি জেলার শিক্ষার্থীরা আমাদের সাথে পড়ছেন।', 'Diploma, BSc, Post Basic, Midwifery আর MPH/MSN: সব প্রোগ্রামের সব বিষয়ে লাইভ ও রেকর্ডেড ক্লাস, ফ্রি মডেল টেস্ট আর পরীক্ষার ধরন মেনে লেখা বই।'],
        'site_tagline' => ['Nursing coaching, online exams and publications', 'Coaching, online exams and publications for every programme and subject'],
        'footer_text' => ['Smart Vision Academy prepares nursing and midwifery students across Bangladesh for admission, licensing, recruitment and academic exams.', 'Admission, licensing, recruitment and year-wise academic coaching for Diploma, BSc, Post Basic, Midwifery and MPH/MSN students, with online exams and publications.'],
        'about_title' => ['An academy built *by nurses, for nurses*', 'One academy for *every programme and subject*'],
        'about_intro' => ['Institution, coaching and publications working together so every nursing and midwifery student can prepare with confidence.', 'Institution, coaching and publications working together so every student, from admission to higher education, can prepare with confidence.'],
        'seo_description' => ['Smart Vision Academy: nursing admission, BNMC licensing, government and NGO recruitment coaching, free online model tests and nursing books with cash on delivery.', 'Smart Vision Academy: admission, BNMC licensing, recruitment and subject-wise academic coaching for Diploma, BSc, Post Basic, Midwifery and MPH/MSN, free model tests and books with cash on delivery.'],
    ];

    public function up(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            $s = Setting::firstOrNew(['key' => $key]);
            if ($s->value === null || $s->value === '' || trim($s->value) === trim($old)) {
                $s->value = $new;
                $s->save();
            }
        }

        // Only on a database that already holds the sample catalogue (fresh installs get it from DatabaseSeeder).
        if (Course::count() > 0) {
            (new CatalogExpansionSeeder)->run();
            self::seedSlides();
        }
        Cache::forget('site_settings');
    }

    public static function seedSlides(): void
    {
        if (Slider::count() > 0) {
            return;
        }
        foreach ([
            ['BNMC লাইসেন্সিং পরীক্ষার পূর্ণ প্রস্তুতি', '৪৮টি লাইভ ক্লাস, ২০টি পরীক্ষা আর প্রতিটি পরীক্ষার পর মেধাতালিকা। নভেম্বর ব্যাচে ভর্তি চলছে।', 'bnmc-lic-01', 'ভর্তি হোন', '/courses/bnmc-licensing-exam-complete-preparation'],
            ['সব প্রোগ্রামের বর্ষ ও বিষয়ভিত্তিক কোচিং', 'Diploma, BSc, Post Basic, Midwifery আর MPH/MSN: Anatomy থেকে Biostatistics, প্রতিটি বিষয়ের আলাদা ক্লাস।', 'aca-bsc-2', 'কোর্স দেখুন', '/coaching?category=academic-higher-education'],
            ['ফ্রি ক্লাস আর ফ্রি মডেল টেস্ট', 'রেজিস্ট্রেশন করে ফ্রি ওরিয়েন্টেশন ক্লাসে বসুন, প্রতি শুক্রবার রাতে ফ্রি মডেল টেস্ট দিন।', 'lic-free-1', 'ফ্রি টেস্ট দিন', '/tests'],
        ] as $i => [$title, $sub, $img, $btn, $url]) {
            Slider::create(['title' => $title, 'subtitle' => $sub, 'image' => 'uploads/seed/banners/'.$img.'.jpg', 'button_text' => $btn, 'button_url' => $url, 'sort_order' => $i]);
        }
    }

    public function down(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            Setting::where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
        Cache::forget('site_settings');
    }
};
