<?php

namespace App\Support;

use App\Models\Course;
use Illuminate\Support\Collection;

/**
 * "Which course is right for me?" Three answers (where the student is now,
 * what they want next, how they want to study) score every active course.
 * Matching is by coaching category and course code, so new courses the
 * Academy adds in admin are picked up without code changes.
 */
class CourseFinder
{
    public const STAGES = [
        'hsc' => 'HSC passed or appearing',
        'diploma_1' => 'Diploma nursing or midwifery, 1st year',
        'diploma_2' => 'Diploma nursing or midwifery, 2nd or 3rd year',
        'diploma_done' => 'Diploma completed, BNMC registration pending',
        'registered' => 'Registered nurse or midwife',
        'bsc' => 'BSc or Post Basic BSc student',
    ];

    public const GOALS = [
        'admission' => 'Get admitted to a nursing programme',
        'academic' => 'Do well in my semester and final exams',
        'licensing' => 'Pass the BNMC licensing exam',
        'govt_job' => 'Get a government nursing job',
        'private_job' => 'Get an NGO or private hospital job',
        'abroad' => 'Work abroad',
        'higher' => 'Study MPH, MSN or Post Basic',
    ];

    public const MODES = [
        'online' => 'Online from home',
        'offline' => 'In class at a branch',
        'any' => 'Either is fine',
    ];

    // Goal => [category slug, course code prefixes that fit the goal best].
    private const GOAL_RULES = [
        'admission' => ['admission-care', ['ADM-NUR', 'AC-DIP', 'AC-BSC', 'LIC-FREE']],
        'academic' => ['academic-care', ['ACA-', 'SUB-', 'ACA-OSCE']],
        'licensing' => ['licensing-care', ['BNMC-LIC', 'LC-BNMC', 'LIC-MSN', 'LIC-FREE']],
        'govt_job' => ['job-care', ['REC-GOV', 'JC-GOV', 'REC-QB']],
        'private_job' => ['job-care', ['REC-NGO', 'JC-PVT', 'REC-QB']],
        'abroad' => ['english-nurses-midwives', ['LIC-IELTS', 'LIC-OET', 'LIC-NCLEX', 'LC-PROM', 'EN-']],
        'higher' => ['admission-care', ['ADM-MPH', 'ADM-PB', 'ACA-MPH', 'AC-PB']],
    ];

    // Stage => course code prefixes that suit students at that point.
    private const STAGE_RULES = [
        'hsc' => ['ADM-NUR', 'AC-DIP', 'AC-BSC', 'ADM-ENG', 'LIC-FREE'],
        'diploma_1' => ['ACA-DIP-1', 'ACA-MID', 'SUB-ANP', 'SUB-PHARM', 'ACA-DIP'],
        'diploma_2' => ['ACA-OSCE', 'LIC-MSN', 'SUB-PHARM', 'ACA-DIP', 'LIC-FREE'],
        'diploma_done' => ['BNMC-LIC', 'LC-BNMC', 'LIC-FREE', 'LIC-MSN'],
        'registered' => ['REC-', 'JC-', 'LIC-IELTS', 'LIC-OET', 'ADM-PB', 'ADM-MPH'],
        'bsc' => ['ACA-BSC', 'ACA-PB', 'ACA-MPH', 'ADM-MPH', 'LIC-IELTS'],
    ];

    /** @return Collection<int, array{course: Course, reasons: string[]}> */
    public static function recommend(string $stage, string $goal, string $mode, int $limit = 3): Collection
    {
        [$goalCategory, $goalCodes] = self::GOAL_RULES[$goal] ?? [null, []];
        $stageCodes = self::STAGE_RULES[$stage] ?? [];

        return Course::active()->with(['category.parent', 'instructor'])->get()
            ->map(function (Course $c) use ($goalCategory, $goalCodes, $stageCodes, $mode) {
                $score = 0;
                $reasons = [];
                $family = [$c->category?->slug, $c->category?->parent?->slug];
                if ($goalCategory && in_array($goalCategory, $family, true)) {
                    $score += 4;
                }
                if (self::codeMatches($c->code, $goalCodes)) {
                    $score += 5;
                    $reasons[] = __('Built for your goal');
                }
                if (self::codeMatches($c->code, $stageCodes)) {
                    $score += 4;
                    $reasons[] = __('Right for where you are now');
                }
                if ($mode !== 'any' && ($c->mode === $mode || $c->mode === 'hybrid')) {
                    $score += 2;
                    $reasons[] = $mode === 'online' ? __('You can join online') : __('Classes at a branch');
                }
                if ($c->is_featured) {
                    $score += 1;
                }
                if ($c->isFree()) {
                    $reasons[] = __('Free to join');
                }

                return ['course' => $c, 'score' => $score, 'reasons' => $reasons];
            })
            ->filter(fn ($row) => $row['score'] >= 5)
            ->sortByDesc(fn ($row) => [$row['score'], $row['course']->is_featured, -$row['course']->sort_order])
            ->take($limit)
            ->values();
    }

    private static function codeMatches(?string $code, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($code && str_starts_with($code, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
