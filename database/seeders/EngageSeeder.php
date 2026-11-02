<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class EngageSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            ['first-lesson', 'First lesson done', 'প্রথম লেসন শেষ', 'You finished your first lesson. The first step is the hardest.', 'play-circle', 'lessons_completed', 1],
            ['course-25', 'Quarter way', 'কোর্সের ২৫% শেষ', 'Completed 25% of a course.', 'target', 'course_progress', 25],
            ['course-50', 'Halfway there', 'কোর্সের অর্ধেক শেষ', 'Completed 50% of a course.', 'compass', 'course_progress', 50],
            ['course-75', 'Final stretch', 'কোর্সের ৭৫% শেষ', 'Completed 75% of a course.', 'flag', 'course_progress', 75],
            ['course-100', 'Course finished', 'কোর্স সম্পন্ন', 'Completed every lesson of a course.', 'graduation', 'course_progress', 100],
            ['tests-10', 'Model Test 10 passed', '১০টি মডেল টেস্টে পাস', 'Passed 10 different model tests.', 'clipboard-check', 'tests_passed', 10],
            ['streak-7', '7-day streak', 'টানা ৭ দিন পড়া', 'Studied 7 days in a row.', 'zap', 'streak_days', 7],
            ['streak-30', '30-day streak', 'টানা ৩০ দিন পড়া', 'Studied 30 days in a row.', 'calendar', 'streak_days', 30],
            ['qb-100', '100 questions answered', '১০০টি প্রশ্নের উত্তর', 'Answered 100 question bank MCQs.', 'book-open', 'qb_answered', 100],
            ['qb-1000', '1000 questions answered', '১০০০টি প্রশ্নের উত্তর', 'Answered 1000 question bank MCQs.', 'book', 'qb_answered', 1000],
            ['weekly-top-10', 'Weekly top 10', 'সাপ্তাহিক সেরা ১০', 'Finished a week in the top 10 of the leaderboard.', 'trophy', 'leaderboard_top', 10],
        ];
        foreach ($badges as $i => [$key, $name, $nameBn, $description, $icon, $rule, $threshold]) {
            Badge::updateOrCreate(['key' => $key], [
                'name' => $name, 'name_bn' => $nameBn, 'description' => $description, 'icon' => $icon,
                'rule' => $rule, 'threshold' => $threshold, 'sort_order' => ($i + 1) * 10,
            ]);
        }
        Cache::forget('engage:badges');
    }
}
