<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/** New hero uses a bright graduates photo plus a practical-class inset (only replaces untouched seed values). */
return new class extends Migration
{
    public function up(): void
    {
        Setting::where('key', 'hero_image')->where('value', 'uploads/seed/pexels/hero.jpg')->update(['value' => 'uploads/seed/pexels/about.jpg']);
        Setting::firstOrCreate(['key' => 'hero_image_2'], ['value' => 'uploads/seed/pexels/course-bnmc.jpg']);
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Setting::where('key', 'hero_image')->where('value', 'uploads/seed/pexels/about.jpg')->update(['value' => 'uploads/seed/pexels/hero.jpg']);
    }
};
