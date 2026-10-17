<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Book;
use App\Models\Category;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Programme;
use App\Models\StockMovement;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample catalogue covering every coaching category, programme and the main
 * subjects from the Phase 1 scope. Safe to run more than once: existing
 * subjects, courses (by code) and books (by slug) are left untouched.
 */
class CatalogExpansionSeeder extends Seeder
{
    public const SUBJECTS = [
        'BSc Basic' => ['Anatomy', 'Physiology', 'Biochemistry', 'Microbiology', 'Behavioural Science', 'Fundamentals of Nursing', 'Medical-Surgical Nursing', 'Paediatric Nursing', 'Community Health Nursing', 'Psychiatric Nursing', 'Midwifery', 'Nursing Research', 'Nursing Management'],
        'Post Basic' => ['Advanced Nursing Practice', 'Nursing Education', 'Nursing Research and Biostatistics', 'Community Health Nursing', 'Nursing Management', 'Epidemiology'],
        'Diploma Midwifery' => ['Foundations of Midwifery', 'Antenatal Care', 'Intranatal Care', 'Postnatal and Newborn Care', 'Reproductive Health', 'Family Planning'],
        'MPH / MSN' => ['Epidemiology', 'Biostatistics', 'Research Methodology', 'Health Economics', 'Health Policy and Management', 'Environmental Health'],
        '' => ['Biology', 'Chemistry', 'Physics', 'Mathematics', 'ICT'],
    ];

    public function run(): void
    {
        $programmes = Programme::pluck('id', 'short_name');
        foreach (self::SUBJECTS as $prog => $names) {
            $pid = $prog === '' ? null : ($programmes[$prog] ?? null);
            foreach ($names as $i => $name) {
                Subject::firstOrCreate(['name' => $name, 'programme_id' => $pid], ['sort_order' => 20 + $i]);
            }
        }

        $cat = fn (string $name) => Category::where('type', 'course')->where('slug', Str::slug($name))->value('id');
        $subject = fn (string $name) => Subject::where('name', $name)->value('id');
        $instructor = User::where('role', 'instructor')->orderBy('id')->first();

        $defs = [
            // title, code, category, programme, subject, fee, discount, duration, classes, exams, mode, excerpt
            ['NCLEX-RN Preparation', 'LIC-NCLEX-1', 'NCLEX Preparation', null, null, 12000, 9500, '4 months', 40, 12, 'online', 'Client needs categories, priority and delegation questions, and computer-adaptive practice tests for nurses planning to work abroad.'],
            ['OET for Nurses', 'LIC-OET-1', 'IELTS / OET', null, 'English', 9000, 7500, '3 months', 30, 8, 'online', 'Listening, reading, writing referral letters and speaking role plays based on real nursing scenarios.'],
            ['Recruitment Question Bank Daily Practice', 'REC-QB-01', 'Question Bank Practice', null, null, 1500, 990, '3 months', 30, 60, 'online', 'A new 25 question test every day from previous government and NGO recruitment papers, with video solutions.'],
            ['BSc Nursing 2nd Year Academic Coaching', 'ACA-BSC-2', 'BSc Academic', 'BSc Basic', null, 5000, null, 'Full year', 70, 12, 'online', 'Subject-wise coaching for BSc in Nursing (Basic) 2nd year: Medical-Surgical Nursing, Pharmacology, Microbiology and Behavioural Science.'],
            ['Post Basic BSc 1st Year Academic Support', 'ACA-PB-1', 'Post Basic Academic', 'Post Basic', null, 4500, 3800, 'Full year', 48, 8, 'online', 'Weekend classes for working nurses: Advanced Nursing Practice, Nursing Education and Research with Biostatistics.'],
            ['MPH / MSN Thesis and Research Guidance', 'ACA-MPH-G', 'MPH / MSN Guidance', 'MPH / MSN', 'Research Methodology', 8000, null, '2 months', 16, 0, 'hybrid', 'One-to-one guidance for proposal writing, questionnaire design, data analysis in SPSS and thesis write-up.'],
            ['Diploma in Midwifery Academic Coaching', 'ACA-MID-1', 'Diploma Academic', 'Diploma Midwifery', null, 4000, null, 'Full year', 60, 10, 'hybrid', 'Year-wise coaching for Diploma in Midwifery: antenatal, intranatal and postnatal care, newborn care and reproductive health.'],
            ['Anatomy and Physiology Made Easy', 'SUB-ANP-1', 'Diploma Academic', null, 'Anatomy and Physiology', 1800, 1200, '6 weeks', 24, 6, 'online', 'Recorded lessons with labelled diagrams covering every body system, for Diploma and BSc 1st year students.'],
            ['Pharmacology for Nurses', 'SUB-PHARM-1', 'BSc Academic', null, 'Pharmacology', 2000, 1500, '2 months', 20, 5, 'online', 'Drug classes, dose calculation, side effects and nursing responsibilities, with exam-style MCQs after every class.'],
            ['Medical-Surgical Nursing Revision', 'LIC-MSN-1', 'BNMC Licensing', null, 'Medical-Surgical Nursing', 2500, 1900, '6 weeks', 24, 6, 'online', 'System-by-system revision of Medical-Surgical Nursing, the highest scoring subject in the BNMC licensing exam.'],
            ['English for Nursing Exams', 'ADM-ENG-1', 'Nursing Admission', null, 'English', 1500, 1000, '2 months', 20, 10, 'online', 'Grammar, vocabulary and comprehension exactly as they appear in admission, licensing and recruitment papers.'],
            ['BNMC Licensing Free Orientation Class', 'LIC-FREE-1', 'BNMC Licensing', null, null, 0, null, '90 minutes', 1, 1, 'online', 'A free live class on the licensing exam pattern, mark distribution and a 30 day study plan. Includes one free model test.'],
        ];

        foreach ($defs as $i => [$title, $code, $category, $prog, $subj, $fee, $disc, $dur, $classes, $exams, $mode, $excerpt]) {
            if (Course::where('code', $code)->exists()) {
                continue;
            }
            $course = Course::create([
                'title' => $title, 'code' => $code, 'slug' => Str::slug($title), 'category_id' => $cat($category),
                'programme_id' => $prog ? ($programmes[$prog] ?? null) : null, 'subject_id' => $subj ? $subject($subj) : null,
                'instructor_id' => $instructor?->id, 'excerpt' => $excerpt,
                'description' => '<p>'.$excerpt.'</p><p>Every class is recorded and stays in your dashboard until your access ends. Lecture sheets are shared as PDFs and each module ends with a short test.</p>',
                'syllabus' => '<ol><li>Orientation and exam pattern</li><li>Core topics, one by one</li><li>Previous year question analysis</li><li>Model tests and revision</li></ol>',
                'eligibility' => 'Open to all students preparing for this exam or subject.',
                'duration' => $dur, 'mode' => $mode, 'deadline' => now()->addDays(20 + $i * 2)->toDateString(),
                'fee' => $fee, 'discount_fee' => $disc, 'access_days' => $fee > 0 ? 180 : 30,
                'benefits' => array_values(array_filter([$classes ? "{$classes} classes with recordings" : null, $exams ? "{$exams} tests with merit list" : null, 'PDF lecture sheets', 'Doubt-solving support'])),
                'class_count' => $classes, 'exam_count' => $exams ?: null, 'is_featured' => in_array($code, ['LIC-NCLEX-1', 'LIC-FREE-1', 'SUB-ANP-1'], true),
                'sort_order' => 20 + $i, 'thumbnail' => 'uploads/seed/banners/'.strtolower($code).'.jpg',
            ]);
            Batch::create(['course_id' => $course->id, 'name' => 'November 2026 Batch', 'code' => $code.'-N26', 'instructor_id' => $instructor?->id, 'start_date' => now()->addDays(18)->toDateString(), 'end_date' => now()->addMonths(4)->toDateString(), 'schedule' => 'Sun, Tue, Thu 8:30 PM to 10:00 PM', 'seats' => 100]);
            foreach (['Getting started', 'Core topics', 'Practice and revision'] as $m => $mt) {
                $module = Module::create(['course_id' => $course->id, 'title' => 'Module '.($m + 1).': '.$mt, 'sort_order' => $m]);
                Lesson::create(['module_id' => $module->id, 'title' => 'Recorded lecture: '.$mt, 'type' => 'video', 'duration_minutes' => 60, 'is_preview' => $m === 0, 'sort_order' => 0]);
                Lesson::create(['module_id' => $module->id, 'title' => 'Lecture sheet: '.$mt, 'type' => 'note', 'body' => '<p>Key points and five practice questions for this module.</p>', 'sort_order' => 1]);
            }
        }

        // Promo thumbnails for the original sample courses too.
        foreach (['BNMC-LIC-01', 'ADM-NUR-27', 'ADM-PB-01', 'REC-GOV-01', 'REC-NGO-01', 'ACA-DIP-1', 'ACA-OSCE-1', 'ADM-MPH-01', 'LIC-IELTS-1'] as $code) {
            Course::where('code', $code)->where(fn ($q) => $q->whereNull('thumbnail')->orWhere('thumbnail', 'like', 'uploads/seed/%'))
                ->update(['thumbnail' => 'uploads/seed/banners/'.strtolower($code).'.jpg']);
        }

        $bookCat = fn (string $name) => Category::where('type', 'book')->where('slug', 'books-'.Str::slug($name))->value('id');
        $books = [
            ['Anatomy and Physiology Made Easy', 'Diagrams, short notes and 600 MCQs on every body system for Diploma and BSc 1st year.', 'Diploma Nursing', 'textbook', 420, 360, 80, 'SUB-ANP-1', 'anatomy-physiology-notes'],
            ['Pharmacology Quick Review for Nurses', 'Drug classes, doses, side effects and nursing care in a pocket-friendly format with MCQs.', 'BSc Nursing', 'guide', 320, 280, 110, 'SUB-PHARM-1', 'pharmacology-review'],
            ['Midwifery Practice and Care Guide', 'Antenatal, intranatal and postnatal care, newborn care and reproductive health for Diploma in Midwifery.', 'Diploma Nursing', 'textbook', 450, null, 55, 'ACA-MID-1', 'midwifery-practice'],
            ['Biostatistics and Epidemiology Handbook', 'Worked examples with SPSS outputs for MPH, MSN and Post Basic research courses.', 'MPH / MSN', 'textbook', 520, 460, 40, 'ACA-MPH-G', 'biostatistics-handbook'],
        ];
        $n = Book::count();
        foreach ($books as $i => [$title, $excerpt, $category, $type, $price, $disc, $stock, $course, $cover]) {
            if (Book::where('slug', Str::slug($title))->exists()) {
                continue;
            }
            $book = Book::create([
                'title' => $title, 'slug' => Str::slug($title), 'category_id' => $bookCat($category), 'book_type' => $type,
                'author' => 'Smart Vision Academy Editorial Board', 'edition' => '2026 Edition', 'publish_year' => 2026,
                'isbn' => '978-984-'.(90200 + $i).'-'.$i, 'sku' => 'SVP-'.str_pad((string) ($n + $i + 1), 3, '0', STR_PAD_LEFT),
                'pages' => 220 + $i * 30, 'language' => 'Bangla and English', 'excerpt' => $excerpt,
                'description' => '<p>'.$excerpt.'</p><p>QR codes inside the book open video explanations and free tests on the Smart Vision website.</p>',
                'highlights' => ['Written by experienced teachers', 'Bangla and English explanations', 'Practice questions after every chapter', 'QR-linked supplements'],
                'price' => $price, 'discount_price' => $disc, 'stock' => $stock, 'course_id' => Course::where('code', $course)->value('id'),
                'cover' => 'uploads/seed/covers/'.$cover.'.jpg', 'sort_order' => 20 + $i,
            ]);
            StockMovement::create(['book_id' => $book->id, 'change' => $stock, 'balance' => $stock, 'reason' => 'purchase', 'note' => 'Opening stock']);
        }
    }
}
