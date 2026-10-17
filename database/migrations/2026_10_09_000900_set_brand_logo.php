<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/** Installs the designed PNG logo set, only where no logo has been uploaded yet. */
return new class extends Migration
{
    public const FILES = [
        'logo' => 'uploads/seed/brand/logo.png',
        'logo_light' => 'uploads/seed/brand/logo-light.png',
        'logo_icon' => 'uploads/seed/brand/logo-icon.png',
    ];

    public function up(): void
    {
        self::apply();
    }

    public static function apply(): void
    {
        foreach (self::FILES as $key => $path) {
            $s = Setting::firstOrNew(['key' => $key]);
            if (! $s->value) {
                $s->value = $path;
                $s->save();
            }
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        foreach (self::FILES as $key => $path) {
            Setting::where('key', $key)->where('value', $path)->update(['value' => null]);
        }
        Cache::forget('site_settings');
    }
};
