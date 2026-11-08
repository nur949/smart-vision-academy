<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * "Government Nurse" and "Government Midwife" in the question bank held the same kind of
 * recruitment papers, so they become one category, "Nurse & Midwife". The nurse category keeps
 * its slug (old links still work), takes the midwife papers, and the midwife category is switched
 * off rather than deleted.
 */
return new class extends Migration
{
    private const KEEP = 'jobs-govt-nurse';

    private const MERGED = 'jobs-govt-midwife';

    private const MOVED = 'qb_merge_midwife_papers_2026_11_08';

    public function up(): void
    {
        $keep = DB::table('qb_categories')->where('slug', self::KEEP)->value('id');
        $merged = DB::table('qb_categories')->where('slug', self::MERGED)->value('id');
        if (! $keep || ! $merged) {
            return;
        }
        DB::transaction(function () use ($keep, $merged) {
            $already = DB::table('paper_qb_category')->where('qb_category_id', $keep)->pluck('paper_id')->all();
            $moved = DB::table('paper_qb_category')->where('qb_category_id', $merged)->whereNotIn('paper_id', $already)->pluck('paper_id')->all();
            DB::table('paper_qb_category')->insertOrIgnore(array_map(fn ($id) => ['paper_id' => $id, 'qb_category_id' => $keep], $moved));
            DB::table('qb_categories')->where('id', $keep)->update(['name' => 'Nurse & Midwife', 'name_bn' => 'নার্স ও মিডওয়াইফ', 'updated_at' => now()]);
            DB::table('qb_categories')->where('id', $merged)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('settings')->updateOrInsert(['key' => self::MOVED], ['value' => json_encode($moved)]);
        });
        Cache::flush();
    }

    public function down(): void
    {
        $keep = DB::table('qb_categories')->where('slug', self::KEEP)->value('id');
        $moved = json_decode((string) DB::table('settings')->where('key', self::MOVED)->value('value'), true) ?: [];
        if ($keep && $moved) {
            DB::table('paper_qb_category')->where('qb_category_id', $keep)->whereIn('paper_id', $moved)->delete();
        }
        DB::table('qb_categories')->where('slug', self::KEEP)->update(['name' => 'Government Nurse', 'name_bn' => 'সরকারি নার্স']);
        DB::table('qb_categories')->where('slug', self::MERGED)->update(['is_active' => true]);
        DB::table('settings')->where('key', self::MOVED)->delete();
    }
};
