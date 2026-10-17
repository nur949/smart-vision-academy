<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Free MCQ practice: a track per question, Bangla subject names and a
 * starter bank of Bangla MCQs with explanations. Safe to run again: questions
 * are matched by their text and never duplicated.
 */
return new class extends Migration
{
    /** English subject name => [Bangla name, track]. */
    public const SUBJECTS = [
        'Bangla' => ['বাংলা', 'admission'],
        'English' => ['ইংরেজি', 'admission'],
        'Mathematics' => ['গণিত', 'admission'],
        'General Knowledge' => ['সাধারণ জ্ঞান', 'admission'],
        'Biology' => ['জীববিজ্ঞান', 'admission'],
        'Chemistry' => ['রসায়ন', 'admission'],
        'Physics' => ['পদার্থবিজ্ঞান', 'admission'],
        'Bangladesh Affairs' => ['বাংলাদেশ বিষয়াবলি', 'govt_job'],
        'Anatomy and Physiology' => ['অ্যানাটমি ও ফিজিওলজি', 'nursing_exam'],
        'Fundamentals of Nursing' => ['নার্সিংয়ের মৌলিক বিষয়', 'nursing_exam'],
        'Microbiology' => ['মাইক্রোবায়োলজি', 'nursing_exam'],
        'Pharmacology' => ['ফার্মাকোলজি', 'nursing_exam'],
        'Midwifery' => ['মিডওয়াইফারি', 'midwifery'],
        'Community Health Nursing' => ['কমিউনিটি হেলথ নার্সিং', 'nursing_exam'],
        'Paediatric Nursing' => ['শিশু স্বাস্থ্য নার্সিং', 'nursing_exam'],
        'Medical-Surgical Nursing' => ['মেডিকেল-সার্জিক্যাল নার্সিং', 'nursing_exam'],
        'Nutrition' => ['পুষ্টি', 'nursing_exam'],
        'Psychiatric Nursing' => ['মানসিক স্বাস্থ্য নার্সিং', 'nursing_exam'],
        'Nursing Management and Leadership' => ['নার্সিং ব্যবস্থাপনা ও নেতৃত্ব', 'nursing_exam'],
        'Research and Statistics' => ['গবেষণা ও পরিসংখ্যান', 'nursing_exam'],
    ];

    public function up(): void
    {
        Schema::table('questions', function (Blueprint $t) {
            if (! Schema::hasColumn('questions', 'track')) {
                $t->string('track', 30)->nullable()->index();
            }
        });
        Schema::table('subjects', function (Blueprint $t) {
            if (! Schema::hasColumn('subjects', 'name_bn')) {
                $t->string('name_bn')->nullable();
            }
        });
        self::seed();
    }

    public static function seed(): void
    {
        $now = now();
        $ids = [];
        foreach (self::SUBJECTS as $en => [$bn]) {
            $id = DB::table('subjects')->where('name', $en)->value('id');
            if (! $id) {
                $id = DB::table('subjects')->insertGetId(['name' => $en, 'name_bn' => $bn, 'is_active' => true, 'sort_order' => 0, 'created_at' => $now, 'updated_at' => $now]);
            } else {
                DB::table('subjects')->where('id', $id)->whereNull('name_bn')->update(['name_bn' => $bn]);
            }
            $ids[$en] = $id;
        }

        $rows = include database_path('data/mcq_bn.php');
        foreach ($rows as [$subject, $topic, $question, $options, $correct, $explanation]) {
            if (DB::table('questions')->where('question', $question)->exists()) {
                continue;
            }
            // Rotate the options so the right answer is not always first.
            $shift = crc32($question) % count($options);
            $rotated = array_merge(array_slice($options, $shift), array_slice($options, 0, $shift));
            $right = array_search($options[$correct], $rotated, true);
            DB::table('questions')->insert([
                'subject_id' => $ids[$subject] ?? null, 'topic' => $topic, 'type' => 'mcq', 'question' => $question,
                'options' => json_encode(array_values($rotated), JSON_UNESCAPED_UNICODE), 'correct_option' => $right,
                'marks' => 1, 'explanation' => $explanation, 'difficulty' => 'medium', 'is_active' => true,
                'track' => self::SUBJECTS[$subject][1] ?? 'nursing_exam', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // Older questions: track from their subject.
        foreach (self::SUBJECTS as $en => [, $track]) {
            if (isset($ids[$en])) {
                DB::table('questions')->whereNull('track')->where('subject_id', $ids[$en])->update(['track' => $track]);
            }
        }
        DB::table('questions')->whereNull('track')->update(['track' => 'nursing_exam']);
    }

    public function down(): void
    {
    }
};
