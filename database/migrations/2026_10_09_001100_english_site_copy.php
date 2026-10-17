<?php

use App\Models\Question;
use App\Models\Setting;
use App\Models\Slider;
use App\Models\Testimonial;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * The public site is English-only. Replaces the earlier Bangla sample copy
 * (settings, home slides, demo reviews and demo questions) with English.
 * A value is only replaced while it still contains Bangla text, so English
 * content the Academy has typed in the admin panel is never touched.
 * Bangla is still fully supported for content the Academy adds itself.
 */
return new class extends Migration
{
    public const SETTINGS = [
        'hero_kicker' => 'The exam preparation platform for nursing and midwifery students',
        'hero_title' => 'Prepare for admission, licensing, jobs and *every subject*',
        'hero_text' => 'Live and recorded classes for Diploma, BSc, Post Basic, Midwifery and MPH/MSN, free weekly model tests with merit lists, and books written for your exam.',
        'hero_primary_text' => 'Explore courses',
        'hero_secondary_text' => 'Take a free model test',
        'hero_chip_title' => 'Live class tonight at 8 PM',
        'hero_chip_text' => 'BNMC Licensing batch',
        'cta_title' => 'Start your preparation today',
        'cta_text' => 'Not sure which course is right for you? Call us and our admission team will gladly help.',
        'about_mission' => 'Bring quality, affordable exam preparation to every nursing and midwifery student in Bangladesh.',
        'about_vision' => 'A trusted national platform for nursing education, careers, research and publications.',
        'chairman_message' => "Nursing is a profession of knowledge and compassion. We started Smart Vision Academy so that a student from any district can learn from experienced teachers, practise with real exam patterns and grow into a confident professional.\n\nWe promise to keep our classes, tests and books honest, up to date and affordable.",
        'hero_photo_caption_2' => 'Practical class',
    ];

    public const SLIDES = [
        ['Complete preparation for the BNMC licensing exam', '48 live classes, 20 exams and a merit list after every test. Admission is open for the November batch.', 'Enroll now'],
        ['Year-wise and subject-wise academic coaching', 'Diploma, BSc, Post Basic, Midwifery and MPH/MSN: separate classes for every subject from Anatomy to Biostatistics.', 'View courses'],
        ['Free classes and free model tests', 'Register for the free orientation class and take a free model test every Friday night.', 'Take a free test'],
    ];

    public const REVIEWS = [
        'Taslima Khatun' => 'The midwifery classes explain everything step by step. The MCQ test at the end of each chapter shows exactly where I am weak, and I watched every recording on my phone from the hostel.',
        'Md. Arif Hossain' => 'The model tests in the government recruitment batch were just like the real exam. The viva practice sessions gave me real confidence, and I have now joined as a Senior Staff Nurse.',
        'Nusrat Jahan Mim' => 'Without the thesis guidance course I could not have done my data analysis in SPSS. My mentor gave feedback on every chapter and I passed my proposal defence on the first attempt.',
    ];

    /** Bangla demo question => [English question, options, explanation] */
    public const QUESTIONS = [
        'প্রাপ্তবয়স্ক মানুষের স্বাভাবিক নাড়ির গতি প্রতি মিনিটে কত?' => ['What is the normal pulse rate of an adult per minute?', ['40 to 60', '60 to 100', '100 to 120', '120 to 140'], 'A normal adult pulse is 60 to 100 beats per minute.'],
        'রক্তের কোন উপাদান রক্ত জমাট বাঁধতে সাহায্য করে?' => ['Which component of blood helps it to clot?', ['Red blood cells', 'White blood cells', 'Platelets', 'Plasma'], 'Platelets (thrombocytes) help blood to clot.'],
        'মানবদেহে মোট হাড়ের সংখ্যা কত?' => ['How many bones are there in the adult human body?', ['206', '212', '196', '300'], 'An adult human body has 206 bones.'],
        'স্বাভাবিক প্রসবের প্রথম ধাপ শেষ হয় কখন?' => ['When does the first stage of normal labour end?', ['When the cervix is fully dilated', 'When the baby is born', 'When the placenta is delivered', 'When labour pain starts'], 'The first stage ends when the cervix is fully dilated to 10 cm.'],
        'অসুখের নতুন রোগীর হারকে বলা হয়:' => ['The rate of new cases of a disease is called:', ['Prevalence', 'Incidence', 'Mortality', 'Morbidity'], 'Incidence is the rate of new cases in a given period.'],
        'রাতকানা রোগ কোন ভিটামিনের অভাবে হয়?' => ['Night blindness is caused by a deficiency of which vitamin?', ['Vitamin A', 'Vitamin B', 'Vitamin C', 'Vitamin D'], 'Vitamin A deficiency causes night blindness.'],
        'বাংলাদেশ নার্সিং ও মিডওয়াইফারি কাউন্সিলের সংক্ষিপ্ত রূপ কী?' => ['What is the short form of the Bangladesh Nursing and Midwifery Council?', ['BMDC', 'BNMC', 'DGNM', 'BMRC'], 'Bangladesh Nursing and Midwifery Council: BNMC.'],
        'বাংলাদেশের স্বাস্থ্য বিষয়ক সর্বোচ্চ প্রশাসনিক মন্ত্রণালয় কোনটি?' => ['Which ministry is the highest health authority in Bangladesh?', ['Ministry of Education', 'Ministry of Health and Family Welfare', 'Ministry of Social Welfare', 'Ministry of Local Government'], null],
        'নার্সিং প্রসেসের ধাপগুলো লিখুন এবং একটি উদাহরণ দিয়ে Nursing Diagnosis ব্যাখ্যা করুন।' => ['Write the steps of the nursing process and explain a nursing diagnosis with an example.', null, null],
    ];

    public function up(): void
    {
        self::apply();
    }

    public static function apply(): void
    {
        $bn = fn ($v) => is_string($v) && preg_match('/[\x{0980}-\x{09FF}]/u', $v);

        foreach (self::SETTINGS as $key => $value) {
            $s = Setting::firstOrNew(['key' => $key]);
            if (! $s->value || $bn($s->value)) {
                $s->value = $value;
                $s->save();
            }
        }

        foreach (Slider::orderBy('sort_order')->get()->values() as $i => $slide) {
            if (isset(self::SLIDES[$i]) && $bn($slide->title)) {
                [$t, $sub, $btn] = self::SLIDES[$i];
                $slide->update(['title' => $t, 'subtitle' => $sub, 'button_text' => $btn]);
            }
        }

        foreach (self::REVIEWS as $name => $quote) {
            Testimonial::where('name', $name)->get()->each(fn ($t) => $bn($t->quote) ? $t->update(['quote' => $quote]) : null);
        }

        foreach (self::QUESTIONS as $bangla => [$q, $opts, $exp]) {
            foreach (Question::where('question', $bangla)->get() as $row) {
                $row->question = $q;
                if ($opts) {
                    $row->options = $opts;
                }
                $row->explanation = $exp;
                $row->save();
            }
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        // Translation only; nothing to roll back.
    }
};
