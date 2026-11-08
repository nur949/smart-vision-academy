<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** The AFNS guide leads the career list, and without a photo its card showed an empty block. */
return new class extends Migration
{
    private const SLUG = 'afns-army-nursing-and-afmi-bsc-guide-2026';

    private const IMAGE = 'uploads/seed/sva/banner-clinical.jpg';

    public function up(): void
    {
        DB::table('career_posts')->where('slug', self::SLUG)->whereNull('image')->update(['image' => self::IMAGE]);
    }

    public function down(): void
    {
        DB::table('career_posts')->where('slug', self::SLUG)->where('image', self::IMAGE)->update(['image' => null]);
    }
};
