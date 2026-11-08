<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * Nurse and midwife recruitment preparation as printed on the Academy's flyer (November 2026):
 * one enrolment covers preliminary, written and viva, in three packages. The fee is one-time,
 * not monthly, and books are bought separately. Matched by code, so running it again updates them.
 */
class RecruitmentCoursesSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::where('slug', 'job-care')->value('id');
        $thumb = 'uploads/seed/brand-sva/course-recruitment.webp';
        $hero = 'uploads/seed/brand-sva/ad-recruitment.webp';

        $common = [
            'নিজস্ব বইভিত্তিক ক্লাস ও MCQ অনুশীলন (প্রিলিমিনারি)',
            'নিজস্ব বইভিত্তিক ক্লাস ও উত্তর লেখার কৌশল (লিখিত)',
            'নিজস্ব বইভিত্তিক প্রশ্নোত্তর, আত্মপরিচয় ও উত্তর উপস্থাপনা (ভাইভা)',
            'বিগত নিয়োগ, BCS ও মন্ত্রণালয়ের প্রশ্ন সমাধান',
            'পূর্ণাঙ্গ মডেল টেস্ট, খাতা মূল্যায়ন ও Feedback',
            'ভুল বিশ্লেষণ, Revision ও Doubt-solving',
            'Continuous Mentorship: WhatsApp-এ প্রশ্ন জমা দিন, নির্ধারিত সময়ে মেন্টরের উত্তর পান',
        ];
        $faqs = [
            ['label' => 'ফি কি মাসিক?', 'value' => 'না। এটি এককালীন ফি, মাসিক নয়।'],
            ['label' => 'বই কি ফির মধ্যে আছে?', 'value' => 'না। Smart Vision-এর প্রিলিমিনারি ও লিখিত বই আলাদাভাবে কিনতে হবে। বই অর্ডার: 01310326682।'],
            ['label' => 'ক্লাস কারা নেন?', 'value' => 'বইয়ের সম্পাদক ও অভিজ্ঞ External Tutors, সরাসরি অনলাইন ক্লাসে।'],
        ];

        $courses = [
            [
                'code' => 'SV-REC-LONG', 'slug' => 'nurse-midwife-recruitment-long-course', 'fee' => 999, 'order' => 1, 'featured' => true,
                'title' => 'Nurse and Midwife Recruitment: Long Course', 'title_bn' => 'নার্স ও মিডওয়াইফ নিয়োগ প্রস্তুতি: লং কোর্স',
                'excerpt' => 'বেসিক থেকে বিস্তারিত প্রস্তুতি: প্রিলি, লিখিত ও ভাইভা, এক ভর্তিতে।',
                'benefits' => $common,
                'features' => ['প্রিলি, লিখিত ও ভাইভা: তিন ধাপের ক্লাস', 'বইয়ের সম্পাদক ও External Tutors-এর অনলাইন ক্লাস', 'মডেল টেস্ট ও খাতা মূল্যায়ন', 'WhatsApp মেন্টরশিপ', 'এককালীন ফি, মাসিক নয়'],
            ],
            [
                'code' => 'SV-REC-SHORT', 'slug' => 'nurse-midwife-recruitment-short-course', 'fee' => 499, 'order' => 2, 'featured' => true,
                'title' => 'Nurse and Midwife Recruitment: Short Course', 'title_bn' => 'নার্স ও মিডওয়াইফ নিয়োগ প্রস্তুতি: শর্ট কোর্স',
                'excerpt' => 'সংক্ষিপ্ত প্রস্তুতি ও রিভিশন: প্রিলি, লিখিত ও ভাইভা।',
                'benefits' => $common,
                'features' => ['প্রিলি, লিখিত ও ভাইভা: সংক্ষিপ্ত প্রস্তুতি ও রিভিশন', 'বইয়ের সম্পাদক ও External Tutors-এর অনলাইন ক্লাস', 'মডেল টেস্ট ও Feedback', 'WhatsApp মেন্টরশিপ', 'এককালীন ফি, মাসিক নয়'],
            ],
            [
                'code' => 'SV-REC-EXAM', 'slug' => 'nurse-midwife-recruitment-exam-batch', 'fee' => 199, 'order' => 3, 'featured' => false,
                'title' => 'Nurse and Midwife Recruitment: Exam Batch', 'title_bn' => 'নার্স ও মিডওয়াইফ নিয়োগ প্রস্তুতি: এক্সাম ব্যাচ',
                'excerpt' => 'শুধু পরীক্ষা ও Feedback। এক্সাম ব্যাচে কোচিং ক্লাস নেই।',
                'benefits' => [
                    'পূর্ণাঙ্গ মডেল টেস্ট',
                    'ভুল সংশোধন ও Feedback',
                    'বিগত নিয়োগ, BCS ও মন্ত্রণালয়ের প্রশ্ন সমাধান',
                    'এক্সাম ব্যাচে শুধু Model Test, ভুল সংশোধন ও Feedback; কোচিং ক্লাস নেই',
                ],
                'features' => ['পূর্ণাঙ্গ মডেল টেস্ট', 'ভুল সংশোধন ও Feedback', 'কোচিং ক্লাস নেই', 'এককালীন ফি, মাসিক নয়'],
            ],
        ];

        foreach ($courses as $c) {
            $course = Course::firstOrNew(['code' => $c['code']]);
            $course->forceFill([
                'title' => $c['title'], 'title_bn' => $c['title_bn'], 'slug' => $course->slug ?: $c['slug'], 'category_id' => $category,
                'excerpt' => $c['excerpt'], 'excerpt_bn' => $c['excerpt'],
                'description' => '<p>নার্স ও মিডওয়াইফ সরকারি নিয়োগ পরীক্ষার প্রস্তুতিতে সহায়ক হিসেবে যে বই সবাই বেছে নেয়, সেই Smart Vision-এর প্রিলি ও লিখিত বইয়ের A to Z এবার হাতে-কলমে শেখাবেন বইয়ের সম্পাদক ও অভিজ্ঞ External Tutors, সরাসরি অনলাইন ক্লাসে।</p>'
                    .'<p><strong>নিজস্ব বই, নিজস্ব কোচিং। একবার ভর্তি, তিন ধাপের প্রস্তুতি: প্রিলিমিনারি, লিখিত ও ভাইভা।</strong></p>'
                    .'<p>এককালীন ফি, মাসিক নয়। বই আলাদাভাবে কিনতে হবে। কোচিংয়ে ভর্তি: 01335286318।</p>',
                'eligibility' => 'নার্স ও মিডওয়াইফ সরকারি নিয়োগ পরীক্ষার প্রার্থী।',
                'mode' => 'online', 'fee' => $c['fee'], 'discount_fee' => null,
                'benefits' => $c['benefits'], 'features' => $c['features'], 'faqs' => $faqs,
                'thumbnail' => $thumb, 'hero_image' => $hero,
                'needs_bnmc' => false, 'is_featured' => $c['featured'], 'sort_order' => $c['order'], 'is_active' => true,
            ])->save();
        }

        $this->command?->info(count($courses).' recruitment packages saved.');
    }
}
