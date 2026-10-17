<?php

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Shop categories from the version 2 brief, OMR sheet and reference products,
 * and a link from an order to the enrollment that included the book.
 * Books move to the closest new category; the old tree is kept inactive.
 */
return new class extends Migration
{
    /** slug => [Bangla name, English name, icon, colour, [book types that move here], [old category slugs that move here]] */
    public const CATEGORIES = [
        'shop-nursing-admission' => ['নার্সিং ভর্তি বই', 'Nursing Admission Books', 'graduation', '#E5383B', ['guide'], ['books-admission']],
        'shop-question-bank' => ['প্রশ্নব্যাংক', 'Question Banks', 'clipboard-check', '#5B3DF5', ['question_bank'], ['books-government-recruitment', 'books-ngo-private-recruitment']],
        'shop-model-test' => ['মডেল টেস্ট বুক', 'Model Test Books', 'timer', '#1CAB55', ['model_test'], ['books-model-tests-question-banks']],
        'shop-omr-sheet' => ['OMR শিট', 'OMR Sheets', 'file-text', '#0EA5E9', ['omr'], []],
        'shop-reference' => ['রেফারেন্স', 'Reference Books', 'book-open', '#F59E0B', ['textbook', 'lecture_sheet', 'career', 'reference', 'other'], ['books-bnmc-licensing', 'books-academic-books', 'books-diploma-nursing', 'books-bsc-nursing', 'books-post-basic', 'books-mph-msn', 'books-career', 'books-career-and-cv-guides', 'books-exam-preparation']],
    ];

    /** Starter products for the new categories (only created when missing). */
    public const PRODUCTS = [
        ['omr-sheet-pack-50', 'OMR শিট প্যাক (৫০ পাতা)', 'shop-omr-sheet', 'omr', 'Smart Vision Publications', 150, 120, 'নার্সিং ভর্তি ও নিয়োগ পরীক্ষার মতো হুবহু OMR শিট। ঘরে বসে আসল পরীক্ষার মতো বৃত্ত ভরাট অনুশীলনের জন্য।', ['আসল পরীক্ষার মাপে ১০০ প্রশ্নের OMR', 'রোল ও রেজিস্ট্রেশন ঘর', 'মোটা কাগজ, কলমে ছাপ পড়ে না']],
        ['omr-sheet-pack-100', 'OMR শিট প্যাক (১০০ পাতা)', 'shop-omr-sheet', 'omr', 'Smart Vision Publications', 280, 220, 'পুরো ব্যাচ বা দীর্ঘ প্রস্তুতির জন্য ১০০ পাতার OMR শিট প্যাক।', ['১০০টি OMR শিট', 'মডেল টেস্টের সাথে মিলিয়ে ব্যবহারের নির্দেশনা', 'সারা দেশে ডেলিভারি']],
        ['nursing-reference-handbook', 'নার্সিং রেফারেন্স হ্যান্ডবুক', 'shop-reference', 'reference', 'Smart Vision Academic Panel', 450, 380, 'ভাইটাল সাইন, ড্রাগ ক্যালকুলেশন, ল্যাব ভ্যালু ও জরুরি নার্সিং প্রসিডিউরের এক মলাটে দ্রুত রেফারেন্স।', ['স্বাভাবিক ল্যাব ভ্যালুর তালিকা', 'ড্রাগ ডোজ ও স্যালাইন ক্যালকুলেশন', 'ওয়ার্ডে ব্যবহারের উপযোগী ছোট মাপ']],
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
        $i = 0;
        $ids = [];
        foreach (self::CATEGORIES as $slug => [$bn, $en, $icon, $color, $types, $moves]) {
            $cat = Category::firstOrCreate(['type' => 'book', 'slug' => $slug], ['name' => $bn, 'name_en' => $en, 'icon' => $icon, 'color' => $color, 'sort_order' => $i, 'is_active' => true]);
            $cat->update(['parent_id' => null, 'sort_order' => $i, 'is_active' => true]);
            $ids[$slug] = $cat->id;
            $i++;
        }
        // Old category first, then book type wins (question banks and model tests are clear).
        foreach (self::CATEGORIES as $slug => [, , , , $types, $moves]) {
            $old = Category::where('type', 'book')->whereIn('slug', $moves)->pluck('id');
            if ($old->isNotEmpty()) {
                Book::whereIn('category_id', $old)->update(['category_id' => $ids[$slug]]);
            }
        }
        foreach (['shop-question-bank', 'shop-model-test', 'shop-omr-sheet'] as $slug) {
            Book::whereIn('book_type', self::CATEGORIES[$slug][4])->update(['category_id' => $ids[$slug]]);
        }
        Book::whereNull('category_id')->update(['category_id' => $ids['shop-reference']]);

        foreach (self::PRODUCTS as [$pslug, $title, $cat, $type, $author, $price, $discount, $excerpt, $highlights]) {
            if (Book::where('slug', $pslug)->exists()) {
                continue;
            }
            Book::create([
                'slug' => $pslug, 'title' => $title, 'category_id' => $ids[$cat], 'book_type' => $type, 'author' => $author,
                'price' => $price, 'discount_price' => $discount, 'stock' => 200, 'language' => 'Bangla',
                'excerpt' => $excerpt, 'description' => '<p>'.e($excerpt).'</p>', 'highlights' => $highlights,
                'sku' => strtoupper(str_replace('-', '', substr($pslug, 0, 10))).rand(10, 99), 'is_active' => true, 'sort_order' => 50,
            ]);
        }

        Category::where('type', 'book')->whereNotIn('slug', array_keys(self::CATEGORIES))->update(['is_active' => false]);
        Cache::forget('site_settings');
    }

    public function down(): void
    {
    }
};
