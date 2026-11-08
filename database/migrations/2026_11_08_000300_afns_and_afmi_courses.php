<?php

use App\Models\CareerPost;
use App\Models\Category;
use App\Models\Course;
use App\Models\Programme;
use App\Support\Sanitizer;
use Illuminate\Database\Migrations\Migration;

/**
 * Coaching courses for the two armed forces nursing routes (request of 8 Nov 2026):
 *  - AFNS: one package for the Army's DSSC (AFNS) written exam, viva and medical, under Job Care.
 *  - AFMI: BSc in Nursing admission in three packages like the recruitment course, under Admission Care.
 * Exam facts come from the official circulars quoted in the AFNS guide (career post below); the guide and the
 * courses link to each other. Fees were chosen by the Academy. Matched by code, so a rerun updates them.
 */
return new class extends Migration
{
    private const GUIDE = 'afns-army-nursing-and-afmi-bsc-guide-2026';

    private const GUIDE_MARK = '<h2>স্মার্ট ভিশনের প্রস্তুতি কোর্স</h2>';

    public function up(): void
    {
        $guideUrl = '/career/'.self::GUIDE;
        $jobCare = Category::where('type', 'course')->where('slug', 'job-care')->value('id');
        $admissionCare = Category::where('type', 'course')->where('slug', 'admission-care')->value('id');
        $bscBasic = Programme::where('slug', 'bsc-basic')->value('id');

        $common = [
            'mode' => 'hybrid', 'discount_fee' => null, 'needs_bnmc' => false, 'is_active' => true, 'is_featured' => false,
            'duration' => null, 'duration_months' => null, 'seats' => null, 'deadline' => null, 'access_days' => null,
        ];

        // AFNS: Army nursing officer commission for BSc nurses.
        $this->save('SV-AFNS', $common + [
            'title' => 'AFNS Army Nursing Officer Preparation',
            'title_bn' => 'এএফএনএস (সেনাবাহিনী নার্সিং অফিসার) প্রস্তুতি কোর্স',
            'slug' => 'afns-army-nursing-officer-preparation',
            'category_id' => $jobCare, 'programme_id' => null, 'fee' => 999, 'sort_order' => 10,
            'thumbnail' => 'uploads/seed/sva/banner-clinical.jpg', 'hero_image' => 'uploads/seed/sva/banner-clinical.jpg',
            'excerpt' => 'সেনাবাহিনীর ডিএসএসসি (এএফএনএস) কোর্সের ১০০ নম্বরের পেশাগত লিখিত পরীক্ষা, মৌখিক ও স্বাস্থ্য পরীক্ষার প্রস্তুতি, অনলাইন ও অফলাইনে।',
            'description' => '<p>বিএসসি ইন নার্সিং ও ইন্টার্নশিপ শেষ করা নারী নার্সদের জন্য বাংলাদেশ সেনাবাহিনীর সরাসরি স্বল্পমেয়াদি কমিশন (ডিএসএসসি, এএফএনএস) কোর্সের পূর্ণ প্রস্তুতি। লিখিত পরীক্ষা থেকে মৌখিক ও স্বাস্থ্য পরীক্ষা পর্যন্ত প্রতিটি ধাপ ধরে ধরে।</p>'
                .'<p><strong>নির্বাচনের ধাপ (২০২৬ সালের বিজ্ঞপ্তি অনুযায়ী):</strong> পেশাগত বিষয়ে ১০০ নম্বরের লিখিত পরীক্ষা, ডিজিএমএস অফিসে প্রাথমিক স্বাস্থ্য ও মৌখিক পরীক্ষা, সিএমএইচে চূড়ান্ত স্বাস্থ্য পরীক্ষা, তারপর মেধাক্রম অনুযায়ী চূড়ান্ত নির্বাচন।</p>'
                .'<p>যোগ্যতা, শারীরিক মান ও আবেদনের নিয়ম বিস্তারিত পড়ুন: <a href="'.$guideUrl.'">AFNS ও AFMI গাইড ২০২৬</a>। এটি স্মার্ট ভিশনের প্রস্তুতি কোর্স, সেনাবাহিনীর কোনো অফিসিয়াল কোর্স নয়। আবেদন করতে হবে join.army.mil.bd ওয়েবসাইটে।</p>',
            'syllabus' => '<ol>'
                .'<li><strong>লিখিত পরীক্ষা (১০০ নম্বর, পেশাগত বিষয়):</strong> বিজ্ঞপ্তিতে বিষয়ভিত্তিক নম্বর বণ্টন দেওয়া নেই, তাই বিএসসি ইন নার্সিংয়ের মূল পেশাগত বিষয়গুলো পড়ানো হবে: ফান্ডামেন্টালস অব নার্সিং, মেডিকেল-সার্জিক্যাল নার্সিং, মিডওয়াইফারি ও অবস্টেট্রিক নার্সিং, শিশু স্বাস্থ্য নার্সিং, কমিউনিটি হেলথ নার্সিং, মানসিক স্বাস্থ্য নার্সিং, ফার্মাকোলজি এবং নার্সিং ম্যানেজমেন্ট ও এথিক্স।</li>'
                .'<li><strong>মডেল টেস্ট:</strong> ১০০ নম্বরের পূর্ণাঙ্গ পরীক্ষা, ভুল বিশ্লেষণ ও Feedback।</li>'
                .'<li><strong>মৌখিক পরীক্ষা:</strong> আত্মপরিচয়, পেশাগত প্রশ্নোত্তর ও উপস্থাপনা। এসএসসি, এইচএসসি, বিএসসি ইন নার্সিং ও ইন্টার্নশিপের মূল সার্টিফিকেট ও মার্কশিট সঙ্গে রাখার চেকলিস্ট।</li>'
                .'<li><strong>স্বাস্থ্য পরীক্ষার প্রস্তুতি:</strong> বিজ্ঞপ্তির শারীরিক মান (উচ্চতা ১.৫৫ মিটার, ওজন ৪৬ কেজি, বুক ২৮ ও ৩০ ইঞ্চি, চোখের শর্ত) নিজে যাচাইয়ের নির্দেশনা।</li>'
                .'</ol>',
            'eligibility' => 'মহিলা নার্স: এসএসসি ও এইচএসসি দুটিতেই ন্যূনতম জিপিএ-৩.৫০, সরকার স্বীকৃত নার্সিং কলেজ থেকে বিএসসি ইন নার্সিং ও ইন্টার্নশিপ সম্পন্ন, জন্মসূত্রে বাংলাদেশি। ৪৪তম কোর্সে বয়স ছিল ০১ জানুয়ারি ২০২৭ তারিখে অনূর্ধ্ব ২৬ বছর। প্রতিটি নতুন বিজ্ঞপ্তির শর্ত মিলিয়ে নিন।',
            'features' => ['লিখিত, মৌখিক ও স্বাস্থ্য পরীক্ষা: তিন ধাপের প্রস্তুতি', 'অনলাইন লাইভ ক্লাস ও শাখায় অফলাইন ক্লাস', '১০০ নম্বরের মডেল টেস্ট ও Feedback', 'মৌখিক পরীক্ষার কাগজপত্রের চেকলিস্ট', 'এককালীন ফি, মাসিক নয়'],
            'benefits' => [
                'বিএসসি ইন নার্সিংয়ের পেশাগত বিষয়ভিত্তিক ক্লাস',
                'পূর্ণাঙ্গ মডেল টেস্ট, ভুল বিশ্লেষণ ও Feedback',
                'মৌখিক পরীক্ষার প্রশ্নোত্তর ও উপস্থাপনা অনুশীলন',
                'বিজ্ঞপ্তির শারীরিক মান ও কাগজপত্রের চেকলিস্ট',
                'নতুন বিজ্ঞপ্তি এলে তারিখ ও শর্তের আপডেট',
            ],
            'faqs' => [
                ['label' => 'ফি কি মাসিক?', 'value' => 'না। এটি এককালীন ফি, মাসিক নয়।'],
                ['label' => 'কারা ভর্তি হতে পারবেন?', 'value' => 'বিএসসি ইন নার্সিং ও ইন্টার্নশিপ শেষ করা বা শেষের পথে থাকা নারী নার্সরা, যাঁরা সেনাবাহিনীর এএফএনএস কোর্সে আবেদন করতে চান।'],
                ['label' => 'এটি কি সেনাবাহিনীর কোর্স?', 'value' => 'না। এটি স্মার্ট ভিশনের প্রস্তুতি কোর্স। সেনাবাহিনীতে আবেদন করতে হবে join.army.mil.bd ওয়েবসাইটে, আবেদন ফি ১,০০০ টাকা।'],
                ['label' => 'পরের বিজ্ঞপ্তি কবে?', 'value' => '২০২৬ সালে ফেব্রুয়ারি ও জুলাই মাসে দুটি কোর্সের বিজ্ঞপ্তি এসেছে। ৮ নভেম্বর ২০২৬ পর্যন্ত ৪৫তম কোর্সের বিজ্ঞপ্তি প্রকাশিত হয়নি।'],
            ],
        ]);

        // AFMI: BSc in Nursing admission after HSC, three packages like the recruitment course.
        $afmiCommon = $common + [
            'category_id' => $admissionCare, 'programme_id' => $bscBasic,
            'thumbnail' => 'uploads/seed/sva/banner-study-group.jpg', 'hero_image' => 'uploads/seed/sva/banner-study-group.jpg',
            'description' => '<p>আর্মড ফোর্সেস মেডিকেল ইনস্টিটিউট (এএফএমআই), ঢাকা সেনানিবাসের ৪ বছর মেয়াদি বিএসসি ইন নার্সিং কোর্সে ভর্তির MCQ পরীক্ষার প্রস্তুতি।</p>'
                .'<p><strong>ভর্তি পরীক্ষা (২০২৫-২০২৬ সেশনের বিজ্ঞপ্তি অনুযায়ী):</strong> ১ ঘণ্টার ১০০ নম্বরের MCQ। চূড়ান্ত মেধাক্রম ১৫০ নম্বরে: এসএসসি জিপিএ x ৫ (সর্বোচ্চ ২৫), এইচএসসি জিপিএ x ৫ (সর্বোচ্চ ২৫) এবং MCQ ১০০। তাই MCQ-এর প্রতিটি নম্বর মেধাক্রম বদলে দেয়।</p>'
                .'<p>যোগ্যতা, শারীরিক মান ও আবেদনের নিয়ম বিস্তারিত পড়ুন: <a href="'.$guideUrl.'">AFNS ও AFMI গাইড ২০২৬</a>। আবেদন করতে হবে www.afmibd.net ওয়েবসাইটে।</p>',
            'syllabus' => '<ol>'
                .'<li><strong>MCQ-এর বিষয়:</strong> এএফএমআই-এর বিজ্ঞপ্তিতে বিষয়ভিত্তিক প্রশ্ন বণ্টন দেওয়া নেই। নার্সিং ভর্তি পরীক্ষার প্রচলিত বিষয়গুলো পড়ানো হবে: জীববিজ্ঞান, রসায়ন, পদার্থবিজ্ঞান, ইংরেজি ও সাধারণ জ্ঞান।</li>'
                .'<li><strong>১ ঘণ্টায় ১০০ প্রশ্ন:</strong> সময় ধরে উত্তর করার কৌশল ও অনুশীলন।</li>'
                .'<li><strong>মডেল টেস্ট:</strong> পূর্ণাঙ্গ ১০০ নম্বরের MCQ, মেধাক্রম ও ভুল বিশ্লেষণ।</li>'
                .'<li><strong>মৌখিক ও ডাক্তারি পরীক্ষা:</strong> শারীরিক মান (উচ্চতা ১.৫৫ মিটার, ওজন ৩৯.৯২ কেজি, বুক ২৬ ও ২৮ ইঞ্চি) ও কাগজপত্রের চেকলিস্ট।</li>'
                .'</ol>',
            'eligibility' => 'ছাত্রী: এসএসসি ২০২১, ২০২২ বা ২০২৩ এবং এইচএসসি ২০২৩, ২০২৪ বা ২০২৫ সালে বিজ্ঞান বিভাগ থেকে পাস; দুই পরীক্ষা মিলিয়ে জিপিএ ন্যূনতম ৭.০০, কোনোটিতে ৩.০০-এর নিচে নয়; এইচএসসিতে জীববিজ্ঞানে ন্যূনতম জিপিএ ৩.০০; বয়স ১৭ থেকে ২২ বছর; অবিবাহিত (২০২৫-২০২৬ সেশনের শর্ত)। নতুন সেশনের বিজ্ঞপ্তি মিলিয়ে নিন।',
            'faqs' => [
                ['label' => 'ফি কি মাসিক?', 'value' => 'না। এটি এককালীন ফি, মাসিক নয়।'],
                ['label' => 'এটি কি এএফএমআই-এর কোর্স?', 'value' => 'না। এটি স্মার্ট ভিশনের ভর্তি প্রস্তুতি কোর্স। এএফএমআই-তে আবেদন করতে হবে www.afmibd.net ওয়েবসাইটে, আবেদন ফি ৭০০ টাকা (২০২৫-২০২৬ সেশন)।'],
                ['label' => 'এএফএমআই-তে পড়ার খরচ কত?', 'value' => 'বিজ্ঞপ্তি অনুযায়ী পড়ার সময় এএফএমআই-এর বাসস্থানে বিনামূল্যে থাকা ও খাওয়া। অন্য ফি বিজ্ঞপ্তিতে নেই, এএফএমআই থেকে জেনে নিন।'],
                ['label' => 'কোন প্যাকেজ নেব?', 'value' => 'শুরু থেকে পড়তে লং কোর্স, সংক্ষিপ্ত প্রস্তুতি ও রিভিশনের জন্য শর্ট কোর্স, শুধু পরীক্ষা ও Feedback চাইলে এক্সাম ব্যাচ।'],
            ],
        ];
        $afmiBenefits = [
            'জীববিজ্ঞান, রসায়ন, পদার্থবিজ্ঞান, ইংরেজি ও সাধারণ জ্ঞানের ক্লাস',
            '১ ঘণ্টায় ১০০ MCQ-এর সময় ধরে অনুশীলন',
            'পূর্ণাঙ্গ মডেল টেস্ট, মেধাক্রম ও ভুল বিশ্লেষণ',
            'মৌখিক ও ডাক্তারি পরীক্ষার চেকলিস্ট',
        ];
        $packages = [
            ['SV-AFMI-LONG', 'afmi-bsc-nursing-admission-long-course', 999, 11, 'AFMI BSc Nursing Admission: Long Course', 'এএফএমআই বিএসসি নার্সিং ভর্তি প্রস্তুতি: লং কোর্স',
                'বেসিক থেকে বিস্তারিত প্রস্তুতি: সব বিষয়ের ক্লাস, MCQ অনুশীলন ও মডেল টেস্ট।', $afmiBenefits,
                ['পাঁচ বিষয়ের পূর্ণ ক্লাস', 'অনলাইন লাইভ ক্লাস ও শাখায় অফলাইন ক্লাস', 'মডেল টেস্ট ও মেধাক্রম', 'এককালীন ফি, মাসিক নয়']],
            ['SV-AFMI-SHORT', 'afmi-bsc-nursing-admission-short-course', 499, 12, 'AFMI BSc Nursing Admission: Short Course', 'এএফএমআই বিএসসি নার্সিং ভর্তি প্রস্তুতি: শর্ট কোর্স',
                'সংক্ষিপ্ত প্রস্তুতি ও রিভিশন: গুরুত্বপূর্ণ অধ্যায়, MCQ অনুশীলন ও মডেল টেস্ট।', $afmiBenefits,
                ['গুরুত্বপূর্ণ অধ্যায়ের রিভিশন ক্লাস', 'অনলাইন লাইভ ক্লাস ও শাখায় অফলাইন ক্লাস', 'মডেল টেস্ট ও মেধাক্রম', 'এককালীন ফি, মাসিক নয়']],
            ['SV-AFMI-EXAM', 'afmi-bsc-nursing-admission-exam-batch', 199, 13, 'AFMI BSc Nursing Admission: Exam Batch', 'এএফএমআই বিএসসি নার্সিং ভর্তি প্রস্তুতি: এক্সাম ব্যাচ',
                'শুধু পরীক্ষা ও Feedback: ১ ঘণ্টার ১০০ নম্বরের মডেল টেস্ট। এক্সাম ব্যাচে কোচিং ক্লাস নেই।',
                ['পূর্ণাঙ্গ ১০০ নম্বরের MCQ মডেল টেস্ট', 'মেধাক্রম ও ভুল বিশ্লেষণ', 'এক্সাম ব্যাচে শুধু মডেল টেস্ট ও Feedback; কোচিং ক্লাস নেই'],
                ['পূর্ণাঙ্গ মডেল টেস্ট', 'মেধাক্রম ও Feedback', 'কোচিং ক্লাস নেই', 'এককালীন ফি, মাসিক নয়']],
        ];
        foreach ($packages as [$code, $slug, $fee, $order, $title, $titleBn, $excerpt, $benefits, $features]) {
            $this->save($code, $afmiCommon + [
                'title' => $title, 'title_bn' => $titleBn, 'slug' => $slug, 'fee' => $fee, 'sort_order' => $order,
                'excerpt' => $excerpt, 'benefits' => $benefits, 'features' => $features,
            ]);
        }

        $this->linkGuide();
    }

    public function down(): void
    {
        // Enrolments may exist by now, so the courses are switched off rather than deleted.
        Course::whereIn('code', ['SV-AFNS', 'SV-AFMI-LONG', 'SV-AFMI-SHORT', 'SV-AFMI-EXAM'])->update(['is_active' => false]);
        $guide = CareerPost::where('slug', self::GUIDE)->first();
        if ($guide && str_contains((string) $guide->body, self::GUIDE_MARK)) {
            $guide->forceFill(['body' => trim(strstr($guide->body, self::GUIDE_MARK, true))])->save();
        }
    }

    private function save(string $code, array $data): void
    {
        $course = Course::firstOrNew(['code' => $code]);
        $data['slug'] = $course->slug ?: $data['slug'];
        $data['excerpt_bn'] = $data['excerpt'];
        $data['description'] = Sanitizer::html($data['description']);
        $data['syllabus'] = Sanitizer::html($data['syllabus']);
        $course->forceFill($data)->save();
    }

    /** The guide ends with the preparation courses, once. */
    private function linkGuide(): void
    {
        $guide = CareerPost::where('slug', self::GUIDE)->first();
        if (! $guide || str_contains((string) $guide->body, self::GUIDE_MARK)) {
            return;
        }
        $links = Course::whereIn('code', ['SV-AFNS', 'SV-AFMI-LONG', 'SV-AFMI-SHORT', 'SV-AFMI-EXAM'])->orderBy('sort_order')->get()
            ->map(fn (Course $c) => '<li><a href="/courses/'.$c->slug.'">'.e($c->title_bn).'</a>, এককালীন ফি '.number_format((float) $c->fee).' টাকা</li>')
            ->implode('');
        $guide->forceFill(['body' => Sanitizer::html($guide->body.self::GUIDE_MARK
            .'<p>লিখিত ও MCQ পরীক্ষা থেকে মৌখিক ও স্বাস্থ্য পরীক্ষা পর্যন্ত প্রস্তুতির জন্য আমাদের কোর্স, অনলাইন ও শাখায় অফলাইনে:</p><ul>'.$links.'</ul>')])->save();
    }
};
