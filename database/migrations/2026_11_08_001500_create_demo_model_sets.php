<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Question bank categories and programmes that had no papers get one Smart Vision model set
 * each, built from questions already in the bank (no new questions). They are labelled as
 * model sets with no examining body and no exam date, so none can pass for a past paper.
 */
return new class extends Migration
{
    private const PREFIX = 'model-set-';

    private const KIND = ['admission' => ['ভর্তি', 'Admission'], 'jobs' => ['নিয়োগ', 'Recruitment']];

    private const CACHES = ['qb.hub.overview.v2', 'jobprep:papers', 'jobprep:hub', 'home_quick_counts'];

    /**
     * Category slug => programme slug, academic year (name within that programme) and question
     * ids in paper order. Programme and year are set only where they clearly fit: post basic
     * nursing, and MSN / MPH, whose programme has an "Admission" year.
     */
    private function sets(): array
    {
        return [
            // Admission: Bangla, English, maths, GK and science as in nursing admission tests.
            'adm-diploma-midwifery' => [null, null, [1, 4, 7, 9, 10, 11, 17, 19, 25, 26, 28, 31, 38, 41, 42, 46, 48, 53, 56]],
            'adm-bsc-nursing' => [null, null, [2, 5, 8, 12, 13, 14, 16, 18, 20, 22, 30, 39, 43, 45, 47, 49, 51, 55, 57]],
            'adm-post-basic' => ['post-basic', null, [9, 15, 160, 161, 32, 71, 73, 75, 80, 62, 69, 89, 92, 97, 101, 105, 111, 122, 124]],
            'adm-msn' => ['mph-msn', 'Admission', [12, 14, 16, 160, 161, 159, 151, 150, 158, 135, 152, 142, 143, 146, 148, 153]],
            'adm-mph' => ['mph-msn', 'Admission', [10, 14, 160, 161, 17, 159, 151, 111, 150, 105, 106, 107, 108, 109, 110, 128, 131]],

            // Academic programmes.
            'academic-diploma-nsm' => ['diploma-nsm', null, [132, 133, 135, 136, 137, 138, 139, 140, 141, 142, 143, 144, 145, 146, 147, 148, 149, 152, 153, 155]],
            'academic-pb-nursing' => ['post-basic', null, [140, 141, 135, 152, 180, 181, 182, 143, 144, 187, 188, 146, 189, 150, 151, 158, 159]],
            'academic-pb-midwifery' => [null, null, [183, 184, 185, 186, 145, 146, 147, 149, 148, 189, 150, 151, 152, 153, 157, 158, 159]],
            'academic-msn' => ['mph-msn', null, [160, 161, 135, 152, 181, 182, 143, 153, 146, 189, 190, 150, 157, 158, 151, 159]],
            'academic-mph' => ['mph-msn', null, [159, 151, 150, 111, 105, 107, 108, 109, 110, 148, 128, 131, 156, 157, 17]],

            // Job recruitment: language, maths and GK first, then nursing subjects.
            'jobs-ministry' => [null, null, [3, 6, 11, 13, 21, 24, 33, 34, 35, 36, 74, 76, 79, 82, 93, 94, 95, 98, 102]],
            'jobs-autonomous' => [null, null, [4, 8, 9, 16, 18, 20, 25, 164, 197, 199, 63, 66, 67, 81, 84, 85, 112, 114, 126, 130]],
            'jobs-ngo' => [null, null, [10, 12, 14, 160, 161, 163, 164, 132, 135, 152, 142, 143, 144, 153, 155, 146, 147, 150, 151]],

            // Licensing.
            'lic-bnmc-bsc-nursing' => [null, null, [59, 62, 68, 70, 71, 72, 75, 77, 78, 83, 87, 88, 89, 90, 91, 113, 118, 120, 123, 125]],
            'lic-nclex-pn' => [null, null, [132, 133, 135, 152, 136, 137, 140, 141, 142, 143, 144, 149, 153, 154, 155, 156, 157]],
            'lic-prometric-dha' => [null, null, [177, 178, 179, 134, 138, 139, 180, 181, 182, 187, 188, 183, 185, 186, 151, 158]],
            'lic-prometric-doh' => [null, null, [132, 133, 135, 136, 137, 140, 141, 142, 143, 144, 153, 156, 157, 145, 146, 147, 148, 152]],
            'lic-prometric-scfhs' => [null, null, [177, 178, 134, 180, 181, 182, 154, 155, 184, 185, 149, 189, 190, 150, 159, 158, 161]],
        ];
    }

    public function up(): void
    {
        $categories = DB::table('qb_categories')->where('is_active', true)->get(['id', 'group', 'slug', 'name', 'name_bn'])->keyBy('slug');
        $programmes = DB::table('programmes')->pluck('id', 'slug');
        $subjects = DB::table('subjects')->pluck('name', 'id');
        $order = (int) DB::table('papers')->max('sort_order');

        DB::transaction(function () use ($categories, $programmes, $subjects, &$order) {
            foreach ($this->sets() as $slug => [$programmeSlug, $yearName, $questionIds]) {
                $category = $categories->get($slug);
                if (! $category) {
                    continue;
                }
                $questions = DB::table('questions')->whereIn('id', $questionIds)->where('is_active', true)->where('type', 'mcq')
                    ->get(['id', 'subject_id'])->keyBy('id');
                // Questions of one subject sit together, subjects in the order first listed.
                $ordered = collect($questionIds)->filter(fn ($id) => $questions->has($id))
                    ->groupBy(fn ($id) => $subjects[$questions[$id]->subject_id] ?? '')->flatten()->unique()->values()->all();
                if (count($ordered) < 5) {
                    continue;
                }

                $programmeId = $programmeSlug ? ($programmes[$programmeSlug] ?? null) : null;
                $yearId = $programmeId && $yearName
                    ? DB::table('academic_years')->where('programme_id', $programmeId)->where('name', $yearName)->value('id')
                    : null;
                $count = count($ordered);
                $paperSlug = self::PREFIX.$category->slug.'-01';
                // Admission and job sets say so, so "MSN" admission and "MSN" course sets read apart.
                [$kindBn, $kindEn] = self::KIND[$category->group] ?? ['', ''];
                $values = [
                    'title' => trim(($category->name_bn ?: $category->name).' '.$kindBn).' মডেল প্রশ্ন সেট ০১',
                    'title_en' => trim($category->name.' '.$kindEn).' Model Question Set 01',
                    'qb_institution_id' => null,
                    'examining_institution_id' => null,
                    'programme_id' => $programmeId,
                    'academic_year_id' => $yearId,
                    'subject_id' => null,
                    'session' => null,
                    'year' => 2026,
                    'exam_date' => null,
                    'paper_type' => 'mcq',
                    'stage' => null,
                    'original_marks' => $count,
                    'original_minutes' => $count,
                    'exam_negative_mark' => null,
                    'exam_max_attempts' => null,
                    'exam_duration_minutes' => null,
                    'exam_pass_mark' => (int) round($count * 0.4),
                    'access' => 'public',
                    'is_free' => false,
                    'course_id' => null,
                    'answers_released' => true,
                    'origin' => 'model',
                    'source_note' => 'Smart Vision model question set built from the question bank. Not a past exam paper.',
                    'source_file' => null,
                    'allow_download' => false,
                    'description' => 'স্মার্ট ভিশন একাডেমির মডেল প্রশ্ন সেট, প্রশ্নব্যাংকের প্রশ্ন থেকে বাছাই করা। এটি কোনো বছরের আসল পরীক্ষার প্রশ্নপত্র নয়।',
                    'is_featured' => false,
                    'is_active' => true,
                    'updated_at' => now(),
                ];

                $paperId = DB::table('papers')->where('slug', $paperSlug)->value('id');
                if ($paperId) {
                    DB::table('papers')->where('id', $paperId)->update($values);
                } else {
                    $paperId = DB::table('papers')->insertGetId($values + ['slug' => $paperSlug, 'sort_order' => ++$order, 'created_at' => now()]);
                }

                DB::table('paper_qb_category')->insertOrIgnore(['paper_id' => $paperId, 'qb_category_id' => $category->id]);
                DB::table('paper_question')->insertOrIgnore(array_map(fn ($id, $i) => [
                    'paper_id' => $paperId,
                    'question_id' => $id,
                    'number' => $i + 1,
                    'section' => $subjects[$questions[$id]->subject_id] ?? null,
                    'marks' => null,
                ], $ordered, array_keys($ordered)));
            }
        });

        $this->forgetCaches();
    }

    public function down(): void
    {
        $paperIds = DB::table('papers')->where('slug', 'like', self::PREFIX.'%')->pluck('id');
        if ($paperIds->isNotEmpty()) {
            DB::transaction(function () use ($paperIds) {
                // Timed runs of these papers build their own exam; it goes with the paper.
                $examIds = DB::table('papers')->whereIn('id', $paperIds)->whereNotNull('exam_id')->pluck('exam_id');
                DB::table('paper_question')->whereIn('paper_id', $paperIds)->delete();
                DB::table('paper_qb_category')->whereIn('paper_id', $paperIds)->delete();
                DB::table('papers')->whereIn('id', $paperIds)->delete();
                if ($examIds->isNotEmpty()) {
                    DB::table('exams')->whereIn('id', $examIds)->where('category', 'paper')->delete();
                }
            });
        }

        $this->forgetCaches();
    }

    private function forgetCaches(): void
    {
        foreach (self::CACHES as $key) {
            Cache::forget($key);
        }
    }
};
