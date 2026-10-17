<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Home copy from the version 2 brief. Values are stored in English and
 * translated to Bangla through lang/bn.json. Only replaces the earlier seeded
 * text, never copy the Academy has edited.
 */
return new class extends Migration
{
    public const COPY = [
        'hero_kicker' => ['The exam preparation platform for nursing and midwifery students', 'For nursing, midwifery and health job candidates'],
        'hero_title' => ['Prepare for admission, licensing, jobs and *every subject*', 'Nursing admission and job preparation, now *everything in one platform*'],
        'hero_text' => ['Live and recorded classes for Diploma, BSc, Post Basic, Midwifery and MPH/MSN, free weekly model tests with merit lists, and books written for your exam.', 'Live classes, lecture sheets, MCQ practice, model tests with leaderboards and printed books, all designed for Bangladeshi nursing and health exams.'],
    ];

    public function up(): void
    {
        self::apply();
    }

    public static function apply(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            $s = Setting::firstOrNew(['key' => $key]);
            if (! $s->value || trim($s->value) === $old) {
                $s->value = $new;
                $s->save();
            }
        }
        Setting::updateOrCreate(['key' => 'default_locale'], ['value' => 'bn']);
        Cache::forget('site_settings');
    }

    public function down(): void
    {
    }
};
