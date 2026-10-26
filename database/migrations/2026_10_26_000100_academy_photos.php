<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the stock demo photos in the hero, about section and home offer
 * slides with the Academy's own photos. Only rows still pointing at the old
 * demo files change, so anything uploaded in the admin panel is kept.
 */
return new class extends Migration
{
    private const SETTINGS = [
        'hero_image' => ['uploads/seed/pexels/about.jpg', 'uploads/seed/sva/hero-classroom.jpg'],
        'hero_image_2' => ['uploads/seed/pexels/course-bnmc.jpg', 'uploads/seed/sva/study-hall.jpg'],
        'about_image' => ['uploads/seed/pexels/about.jpg', 'uploads/seed/sva/banner-nursing-books.jpg'],
        'hero_photo_caption_2' => ['Practical class', 'Daily study sessions'],
    ];

    private const SLIDES = [
        'uploads/seed/pexels/course-bnmc.jpg' => 'uploads/seed/sva/banner-nursing-books.jpg',
        'uploads/seed/pexels/course-admission.jpg' => 'uploads/seed/sva/banner-study-group.jpg',
        'uploads/seed/pexels/course-diploma.jpg' => 'uploads/seed/sva/banner-clinical.jpg',
    ];

    public function up(): void
    {
        foreach (self::SETTINGS as $key => [$old, $new]) {
            Setting::where('key', $key)->where('value', $old)->update(['value' => $new]);
        }
        foreach (self::SLIDES as $old => $new) {
            DB::table('sliders')->where('image', $old)->update(['image' => $new]);
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        foreach (self::SETTINGS as $key => [$old, $new]) {
            Setting::where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
        foreach (self::SLIDES as $old => $new) {
            DB::table('sliders')->where('image', $new)->update(['image' => $old]);
        }
        Cache::forget('site_settings');
    }
};
