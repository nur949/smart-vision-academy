<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Representative publications across the five book categories, so the storefront
 * structure, book-type filter and many-to-many categories can be demonstrated.
 * Demo content for staging; the Academy replaces it with approved titles.
 * Idempotent: books are matched by slug.
 */
class BooksCatalogSeeder extends Seeder
{
    /** [title, sub-category slug, book_type, author, editor, edition, year, pages, price, discount, stock, extra category slugs] */
    private const CATALOG = [
        ['Diploma Nursing & Midwifery Admission Guide', 'adm-diploma-nsm', 'guide', 'Smart Vision Editorial Panel', 'Dr. Ayesha Rahman', '5th Edition', 2026, 384, 520, 420, 120, []],
        ['B.Sc in Nursing Admission Question Bank', 'adm-bsc', 'question_bank', 'Smart Vision Editorial Panel', null, '3rd Edition', 2026, 256, 460, 390, 60, ['job-govt-nurse']],
        ['MSN & MPH Admission Preparation', 'adm-msn', 'guide', 'Prof. Kamrul Hasan', null, '2nd Edition', 2026, 300, 650, null, 0, ['adm-mph']],
        ['Government Nurse Recruitment Model Tests', 'job-govt-nurse', 'model_test', 'Smart Vision Editorial Panel', null, '4th Edition', 2026, 220, 380, 320, 45, []],
        ['NGO and Private Nursing Recruitment Exam Guide', 'job-ngo-private', 'guide', 'Smart Vision Editorial Panel', null, '2026 Edition', 2026, 288, 480, 410, 90, ['job-autonomous']],
        ['Autonomous Organization Recruitment Question Bank', 'job-autonomous', 'question_bank', 'Smart Vision Editorial Panel', null, '1st Edition', 2026, 240, 420, null, 8, []],
        ['Diploma in Nursing Science & Midwifery Textbook', 'aca-diploma-nsm', 'textbook', 'Smart Vision Academic Panel', 'Dr. Nusrat Jahan', '6th Edition', 2026, 560, 720, 620, 75, []],
        ['B.Sc Nursing Clinical Record Book', 'aca-bsc', 'practical_record', 'Smart Vision Academic Panel', null, '2nd Edition', 2026, 120, 260, null, 150, []],
        ['Post Basic B.Sc Nursing Lecture Sheet', 'aca-post-basic-bsc', 'lecture_sheet', 'Smart Vision Academic Panel', null, '2026 Edition', 2026, 180, 300, 250, 40, []],
        ['BNMC Nursing Licensing Question Bank', 'lic-bnmc-nursing', 'question_bank', 'Smart Vision Editorial Panel', null, '5th Edition', 2026, 320, 560, 470, 110, ['lic-bnmc-midwifery']],
        ['BNMC Licensing Model Test Book (20 Sets)', 'lic-bnmc-nursing', 'model_test', 'Smart Vision Editorial Panel', null, '3rd Edition', 2026, 260, 480, 400, 0, []],
        ['NCLEX-RN Preparation Reference', 'lic-nclex', 'reference', 'Smart Vision Editorial Panel', null, '2nd Edition', 2026, 640, 1200, 990, 25, ['lic-prometric']],
        ['Nursing Career and CV Guide', 'ce-career-cv', 'guide', 'Smart Vision Editorial Panel', null, '2026 Edition', 2026, 160, 320, 270, 130, []],
        ['Spoken English for Nurses', 'ce-spoken', 'guide', 'Smart Vision Language Panel', null, '1st Edition', 2026, 200, 350, 290, 70, ['ce-writing']],
        ['IELTS for Nurses and Midwives', 'ce-ielts', 'guide', 'Smart Vision Language Panel', null, '2nd Edition', 2026, 420, 680, 560, 55, ['ce-oet']],
    ];

    public function run(): void
    {
        $cats = Category::where('type', 'book')->pluck('id', 'slug');
        $sort = 100;
        foreach (self::CATALOG as [$title, $subSlug, $type, $author, $editor, $edition, $year, $pages, $price, $discount, $stock, $extra]) {
            $primary = $cats[$subSlug] ?? null;
            if (! $primary) {
                continue;
            }
            $slug = Str::slug($title);
            $book = Book::firstOrCreate(['slug' => $slug], [
                'title' => $title, 'category_id' => $primary, 'book_type' => $type,
                'author' => $author, 'editor' => $editor, 'edition' => $edition, 'publish_year' => $year,
                'pages' => $pages, 'language' => 'Bangla and English',
                'isbn' => '978-984-'.str_pad((string) (90500 + $sort), 5, '0', STR_PAD_LEFT).'-'.($sort % 10),
                'sku' => 'SVP-'.strtoupper(substr(md5($slug), 0, 8)),
                'price' => $price, 'discount_price' => $discount, 'stock' => $stock, 'low_stock_alert' => 10,
                'excerpt' => $title.' from Smart Vision Publications.',
                'description' => '<p>'.$title.' prepared by the Smart Vision panel for focused, exam-ready study.</p>',
                'highlights' => ['Latest syllabus and exam pattern', 'Previous questions with solutions', 'Model tests and practice sets'],
                'is_active' => true, 'is_featured' => $sort % 4 === 0, 'sort_order' => $sort,
            ]);

            $ids = collect([$primary])->merge(collect($extra)->map(fn ($s) => $cats[$s] ?? null)->filter())->unique()->all();
            $book->categories()->syncWithoutDetaching($ids);
            $sort++;
        }
    }
}
