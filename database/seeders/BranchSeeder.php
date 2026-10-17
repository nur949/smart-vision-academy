<?php

namespace Database\Seeders;

use App\Models\Batch;
use App\Models\Branch;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Branches (campuses) for the Oct 2026 feedback. Demo data: the Academy renames
 * these and adds its own in Admin. Existing batches, enrollments and students
 * are spread across the branches so the combined leaderboard filter has data.
 */
class BranchSeeder extends Seeder
{
    private const BRANCHES = [
        ['Dhanmondi', 'ধানমন্ডি', '01711-000000', 'House 12, Road 3, Dhanmondi, Dhaka'],
        ['Gulshan', 'গুলশান', '01711-000001', 'Plot 5, Gulshan Avenue, Dhaka'],
        ['Uttara', 'উত্তরা', '01711-000002', 'Sector 7, Uttara, Dhaka'],
    ];

    public function run(): void
    {
        $branches = collect(self::BRANCHES)->map(fn ($b, $i) => Branch::firstOrCreate(
            ['slug' => Str::slug($b[0])],
            ['name' => $b[0], 'name_bn' => $b[1], 'phone' => $b[2], 'address' => $b[3], 'sort_order' => $i, 'is_active' => true]
        ))->values();
        $default = $branches->first();

        Batch::whereNull('branch_id')->get()->each(function (Batch $batch, $i) use ($branches) {
            $batch->update(['branch_id' => $branches[$i % $branches->count()]->id]);
        });

        Enrollment::whereNull('branch_id')->with('batch')->get()->each(function (Enrollment $e) use ($default) {
            $e->update(['branch_id' => $e->batch?->branch_id ?? $default->id]);
        });

        User::where('role', 'student')->whereNull('branch_id')->get()->each(function (User $u) use ($default) {
            $u->update(['branch_id' => $u->enrollments()->whereNotNull('branch_id')->value('branch_id') ?? $default->id]);
        });
    }
}
