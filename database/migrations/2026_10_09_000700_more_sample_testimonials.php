<?php

use App\Models\Testimonial;
use Illuminate\Database\Migrations\Migration;

/** Extra sample reviews so the home review carousel has enough cards. Replace with real ones. */
return new class extends Migration
{
    public const ROWS = [
        ['Taslima Khatun', 'Diploma in Midwifery, Khulna', 'মিডওয়াইফারির ক্লাসগুলো একদম হাতে ধরে বোঝানো হয়। প্রতিটা অধ্যায়ের শেষে যে MCQ টেস্ট থাকে, তাতে নিজের দুর্বল জায়গা ধরা পড়ে। হোস্টেলে বসে মোবাইলেই সব রেকর্ডিং দেখেছি।', 'Diploma Midwifery 2nd year, A grade', 5],
        ['Md. Arif Hossain', 'Senior Staff Nurse, Sylhet', 'সরকারি নিয়োগ ব্যাচের মডেল টেস্টগুলো আসল পরীক্ষার মতোই ছিল। ভাইভা বোর্ডের প্র্যাকটিস সেশনে আমার আত্মবিশ্বাস অনেক বেড়েছে। এখন সিনিয়র স্টাফ নার্স হিসেবে যোগ দিয়েছি।', 'Senior Staff Nurse, DGNM 2026', 5],
        ['Nusrat Jahan Mim', 'MPH student, Dhaka', 'থিসিস গাইডেন্স কোর্সটা না নিলে SPSS দিয়ে ডেটা অ্যানালাইসিস করতে পারতাম না। মেন্টর প্রতিটা চ্যাপ্টার ধরে ফিডব্যাক দিয়েছেন, প্রথমবারেই প্রপোজাল ডিফেন্সে পাস করেছি।', 'MPH proposal approved', 4],
    ];

    public function up(): void
    {
        self::add();
    }

    public static function add(): void
    {
        if (Testimonial::count() >= 6) {
            return;
        }
        foreach (self::ROWS as $i => [$name, $role, $quote, $ach, $rating]) {
            Testimonial::firstOrCreate(['name' => $name], ['role' => $role, 'quote' => $quote, 'achievement' => $ach, 'rating' => $rating, 'sort_order' => 10 + $i, 'is_active' => true]);
        }
    }

    public function down(): void
    {
        Testimonial::whereIn('name', array_column(self::ROWS, 0))->delete();
    }
};
