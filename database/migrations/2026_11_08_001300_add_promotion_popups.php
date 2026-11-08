<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Three promotions that take turns as visitors move through the site: a course, the Academy's
 * own recruitment books and the premium plan. Each shows once per visit, one per page view
 * (mod-grow.js). Staff edit or switch them off under Admin > Popups. No prices are written in
 * the text except the course fee, which comes from the course record.
 */
return new class extends Migration
{
    private const TITLES = ['নার্স ও মিডওয়াইফ নিয়োগ প্রস্তুতি: লং কোর্স', 'Smart Vision-এর নিয়োগ প্রস্তুতির বই', 'প্রিমিয়ামে সব খুলে নাও'];

    public function up(): void
    {
        $fee = (int) DB::table('courses')->where('code', 'SV-REC-LONG')->value('fee');
        $course = DB::table('courses')->where('code', 'SV-REC-LONG')->value('slug');
        $rows = [
            [
                'title' => self::TITLES[0],
                'body' => 'প্রিলি, লিখিত ও ভাইভা: এক ভর্তিতে তিন ধাপের প্রস্তুতি, বইয়ের সম্পাদক ও অভিজ্ঞ টিউটরদের অনলাইন ক্লাসে।'.($fee ? ' এককালীন ফি '.$fee.' টাকা।' : ''),
                'image' => 'uploads/seed/brand-sva/course-recruitment.webp',
                'button_text' => 'কোর্সটি দেখো', 'button_url' => $course ? '/courses/'.$course : '/all-course',
                'sort_order' => 1,
            ],
            [
                'title' => self::TITLES[1],
                'body' => 'সিনিয়র স্টাফ নার্স ও মিডওয়াইফ নিয়োগের ডাইজেস্ট, লিখিত বুলেটিন ও ব্যাখ্যাসহ প্রশ্নব্যাংক। ঘরে বসে অর্ডার করো।',
                'image' => 'uploads/seed/brand-sva/book-master-vol1.webp',
                'button_text' => 'বইগুলো দেখো', 'button_url' => '/shop?category=job-govt-nurse',
                'sort_order' => 2,
            ],
            [
                'title' => self::TITLES[2],
                'body' => 'প্রশ্নব্যাংকের সব প্রশ্নের উত্তর ও ব্যাখ্যা, সব পেইড পরীক্ষা আর সীমাহীন প্রশ্নপত্র তৈরি, এক সাবস্ক্রিপশনে।',
                'image' => null,
                'button_text' => 'প্ল্যান দেখো', 'button_url' => '/exam-system/subscribe',
                'sort_order' => 3,
            ],
        ];
        foreach ($rows as $row) {
            if (DB::table('popups')->where('title', $row['title'])->exists()) {
                continue;
            }
            DB::table('popups')->insert($row + [
                'trigger' => 'time_delay', 'delay_seconds' => 8, 'scroll_percent' => 50, 'pages' => 'all', 'audience' => 'all',
                'frequency' => 'session', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Cache::forget('grow.popups');
    }

    public function down(): void
    {
        DB::table('popups')->whereIn('title', self::TITLES)->delete();
        Cache::forget('grow.popups');
    }
};
