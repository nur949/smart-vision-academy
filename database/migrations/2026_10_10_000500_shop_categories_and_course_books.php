<?php

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Publications feedback (Oct 2026): the five goal-based book categories with their
 * subcategories. A book keeps one product/stock record but can appear in several
 * categories (book_category pivot). Book type is a separate filter, not a category.
 * Existing books move to the closest new main category; old categories stay inactive.
 */
return new class extends Migration
{
    /** main slug => [Bangla, English, icon, colour] */
    public const MAIN = [
        'pub-admission' => ['ভর্তি বই', 'Admission Books', 'graduation', '#E5383B'],
        'pub-job' => ['চাকরি প্রস্তুতি বই', 'Job Preparation Books', 'briefcase', '#0EA5E9'],
        'pub-academic' => ['একাডেমিক বই', 'Academic Books', 'book-open', '#5B3DF5'],
        'pub-licensing' => ['লাইসেন্সিং বই', 'Licensing Books', 'award', '#0f766e'],
        'pub-career-english' => ['ক্যারিয়ার ও ইংরেজি বই', 'Career & English Books', 'globe', '#F59E0B'],
    ];

    /** main slug => [ child slug => [Bangla, English] ] */
    public const SUBS = [
        'pub-admission' => [
            'adm-diploma-nsm' => ['ডিপ্লোমা নার্সিং/মিডওয়াইফারি ভর্তি', 'Diploma Nursing/Midwifery'],
            'adm-bsc' => ['বিএসসি নার্সিং ভর্তি', 'B.Sc Nursing'],
            'adm-post-basic-bsc' => ['পোস্ট বেসিক বিএসসি নার্সিং ভর্তি', 'Post Basic B.Sc Nursing'],
            'adm-post-basic-mw' => ['পোস্ট বেসিক বিএসসি মিডওয়াইফারি ভর্তি', 'Post Basic B.Sc Midwifery'],
            'adm-msn' => ['এমএসএন ভর্তি', 'MSN'],
            'adm-mph' => ['এমপিএইচ ভর্তি', 'MPH'],
        ],
        'pub-job' => [
            'job-govt-nurse' => ['সরকারি নার্স নিয়োগ', 'Government Nurse Recruitment'],
            'job-govt-midwife' => ['সরকারি মিডওয়াইফ নিয়োগ', 'Government Midwife Recruitment'],
            'job-autonomous' => ['স্বায়ত্তশাসিত সংস্থা নিয়োগ', 'Autonomous Organization Recruitment'],
            'job-ngo-private' => ['এনজিও / বেসরকারি নিয়োগ', 'NGO / Private Recruitment'],
        ],
        'pub-academic' => [
            'aca-diploma-nsm' => ['ডিপ্লোমা ইন নার্সিং সায়েন্স ও মিডওয়াইফারি', 'Diploma in Nursing Science & Midwifery'],
            'aca-diploma-mw' => ['ডিপ্লোমা ইন মিডওয়াইফারি', 'Diploma in Midwifery'],
            'aca-bsc' => ['বিএসসি নার্সিং', 'B.Sc Nursing'],
            'aca-post-basic-bsc' => ['পোস্ট বেসিক বিএসসি নার্সিং', 'Post Basic B.Sc Nursing'],
            'aca-post-basic-mw' => ['পোস্ট বেসিক বিএসসি মিডওয়াইফারি', 'Post Basic B.Sc Midwifery'],
            'aca-msn' => ['এমএসএন', 'MSN'],
            'aca-mph' => ['এমপিএইচ', 'MPH'],
        ],
        'pub-licensing' => [
            'lic-bnmc-nursing' => ['বিএনএমসি নার্সিং', 'BNMC Nursing'],
            'lic-bnmc-midwifery' => ['বিএনএমসি মিডওয়াইফারি', 'BNMC Midwifery'],
            'lic-nclex' => ['NCLEX', 'NCLEX'],
            'lic-prometric' => ['Prometric', 'Prometric'],
        ],
        'pub-career-english' => [
            'ce-career-cv' => ['ক্যারিয়ার, সিভি ও ইন্টারভিউ', 'Career, CV & Interview'],
            'ce-spoken' => ['স্পোকেন ইংলিশ', 'Spoken English'],
            'ce-writing' => ['রাইটিং', 'Writing'],
            'ce-ielts' => ['IELTS', 'IELTS'],
            'ce-oet' => ['OET', 'OET'],
        ],
    ];

    /** old category slug (from the earlier shop seeders) => new main slug the book moves to */
    public const MOVES = [
        'books-admission' => 'pub-admission', 'shop-nursing-admission' => 'pub-admission',
        'books-government-recruitment' => 'pub-job', 'books-ngo-private-recruitment' => 'pub-job',
        'books-model-tests-question-banks' => 'pub-job', 'shop-question-bank' => 'pub-job',
        'shop-model-test' => 'pub-job', 'shop-omr-sheet' => 'pub-job',
        'books-diploma-nursing' => 'pub-academic', 'books-bsc-nursing' => 'pub-academic',
        'books-post-basic' => 'pub-academic', 'books-mph-msn' => 'pub-academic', 'shop-reference' => 'pub-academic',
        'books-bnmc-licensing' => 'pub-licensing',
        'books-career-and-cv-guides' => 'pub-career-english', 'books-career' => 'pub-career-english',
    ];

    /** Starter products (created only when missing). [slug, title, main slug, book_type, author, price, discount, excerpt, highlights] */
    public const PRODUCTS = [
        ['omr-sheet-pack-50', 'OMR শিট প্যাক (৫০ পাতা)', 'pub-job', 'omr', 'Smart Vision Publications', 150, 120, 'নার্সিং ভর্তি ও নিয়োগ পরীক্ষার মতো হুবহু OMR শিট। ঘরে বসে আসল পরীক্ষার মতো বৃত্ত ভরাট অনুশীলনের জন্য।', ['আসল পরীক্ষার মাপে ১০০ প্রশ্নের OMR', 'রোল ও রেজিস্ট্রেশন ঘর', 'মোটা কাগজ, কলমে ছাপ পড়ে না']],
        ['omr-sheet-pack-100', 'OMR শিট প্যাক (১০০ পাতা)', 'pub-job', 'omr', 'Smart Vision Publications', 280, 220, 'পুরো ব্যাচ বা দীর্ঘ প্রস্তুতির জন্য ১০০ পাতার OMR শিট প্যাক।', ['১০০টি OMR শিট', 'মডেল টেস্টের সাথে মিলিয়ে ব্যবহারের নির্দেশনা', 'সারা দেশে ডেলিভারি']],
        ['nursing-reference-handbook', 'নার্সিং রেফারেন্স হ্যান্ডবুক', 'pub-academic', 'reference', 'Smart Vision Academic Panel', 450, 380, 'ভাইটাল সাইন, ড্রাগ ক্যালকুলেশন, ল্যাব ভ্যালু ও জরুরি নার্সিং প্রসিডিউরের এক মলাটে দ্রুত রেফারেন্স।', ['স্বাভাবিক ল্যাব ভ্যালুর তালিকা', 'ড্রাগ ডোজ ও স্যালাইন ক্যালকুলেশন', 'ওয়ার্ডে ব্যবহারের উপযোগী ছোট মাপ']],
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'enrollment_id')) {
                $t->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            }
        });
        self::apply();
    }

    public static function apply(): void
    {
        $mainId = [];
        $i = 0;
        foreach (self::MAIN as $slug => [$bn, $en, $icon, $color]) {
            $cat = Category::firstOrCreate(['type' => 'book', 'slug' => $slug], ['name' => $bn, 'name_en' => $en, 'icon' => $icon, 'color' => $color]);
            $cat->update(['name' => $bn, 'name_en' => $en, 'icon' => $icon, 'color' => $color, 'parent_id' => null, 'sort_order' => $i, 'is_active' => true]);
            $mainId[$slug] = $cat->id;
            $i++;
        }
        foreach (self::SUBS as $mainSlug => $children) {
            $j = 0;
            foreach ($children as $slug => [$bn, $en]) {
                $cat = Category::firstOrCreate(['type' => 'book', 'slug' => $slug], ['name' => $bn, 'name_en' => $en]);
                $cat->update(['name' => $bn, 'name_en' => $en, 'parent_id' => $mainId[$mainSlug], 'sort_order' => $j, 'is_active' => true, 'icon' => self::MAIN[$mainSlug][2], 'color' => self::MAIN[$mainSlug][3]]);
                $j++;
            }
        }

        // Move existing books into the closest new main category.
        foreach (self::MOVES as $oldSlug => $newSlug) {
            $oldId = Category::where('type', 'book')->where('slug', $oldSlug)->value('id');
            if ($oldId && isset($mainId[$newSlug])) {
                Book::where('category_id', $oldId)->update(['category_id' => $mainId[$newSlug]]);
            }
        }
        Book::whereNull('category_id')->update(['category_id' => $mainId['pub-academic']]);

        foreach (self::PRODUCTS as [$pslug, $title, $mainSlug, $type, $author, $price, $discount, $excerpt, $highlights]) {
            if (Book::where('slug', $pslug)->exists()) {
                continue;
            }
            Book::create([
                'slug' => $pslug, 'title' => $title, 'category_id' => $mainId[$mainSlug], 'book_type' => $type, 'author' => $author,
                'price' => $price, 'discount_price' => $discount, 'stock' => 200, 'language' => 'Bangla',
                'excerpt' => $excerpt, 'description' => '<p>'.e($excerpt).'</p>', 'highlights' => $highlights,
                'sku' => 'SVP-'.strtoupper(substr(md5($pslug), 0, 8)), 'is_active' => true, 'sort_order' => 50,
            ]);
        }

        // Keep the many-to-many pivot in step with each book's primary category.
        if (Schema::hasTable('book_category')) {
            Book::whereNotNull('category_id')->orderBy('id')->chunkById(200, function ($books) {
                $rows = $books->map(fn ($b) => ['book_id' => $b->id, 'category_id' => $b->category_id])->all();
                if ($rows) {
                    DB::table('book_category')->insertOrIgnore($rows);
                }
            });
        }

        Category::where('type', 'book')->whereNotIn('slug', self::allSlugs())->update(['is_active' => false]);
        Cache::forget('site_settings');
    }

    private static function allSlugs(): array
    {
        $slugs = array_keys(self::MAIN);
        foreach (self::SUBS as $children) {
            $slugs = array_merge($slugs, array_keys($children));
        }
        return $slugs;
    }

    public function down(): void
    {
    }
};
