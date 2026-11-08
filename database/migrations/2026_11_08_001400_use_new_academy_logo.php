<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The Academy's redrawn logo (8 Nov 2026): the light-theme file as supplied, trimmed, and a copy with the
 * purple wordmark in white for the night design. Only replaces the seeded files, never an upload from the admin.
 */
return new class extends Migration
{
    private const SWAP = [
        'logo' => ['uploads/seed/brand-sva/logo.png', 'uploads/seed/brand-sva/logo-2026.png'],
        'logo_light' => ['uploads/seed/brand-sva/logo-light.png', 'uploads/seed/brand-sva/logo-light-2026.png'],
    ];

    public function up(): void
    {
        foreach (self::SWAP as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $old)->update(['value' => $new, 'updated_at' => now()]);
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        foreach (self::SWAP as $key => [$old, $new]) {
            DB::table('settings')->where('key', $key)->where('value', $new)->update(['value' => $old, 'updated_at' => now()]);
        }
        Cache::forget('site_settings');
    }
};
