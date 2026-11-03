<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Puts the client's career and research photos on their records. Rows are found by title,
 * not id, because ids differ between local and live; titles are compared on letters and
 * digits only since the file names lost the colons and question marks.
 */
class CareerImagesSeeder extends Seeder
{
    private const IMAGES = [
        ['career_posts', 'image', 'Post Basic BSc in Nursing', 'career-post-basic-pathway'],
        ['career_posts', 'image', 'MPH or MSN', 'career-mph-or-msn'],
        ['career_posts', 'image', 'Scholarships for nurses', 'career-scholarships'],
        ['career_posts', 'image', 'Writing a nursing CV that gets shortlisted', 'career-nursing-cv'],
        ['career_posts', 'image', 'Writing a nursing research proposal', 'career-research-proposal'],
        ['trainings', 'image', 'Infection Prevention and Control (IPC) for Nurses', 'training-ipc'],
        ['trainings', 'image', 'Research Proposal Writing Workshop', 'training-research-proposal'],
        ['trainings', 'image', 'Basic Life Support (BLS)', 'training-bls'],
        ['trainings', 'image', 'Excel for Nurses', 'training-excel'],
        ['resources', 'thumbnail', 'Professional CV Template for Nurses', 'resource-cv-template'],
    ];

    public function run(): void
    {
        $norm = fn (?string $s) => preg_replace('/[^a-z0-9]/', '', strtolower((string) $s));

        foreach (self::IMAGES as [$table, $column, $title, $file]) {
            $path = "uploads/seed/career/$file.webp";
            if (! is_file(public_path($path))) {
                $this->command?->warn("Missing $path");
                continue;
            }
            $ids = DB::table($table)->get(['id', 'title'])
                ->filter(fn ($row) => str_starts_with($norm($row->title), $norm($title)))
                ->pluck('id');
            if ($ids->isEmpty()) {
                $this->command?->warn("No $table row titled \"$title\"");
                continue;
            }
            DB::table($table)->whereIn('id', $ids)->update([$column => $path, 'updated_at' => now()]);
            $this->command?->info("$table #".$ids->join(', #')." <- $path");
        }
    }
}
