<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The exact coaching courses named in the Oct 2026 Coaching/LMS feedback,
 * one group per category. Demo content for staging; the Academy replaces it
 * with the real curriculum. Idempotent: courses are matched by slug.
 */
class CoachingCatalogSeeder extends Seeder
{
    /** category slug => [ [title, code, fee, discount, mode, classes, exams], ... ] */
    private const CATALOG = [
        'admission-care' => [
            ['Diploma in Nursing Science & Midwifery Admission', 'AC-DIP-NSM', 5500, 3900, 'online', 42, 16],
            ['Diploma in Midwifery Admission', 'AC-DIP-MW', 5000, 3500, 'online', 38, 14],
            ['B.Sc in Nursing Admission', 'AC-BSC', 6500, 4900, 'hybrid', 48, 20],
            ['Post Basic B.Sc Admission', 'AC-PB', 6000, null, 'online', 36, 12],
            ['MSN Admission', 'AC-MSN', 7000, null, 'offline', 24, 8],
            ['MPH Admission', 'AC-MPH', 7000, null, 'offline', 24, 8],
        ],
        'job-care' => [
            ['Government Nurse Recruitment', 'JC-GOVN', 4500, 3500, 'online', 32, 14],
            ['Government Midwife Recruitment', 'JC-GOVM', 4500, 3500, 'online', 30, 12],
            ['NGO Recruitment', 'JC-NGO', 3000, 2400, 'online', 18, 8],
            ['Private Hospital Recruitment', 'JC-PVT', 3000, 2400, 'hybrid', 18, 8],
        ],
        'academic-care' => [
            ['Diploma in Nursing Science & Midwifery', 'ACA-DIP-NSM', 4000, null, 'online', 60, 10],
            ['Diploma in Midwifery', 'ACA-DIP-MW', 4000, null, 'online', 54, 10],
            ['B.Sc in Nursing', 'ACA-BSC', 5000, null, 'hybrid', 64, 12],
            ['Post Basic B.Sc in Nursing', 'ACA-PB', 4500, null, 'online', 40, 8],
            ['MSN', 'ACA-MSN', 6000, null, 'offline', 28, 6],
            ['MPH', 'ACA-MPH', 6000, null, 'offline', 28, 6],
        ],
        'licensing-care' => [
            ['BNMC Nursing', 'LC-BNMC-N', 6500, 4900, 'online', 48, 20],
            ['BNMC Midwifery', 'LC-BNMC-M', 6000, 4500, 'online', 44, 18],
            ['NCLEX', 'LC-NCLEX', 12000, 9900, 'online', 60, 24],
            ['Prometric', 'LC-PROM', 10000, 8500, 'online', 52, 20],
        ],
        'english-nurses-midwives' => [
            ['Smart Spoken English', 'EN-SPOKEN', 0, null, 'online', 36, 6],
            ['Basic to Advanced Writing Course', 'EN-WRITE', 3500, 2800, 'online', 40, 8],
            ['IELTS', 'EN-IELTS', 8000, 6500, 'hybrid', 36, 8],
            ['OET', 'EN-OET', 8500, 7000, 'online', 36, 8],
        ],
    ];

    public function run(): void
    {
        $instructor = User::where('role', 'instructor')->first() ?? User::where('role', 'super_admin')->first();
        if (! $instructor) {
            return;
        }

        // Subject pairs per category, so course content shows Course > Subject > Module > Lecture.
        $subjectNames = [
            'admission-care' => ['Anatomy and Physiology', 'General Knowledge'],
            'job-care' => ['General Knowledge', 'English'],
            'academic-care' => ['Fundamentals of Nursing', 'Medical-Surgical Nursing'],
            'licensing-care' => ['Medical-Surgical Nursing', 'Pharmacology'],
            'english-nurses-midwives' => ['English', 'Bangla'],
        ];
        $subjects = Subject::pluck('id', 'name');

        $sort = 100;
        foreach (self::CATALOG as $catSlug => $courses) {
            $category = Category::where('type', 'course')->where('slug', $catSlug)->first();
            if (! $category) {
                continue;
            }
            $pair = collect($subjectNames[$catSlug] ?? [])->map(fn ($n) => $subjects[$n] ?? null)->filter()->values();
            foreach ($courses as [$title, $code, $fee, $discount, $mode, $classes, $exams]) {
                $course = Course::firstOrCreate(['slug' => Str::slug($title)], [
                    'title' => $title,
                    'code' => $code,
                    'category_id' => $category->id,
                    'instructor_id' => $instructor->id,
                    'excerpt' => $title.' preparation with live classes, recorded lectures, lecture sheets and model tests.',
                    'description' => '<p>'.$title.' preparation at Smart Vision Academy.</p><p>Every live class is recorded and stays in your dashboard until your access ends. Lecture sheets are shared as PDFs and each chapter ends with a timed test so you can track your position against the whole batch.</p>',
                    'syllabus' => '<ol><li>Orientation and exam pattern</li><li>Core subject review</li><li>Previous year question analysis</li><li>Full-length model tests</li><li>Final revision</li></ol>',
                    'eligibility' => 'Open to all students preparing for '.$title.'.',
                    'duration' => '3 months',
                    'mode' => $mode,
                    'seats' => 120,
                    'deadline' => now()->addDays($sort % 60 + 10)->toDateString(),
                    'fee' => $fee,
                    'discount_fee' => $discount,
                    'access_days' => 180,
                    'benefits' => [$classes.' live classes with recordings', $exams.' exams with merit list', 'PDF lecture sheets', 'Batch notices and discussion', 'Doubt-solving sessions'],
                    'class_count' => $classes,
                    'exam_count' => $exams,
                    'is_featured' => false,
                    'is_active' => true,
                    'sort_order' => $sort++,
                ]);

                if ($course->wasRecentlyCreated && $course->modules()->doesntExist()) {
                    Batch::create(['course_id' => $course->id, 'name' => 'November 2026 Evening Batch', 'code' => $code.'-N26', 'instructor_id' => $instructor->id, 'start_date' => now()->addDays(20)->toDateString(), 'end_date' => now()->addMonths(5)->toDateString(), 'schedule' => 'Sat, Mon, Wed 8:00 PM to 9:30 PM', 'seats' => 80]);
                    $this->sampleContent($course, $pair);
                }
            }
        }
    }

    private function sampleContent(Course $course, $subjectIds): void
    {
        foreach (['Orientation and exam strategy', 'Core concepts'] as $m => $mt) {
            $module = Module::create(['course_id' => $course->id, 'title' => 'Chapter '.($m + 1).': '.$mt, 'subject_id' => $subjectIds[$m] ?? $subjectIds->first() ?? null, 'sort_order' => $m]);
            $lessons = [
                ['Live class: '.$mt, 'live', now()->addDays(2 + $m * 2)->setTime(20, 0)],
                ['Recorded lecture: '.$mt, 'video', null],
                ['Lecture sheet: '.$mt, 'note', null],
            ];
            foreach ($lessons as $l => [$lt, $type, $liveAt]) {
                Lesson::create([
                    'module_id' => $module->id, 'title' => $lt, 'type' => $type, 'live_at' => $liveAt,
                    'live_url' => $type === 'live' ? 'https://meet.google.com/' : null,
                    'duration_minutes' => $type === 'note' ? null : 90,
                    'body' => $type === 'note' ? '<p>Key points for this module. Read before the live class.</p><ul><li>Definitions and core principles</li><li>Common exam traps</li><li>Practice questions with answers</li></ul>' : null,
                    'is_preview' => $m === 0 && $l === 1, 'sort_order' => $l,
                ]);
            }
        }
    }
}
