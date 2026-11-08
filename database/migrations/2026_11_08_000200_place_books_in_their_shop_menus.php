<?php

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Puts every book under the shop menu its title and programme belong to. Before this, the four Smart Vision
 * recruitment books imported on 8 Nov 2026 had no category rows and showed in no menu, and a few seed books
 * sat in the wrong menu (a BNMC model test under Job, the Post Basic admission guide under Academic).
 * Categories are matched by slug, so ids that differ between installs do not matter.
 */
return new class extends Migration
{
    /** book slug or title => [primary category slug, [every category it appears in]] */
    private const PLACES = [
        'Smart Vision সিনিয়র স্টাফ নার্স ও মিডওয়াইফ নিয়োগ ডাইজেস্ট (প্রিলিমিনারি)' => ['job-govt-nurse', ['job-govt-nurse', 'job-govt-midwife']],
        'Smart Vision নার্স ও মিডওয়াইফ লিখিত নিয়োগ বুলেটিন ও সাজেশন' => ['job-govt-nurse', ['job-govt-nurse', 'job-govt-midwife']],
        'Smart Vision Senior Staff Nurse & Midwife নিয়োগ ডাইজেস্ট, Volume 1' => ['job-govt-nurse', ['job-govt-nurse', 'job-govt-midwife']],
        'Smart Vision প্রশ্নব্যাংক, ব্যাখ্যাসহ সমাধান ও মডেল টেস্ট, Volume 2' => ['job-govt-nurse', ['job-govt-nurse', 'job-govt-midwife']],
        'Senior Staff Nurse Recruitment Guide' => ['job-govt-nurse', ['job-govt-nurse']],
        'NGO and Private Nursing Recruitment Exam Guide' => ['job-ngo-private', ['job-ngo-private']],
        'BNMC Licensing Model Test Book (20 Sets)' => ['lic-bnmc-nursing', ['lic-bnmc-nursing']],
        'BNMC Licensing Question Bank' => ['lic-bnmc-nursing', ['lic-bnmc-nursing']],
        'Post Basic Admission Guide' => ['adm-post-basic-bsc', ['adm-post-basic-bsc']],
        'Nursing Admission Complete Guide' => ['adm-diploma-nsm', ['adm-diploma-nsm', 'adm-bsc']],
        'B.Sc in Nursing Admission Question Bank' => ['adm-bsc', ['adm-bsc']],
        'Fundamentals of Nursing Lecture Notes (Diploma 1st Year)' => ['aca-diploma-nsm', ['aca-diploma-nsm']],
        'Anatomy and Physiology Made Easy' => ['aca-diploma-nsm', ['aca-diploma-nsm']],
        'Pharmacology Quick Review for Nurses' => ['aca-diploma-nsm', ['aca-diploma-nsm']],
        'Research Methodology for Nursing Students' => ['aca-bsc', ['aca-bsc']],
        'Midwifery Practice and Care Guide' => ['aca-diploma-mw', ['aca-diploma-mw']],
        'Biostatistics and Epidemiology Handbook' => ['aca-mph', ['aca-msn', 'aca-mph']],
        'Nursing Career and CV Guide' => ['ce-career-cv', ['ce-career-cv']],
    ];

    private const BEFORE = 'shop_menu_places_before_2026_11_08';

    public function up(): void
    {
        $slugs = Category::where('type', 'book')->pluck('id', 'slug');
        $before = [];
        DB::transaction(function () use ($slugs, &$before) {
            foreach (self::PLACES as $title => [$primary, $all]) {
                $book = Book::where('title', $title)->first();
                $ids = collect($all)->map(fn ($s) => $slugs[$s] ?? null)->filter()->values()->all();
                if (! $book || ! isset($slugs[$primary]) || ! $ids) {
                    continue;
                }
                $before[$book->id] = [$book->category_id, $book->categories()->pluck('categories.id')->all()];
                $book->forceFill(['category_id' => $slugs[$primary]])->save();
                $book->categories()->sync($ids);
            }
            // Anything else without category rows still appears under its primary category.
            Book::whereNotNull('category_id')->whereDoesntHave('categories')->get()
                ->each(fn (Book $b) => $b->categories()->syncWithoutDetaching([$b->category_id]));
        });
        DB::table('settings')->updateOrInsert(['key' => self::BEFORE], ['value' => json_encode($before)]);
    }

    public function down(): void
    {
        $before = json_decode((string) DB::table('settings')->where('key', self::BEFORE)->value('value'), true) ?: [];
        foreach ($before as $id => [$primary, $all]) {
            $book = Book::find($id);
            if ($book) {
                $book->forceFill(['category_id' => $primary])->save();
                $book->categories()->sync($all);
            }
        }
        DB::table('settings')->where('key', self::BEFORE)->delete();
    }
};
