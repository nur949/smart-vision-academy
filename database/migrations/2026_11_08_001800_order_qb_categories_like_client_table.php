<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Question bank menus follow the client's category table: Admission, Jobs and Recruitment,
 * Academic, Licensing, each with its submenu in table order. Government Nurse and Government
 * Midwife stay one "Nurse & Midwife" item, as decided with the client. Categories are matched
 * by slug, created only when missing, and no paper or paper link is touched.
 */
return new class extends Migration
{
    /** slug => [group, name, name_bn, sort_order]. */
    private const MENU = [
        'adm-diploma-nursing' => ['admission', 'Diploma Nursing', 'ডিপ্লোমা নার্সিং', 0],
        'adm-diploma-midwifery' => ['admission', 'Diploma Midwifery', 'ডিপ্লোমা মিডওয়াইফারি', 1],
        'adm-bsc-nursing' => ['admission', 'B.Sc Nursing', 'বিএসসি নার্সিং', 2],
        'adm-post-basic' => ['admission', 'Post Basic Nursing/Midwifery', 'পোস্ট বেসিক নার্সিং/মিডওয়াইফারি', 3],
        'adm-msn' => ['admission', 'MSN', 'এমএসএন', 4],
        'adm-mph' => ['admission', 'MPH', 'এমপিএইচ', 5],
        'jobs-bcs' => ['jobs', 'BCS', 'বিসিএস', 20],
        'jobs-psc' => ['jobs', 'PSC Non-Cadre', 'পিএসসি নন-ক্যাডার', 21],
        'jobs-govt-nurse' => ['jobs', 'Nurse & Midwife', 'নার্স ও মিডওয়াইফ', 22],
        'jobs-ministry' => ['jobs', 'Ministries and Departments', 'মন্ত্রণালয় ও অধিদপ্তর', 24],
        'jobs-autonomous' => ['jobs', 'Autonomous Organisations', 'স্বায়ত্তশাসিত প্রতিষ্ঠান', 25],
        'jobs-ngo' => ['jobs', 'NGO and Private', 'এনজিও ও বেসরকারি', 26],
        'lic-bnmc-nursing' => ['licensing', 'BNMC Nursing', 'বিএনএমসি নার্সিং', 60],
        'lic-bnmc-midwifery' => ['licensing', 'BNMC Midwifery', 'বিএনএমসি মিডওয়াইফারি', 61],
        'lic-nclex' => ['licensing', 'NCLEX', 'NCLEX', 62],
        'lic-prometric' => ['licensing', 'Prometric', 'Prometric', 63],
    ];

    /** Sort order before this migration, for down(): Nurse & Midwife used to lead the jobs menu. */
    private const PREVIOUS_SORT = ['jobs-govt-nurse' => 20, 'jobs-govt-midwife' => 21, 'jobs-bcs' => 22, 'jobs-psc' => 23];

    /** Academic submenu items are the programmes, which already exist; only their place is kept. */
    private const CACHES = ['qb.hub.overview.v2', 'qb.hub.overview.v3', 'qb.hub.overview.v4', 'qb.hub.overview.v5'];

    public function up(): void
    {
        foreach (self::MENU as $slug => [$group, $name, $nameBn, $sort]) {
            $row = DB::table('qb_categories')->where('slug', $slug)->first();
            if ($row) {
                DB::table('qb_categories')->where('id', $row->id)->update(['sort_order' => $sort, 'updated_at' => now()]);
                continue;
            }
            DB::table('qb_categories')->insert([
                'parent_id' => null, 'group' => $group, 'name' => $name, 'name_bn' => $nameBn, 'slug' => $slug,
                'sort_order' => $sort, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // The retired Government Midwife item (merged into Nurse & Midwife) sits right after it.
        DB::table('qb_categories')->where('slug', 'jobs-govt-midwife')->update(['sort_order' => 23]);
        $this->forgetCaches();
    }

    public function down(): void
    {
        // Categories are never deleted here: papers may have been filed under one since.
        foreach (self::PREVIOUS_SORT as $slug => $sort) {
            DB::table('qb_categories')->where('slug', $slug)->update(['sort_order' => $sort]);
        }
        $this->forgetCaches();
    }

    private function forgetCaches(): void
    {
        foreach (self::CACHES as $key) {
            Cache::forget($key);
        }
    }
};
