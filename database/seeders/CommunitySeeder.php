<?php

namespace Database\Seeders;

use App\Models\Webinar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Two sample webinars so the page is not empty on launch. Marked is_sample in
 * the admin; the academy replaces the speaker and link or turns them off.
 * Alumni are not seeded: that page lists real people only.
 */
class CommunitySeeder extends Seeder
{
    public function run(): void
    {
        $saturday = Carbon::now('Asia/Dhaka')->next(Carbon::SATURDAY)->setTime(20, 0);

        $rows = [
            [
                'slug' => 'preparing-for-the-bnmc-licensing-viva',
                'title' => 'Preparing for the BNMC licensing viva',
                'excerpt' => 'What the board usually asks, how to answer clinical questions calmly, and the mistakes that cost marks.',
                'description' => '<p>The licensing viva makes many candidates nervous even when they know the subject. In this one-hour session we go through:</p><ul><li>How the viva board is set up and how long each candidate usually gets</li><li>Common questions from fundamentals, midwifery and community health nursing</li><li>Answering procedure questions step by step, for example catheterisation and IV cannulation</li><li>Documents to carry and how to dress</li></ul><p>Bring your questions. The last 15 minutes are open Q&amp;A.</p>',
                'starts_at' => $saturday,
                'duration_minutes' => 60,
            ],
            [
                'slug' => 'nursing-jobs-in-saudi-arabia-dataflow-and-prometric',
                'title' => 'Nursing jobs in Saudi Arabia: the DataFlow and Prometric process',
                'excerpt' => 'The order of steps from SCFHS registration to the Prometric exam, with real timelines and costs to plan for.',
                'description' => '<p>Many of our students ask where to start for a nursing job in Saudi Arabia. This session walks through the process in order:</p><ol><li>Saudi Commission for Health Specialties (SCFHS) account and eligibility</li><li>DataFlow primary source verification: which documents, and how long it usually takes</li><li>Booking and preparing for the Prometric exam</li><li>Classification, licence and what agencies should and should not charge</li></ol><p>Fees and rules change, so we will point you to the official pages to check before you pay anything.</p>',
                'starts_at' => $saturday->copy()->addWeek(),
                'duration_minutes' => 75,
            ],
        ];

        foreach ($rows as $row) {
            Webinar::firstOrCreate(['slug' => $row['slug']], $row + [
                'registration_open' => true,
                'is_sample' => true,
                'is_active' => true,
            ]);
        }
    }
}
