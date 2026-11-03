<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bangla, English and General Knowledge were each entered twice without a programme, so the
 * question bank listed them twice. Everything that points at a copy moves to the one with the
 * Bangla name, and the copy is switched off rather than deleted. Subjects tied to a programme
 * (Diploma, BSc, Post Basic) stay separate on purpose: each follows its own syllabus.
 */
class MergeDuplicateSubjectsSeeder extends Seeder
{
    private const NAMES = ['Bangla', 'English', 'General Knowledge'];

    public function run(): void
    {
        $tables = collect(DB::select('SELECT TABLE_NAME AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = ?', [DB::getDatabaseName(), 'subject_id']))
            ->pluck('t')->reject(fn ($t) => $t === 'subjects');

        foreach (self::NAMES as $name) {
            $group = DB::table('subjects')->whereNull('programme_id')->where('name', $name)->where('is_active', true)
                ->orderByRaw('name_bn IS NULL')->orderBy('id')->pluck('id');
            if ($group->count() < 2) {
                continue;
            }
            $keep = $group->first();
            $drop = $group->slice(1)->values()->all();

            DB::transaction(function () use ($tables, $keep, $drop) {
                foreach ($tables as $table) {
                    DB::table($table)->whereIn('subject_id', $drop)->update(['subject_id' => $keep]);
                }
                if (Schema::hasTable('study_buddy_profiles')) {
                    foreach (DB::table('study_buddy_profiles')->whereNotNull('subjects')->get(['id', 'subjects']) as $profile) {
                        $ids = json_decode((string) $profile->subjects, true) ?: [];
                        $mapped = array_values(array_unique(array_map(fn ($id) => in_array((int) $id, $drop, true) ? $keep : (int) $id, $ids)));
                        if ($mapped !== array_map('intval', $ids)) {
                            DB::table('study_buddy_profiles')->where('id', $profile->id)->update(['subjects' => json_encode($mapped)]);
                        }
                    }
                }
                DB::table('subjects')->whereIn('id', $drop)->update(['is_active' => false, 'updated_at' => now()]);
            });
            $this->command?->info("$name: kept #$keep, merged #".implode(', #', $drop));
        }
    }
}
