<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/** Shorter, warmer hero headline for the light hero. Leaves edited copy alone. */
return new class extends Migration
{
    public const OLD = 'Nursing admission and job preparation, now *everything in one platform*';
    public const NEW = 'Start your nursing career with *the right preparation*';

    public function up(): void
    {
        self::apply();
    }

    public static function apply(): void
    {
        $s = Setting::firstOrNew(['key' => 'hero_title']);
        if (! $s->value || trim($s->value) === self::OLD) {
            $s->value = self::NEW;
            $s->save();
            Cache::forget('site_settings');
        }
    }

    public function down(): void
    {
    }
};
