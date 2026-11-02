<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\ExamPack;
use Illuminate\Database\Seeder;

/** Starter test packs for the paid tier. Safe to run again. */
class ExamproSeeder extends Seeder
{
    public function run(): void
    {
        $packs = [
            [
                'slug' => 'bnmc-licensing-premium-model-test-series',
                'title' => 'BNMC Licensing Premium Model Test Series (50 tests)',
                'title_bn' => 'বিএনএমসি লাইসেন্সিং প্রিমিয়াম মডেল টেস্ট সিরিজ (৫০টি টেস্ট)',
                'description' => 'Fifty full model tests in the BNMC licensing format: 100 MCQ, 0.25 negative marking and the real time limit. New tests open every week until the exam, each with a merit list and a detailed report on weak topics.',
                'price' => 600, 'validity_days' => 180, 'sort_order' => 1,
                'exams' => ['qb-bnmc-premium-model-test-01'],
            ],
            [
                'slug' => 'anatomy-deep-test-pack',
                'title' => 'Anatomy Deep Test Pack (20 tests)',
                'title_bn' => 'অ্যানাটমি ডিপ টেস্ট প্যাক (২০টি টেস্ট)',
                'description' => 'Twenty chapter tests on anatomy and physiology, from cells and tissues to the nervous and reproductive systems. Built for students who lose marks in the basic science section.',
                'price' => 250, 'validity_days' => 120, 'sort_order' => 2,
                'exams' => [],
            ],
            [
                'slug' => 'pharmacology-deep-test-pack',
                'title' => 'Pharmacology Deep Test Pack (15 tests)',
                'title_bn' => 'ফার্মাকোলজি ডিপ টেস্ট প্যাক (১৫টি টেস্ট)',
                'description' => 'Fifteen tests on drug groups, doses, routes, side effects and nursing responsibilities in drug administration. Dose calculation questions in every test.',
                'price' => 200, 'validity_days' => 120, 'sort_order' => 3,
                'exams' => [],
            ],
        ];

        foreach ($packs as $row) {
            $slugs = $row['exams'];
            unset($row['exams']);
            $pack = ExamPack::updateOrCreate(['slug' => $row['slug']], $row + ['is_active' => true]);
            $ids = Exam::whereIn('slug', $slugs)->pluck('id')->all();
            if ($ids) {
                $pack->exams()->syncWithoutDetaching($ids);
                Exam::whereIn('id', $ids)->update(['tier' => 'paid']);
            }
        }

        // The existing scheduled weekly exam becomes the first weekly free test.
        Exam::where('slug', 'qb-weekly-scheduled-exam-01')->where('kind', 'standard')->update(['kind' => 'weekly']);
    }
}
