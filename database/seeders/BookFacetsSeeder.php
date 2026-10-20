<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Book;
use App\Models\Programme;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Links the demo books to a programme, year and subject so the shop's
 * "Find your book" filters have data. Only empty fields are filled, so
 * anything the Academy sets in the admin is never overwritten.
 */
class BookFacetsSeeder extends Seeder
{
    /** book slug => [programme slug, year name, subject name] */
    private const FACETS = [
        'nursing-reference-handbook' => ['diploma-nsm', null, 'Fundamentals of Nursing'],
        'ngo-and-private-nursing-recruitment-exam-guide' => [null, null, 'General Knowledge'],
        'nursing-career-and-cv-guide' => [null, null, 'English'],
        'bnmc-licensing-question-bank' => ['diploma-nsm', 'Internship', 'Medical-Surgical Nursing'],
        'bnmc-licensing-model-test-book-20-sets' => ['diploma-nsm', 'Internship', 'Medical-Surgical Nursing'],
        'nursing-admission-complete-guide' => ['diploma-nsm', null, 'General Knowledge'],
        'post-basic-admission-guide' => ['post-basic', null, 'Nursing Management'],
        'senior-staff-nurse-recruitment-guide' => [null, null, 'General Knowledge'],
        'fundamentals-of-nursing-lecture-notes-diploma-1st-year' => ['diploma-nsm', '1st Year', 'Fundamentals of Nursing'],
        'research-methodology-for-nursing-students' => ['bsc-basic', '4th Year', 'Nursing Research'],
        'anatomy-and-physiology-made-easy' => ['diploma-nsm', '1st Year', 'Anatomy and Physiology'],
        'pharmacology-quick-review-for-nurses' => ['diploma-nsm', '2nd Year', 'Pharmacology'],
        'midwifery-practice-and-care-guide' => ['diploma-midwifery', '2nd Year', 'Intranatal Care'],
        'biostatistics-and-epidemiology-handbook' => ['mph-msn', 'Semester 1', 'Biostatistics'],
        'diploma-nursing-midwifery-admission-guide' => ['diploma-nsm', null, 'English'],
        'bsc-in-nursing-admission-question-bank' => ['bsc-basic', null, 'General Knowledge'],
        'msn-mph-admission-preparation' => ['mph-msn', 'Admission', 'Research Methodology'],
        'government-nurse-recruitment-model-tests' => [null, null, 'General Knowledge'],
        'autonomous-organization-recruitment-question-bank' => [null, null, 'Bangladesh Affairs'],
        'diploma-in-nursing-science-midwifery-textbook' => ['diploma-nsm', '2nd Year', 'Medical-Surgical Nursing'],
        'bsc-nursing-clinical-record-book' => ['bsc-basic', '2nd Year', 'Medical-Surgical Nursing'],
        'post-basic-bsc-nursing-lecture-sheet' => ['post-basic', '1st Year', 'Advanced Nursing Practice'],
        'bnmc-nursing-licensing-question-bank' => ['diploma-nsm', 'Internship', 'Community Health Nursing'],
        'nclex-rn-preparation-reference' => ['other-n-and-m', 'Certificate', null],
        'spoken-english-for-nurses' => [null, null, 'English'],
        'ielts-for-nurses-and-midwives' => [null, null, 'English'],
    ];

    public function run(): void
    {
        $programmes = Programme::pluck('id', 'slug');
        $books = Book::whereIn('slug', array_keys(self::FACETS))->get()->keyBy('slug');

        foreach (self::FACETS as $slug => [$programmeSlug, $yearName, $subjectName]) {
            $book = $books[$slug] ?? null;
            if (! $book) {
                continue;
            }
            $programmeId = $programmeSlug ? ($programmes[$programmeSlug] ?? null) : null;
            $yearId = $programmeId && $yearName
                ? AcademicYear::where('programme_id', $programmeId)->where('name', $yearName)->value('id')
                : null;
            // Prefer the programme's own subject; fall back to the shared (programme-less) one.
            $subjectId = $subjectName
                ? Subject::where('name', $subjectName)->where(fn ($q) => $q->where('programme_id', $programmeId)->orWhereNull('programme_id'))
                    ->orderByRaw('programme_id IS NULL')->value('id')
                : null;

            $book->forceFill(array_filter([
                'programme_id' => $book->programme_id ?? $programmeId,
                'academic_year_id' => $book->academic_year_id ?? $yearId,
                'subject_id' => $book->subject_id ?? $subjectId,
            ], fn ($v) => $v !== null))->save();
        }
    }
}
