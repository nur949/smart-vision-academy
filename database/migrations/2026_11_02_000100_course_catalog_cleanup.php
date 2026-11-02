<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Course catalogue clean-up from the website improvement plan: Bangla titles,
 * a level and a numeric duration for filtering, photos for courses that had
 * none, and duplicate courses hidden (not deleted) with their old URL sent to
 * the course that stays.
 */
return new class extends Migration
{
    // Duplicate code => code of the course that stays.
    private const MERGE = [
        'LC-BNMC-N' => 'BNMC-LIC-01',
        'LC-NCLEX' => 'LIC-NCLEX-1',
        'AC-DIP-NSM' => 'ADM-NUR-27',
        'EN-IELTS' => 'LIC-IELTS-1',
        'EN-OET' => 'LIC-OET-1',
        'JC-GOVN' => 'REC-GOV-01',
        'JC-NGO' => 'REC-NGO-01',
        'AC-PB' => 'ADM-PB-01',
        'AC-MPH' => 'ADM-MPH-01',
        'AC-MSN' => 'ADM-MPH-01',
        'ACA-DIP-MW' => 'ACA-MID-1',
    ];

    private const TITLES_BN = [
        'BNMC-LIC-01' => 'বিএনএমসি লাইসেন্সিং পরীক্ষার পূর্ণ প্রস্তুতি',
        'ADM-NUR-27' => 'নার্সিং ভর্তি প্রস্তুতি ২০২৭',
        'ADM-PB-01' => 'পোস্ট বেসিক বিএসসি ভর্তি কোচিং',
        'REC-GOV-01' => 'সরকারি নার্স নিয়োগ প্রস্তুতি (সিনিয়র স্টাফ নার্স)',
        'REC-NGO-01' => 'এনজিও ও প্রাইভেট হাসপাতাল নিয়োগ ক্র্যাশ কোর্স',
        'ACA-DIP-1' => 'ডিপ্লোমা ১ম বর্ষ একাডেমিক কোচিং',
        'ACA-OSCE-1' => 'প্র্যাকটিক্যাল, ভাইভা ও OSCE প্রস্তুতি',
        'ADM-MPH-01' => 'এমপিএইচ / এমএসএন ভর্তি গাইডেন্স',
        'LIC-IELTS-1' => 'নার্সদের জন্য IELTS',
        'LIC-NCLEX-1' => 'NCLEX-RN প্রস্তুতি',
        'LIC-OET-1' => 'নার্সদের জন্য OET',
        'REC-QB-01' => 'নিয়োগ প্রশ্নব্যাংক দৈনিক প্র্যাকটিস',
        'ACA-BSC-2' => 'বিএসসি নার্সিং ২য় বর্ষ একাডেমিক কোচিং',
        'ACA-PB-1' => 'পোস্ট বেসিক বিএসসি ১ম বর্ষ একাডেমিক সাপোর্ট',
        'ACA-MPH-G' => 'এমপিএইচ / এমএসএন থিসিস ও গবেষণা গাইডেন্স',
        'ACA-MID-1' => 'ডিপ্লোমা ইন মিডওয়াইফারি একাডেমিক কোচিং',
        'SUB-ANP-1' => 'সহজে অ্যানাটমি ও ফিজিওলজি',
        'SUB-PHARM-1' => 'নার্সদের জন্য ফার্মাকোলজি',
        'LIC-MSN-1' => 'মেডিকেল-সার্জিক্যাল নার্সিং রিভিশন',
        'ADM-ENG-1' => 'নার্সিং পরীক্ষার জন্য ইংরেজি',
        'LIC-FREE-1' => 'বিএনএমসি লাইসেন্সিং ফ্রি ওরিয়েন্টেশন ক্লাস',
        'AC-DIP-NSM' => 'ডিপ্লোমা ইন নার্সিং সায়েন্স অ্যান্ড মিডওয়াইফারি ভর্তি',
        'AC-DIP-MW' => 'ডিপ্লোমা ইন মিডওয়াইফারি ভর্তি',
        'AC-BSC' => 'বিএসসি ইন নার্সিং ভর্তি',
        'AC-PB' => 'পোস্ট বেসিক বিএসসি ভর্তি',
        'AC-MSN' => 'এমএসএন ভর্তি',
        'AC-MPH' => 'এমপিএইচ ভর্তি',
        'JC-GOVN' => 'সরকারি নার্স নিয়োগ',
        'JC-GOVM' => 'সরকারি মিডওয়াইফ নিয়োগ',
        'JC-NGO' => 'এনজিও নিয়োগ',
        'JC-PVT' => 'প্রাইভেট হাসপাতাল নিয়োগ',
        'ACA-DIP-NSM' => 'ডিপ্লোমা ইন নার্সিং সায়েন্স অ্যান্ড মিডওয়াইফারি',
        'ACA-DIP-MW' => 'ডিপ্লোমা ইন মিডওয়াইফারি',
        'ACA-BSC' => 'বিএসসি ইন নার্সিং',
        'ACA-PB' => 'পোস্ট বেসিক বিএসসি ইন নার্সিং',
        'ACA-MSN' => 'এমএসএন',
        'ACA-MPH' => 'এমপিএইচ',
        'LC-BNMC-N' => 'বিএনএমসি নার্সিং',
        'LC-BNMC-M' => 'বিএনএমসি মিডওয়াইফারি',
        'LC-NCLEX' => 'NCLEX',
        'LC-PROM' => 'প্রোমেট্রিক',
        'EN-SPOKEN' => 'স্মার্ট স্পোকেন ইংলিশ',
        'EN-WRITE' => 'বেসিক থেকে অ্যাডভান্সড রাইটিং কোর্স',
        'EN-IELTS' => 'IELTS',
        'EN-OET' => 'OET',
    ];

    // Photo for courses that were added without one (only applied when the image is still empty).
    private const PHOTOS = [
        'AC-DIP-MW' => 'sva/banner-study-group', 'AC-BSC' => 'pexels/course-admission',
        'JC-GOVM' => 'pexels/course-gov', 'JC-PVT' => 'pexels/course-ngo',
        'ACA-DIP-NSM' => 'sva/hero-classroom', 'ACA-BSC' => 'sva/study-hall', 'ACA-PB' => 'pexels/course-postbasic',
        'ACA-MSN' => 'pexels/course-mph', 'ACA-MPH' => 'pexels/career-mph',
        'LC-BNMC-M' => 'sva/banner-nursing-books', 'LC-PROM' => 'sva/banner-clinical',
        'EN-SPOKEN' => 'pexels/course-ielts', 'EN-WRITE' => 'sva/study-hall',
        'AC-DIP-NSM' => 'pexels/course-diploma', 'AC-PB' => 'pexels/course-postbasic', 'AC-MSN' => 'pexels/course-mph',
        'AC-MPH' => 'pexels/career-mph', 'JC-GOVN' => 'pexels/course-gov', 'JC-NGO' => 'pexels/course-ngo',
        'ACA-DIP-MW' => 'sva/banner-study-group', 'LC-BNMC-N' => 'pexels/course-bnmc', 'LC-NCLEX' => 'sva/banner-clinical',
        'EN-IELTS' => 'pexels/course-ielts', 'EN-OET' => 'pexels/course-ielts',
    ];

    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            $t->string('title_bn')->nullable()->after('title');
            $t->text('excerpt_bn')->nullable()->after('excerpt');
            $t->string('level', 20)->nullable()->after('mode');
            $t->decimal('duration_months', 4, 1)->nullable()->after('duration');
            $t->foreignId('merged_into_id')->nullable()->after('is_active')->constrained('courses')->nullOnDelete();
            $t->index(['is_active', 'level']);
        });

        foreach (self::TITLES_BN as $code => $title) {
            DB::table('courses')->where('code', $code)->whereNull('title_bn')->update(['title_bn' => $title]);
        }
        foreach (self::PHOTOS as $code => $file) {
            DB::table('courses')->where('code', $code)->where(fn ($q) => $q->whereNull('thumbnail')->orWhere('thumbnail', ''))
                ->update(['thumbnail' => 'uploads/seed/'.$file.'.jpg']);
        }

        DB::table('courses')->select('id', 'code', 'duration')->orderBy('id')->each(function ($c) {
            DB::table('courses')->where('id', $c->id)->update([
                'duration_months' => self::months($c->duration),
                'level' => self::level((string) $c->code),
            ]);
        });

        foreach (self::MERGE as $duplicate => $keeper) {
            $keepId = DB::table('courses')->where('code', $keeper)->value('id');
            if ($keepId) {
                DB::table('courses')->where('code', $duplicate)->where('id', '!=', $keepId)
                    ->update(['is_active' => false, 'merged_into_id' => $keepId]);
            }
        }
    }

    public function down(): void
    {
        DB::table('courses')->whereIn('code', array_keys(self::MERGE))->whereNotNull('merged_into_id')->update(['is_active' => true]);
        Schema::table('courses', function (Blueprint $t) {
            $t->dropIndex(['is_active', 'level']);
            $t->dropConstrainedForeignId('merged_into_id');
            $t->dropColumn(['title_bn', 'excerpt_bn', 'level', 'duration_months']);
        });
    }

    private static function months(?string $text): ?float
    {
        $text = strtolower(trim((string) $text));
        if ($text === '') {
            return null;
        }
        if (str_contains($text, 'year')) {
            return 12;
        }
        if (! preg_match('/(\d+(?:\.\d+)?)\s*(month|week|day|hour|minute)/', $text, $m)) {
            return null;
        }

        return match ($m[2]) {
            'month' => (float) $m[1],
            'week' => round($m[1] / 4.3, 1),
            'day' => round($m[1] / 30, 1),
            default => 0.1,
        };
    }

    private static function level(string $code): string
    {
        return match (true) {
            str_starts_with($code, 'BNMC-LIC'), str_starts_with($code, 'LC-'), in_array($code, ['LIC-NCLEX-1', 'LIC-IELTS-1', 'LIC-OET-1', 'ACA-MPH-G'], true) => 'advanced',
            str_starts_with($code, 'ADM-'), str_starts_with($code, 'AC-'), in_array($code, ['LIC-FREE-1', 'EN-SPOKEN', 'SUB-ANP-1'], true) => 'beginner',
            default => 'intermediate',
        };
    }
};
