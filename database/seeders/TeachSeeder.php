<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\TeacherPayout;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Sample announcements and one payout row for the demo instructor. Safe to run again. */
class TeachSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('role', 'instructor')->where('name', 'Md. Rafiqul Islam')->first();
        if (! $teacher) {
            return;
        }

        $course = Course::where('instructor_id', $teacher->id)->orderBy('id')->first();
        if ($course) {
            $notes = [
                ['Friday class moved to 8 PM', 'This Friday the live class starts at 8 PM instead of 7 PM because of the hospital duty roster. The Zoom link stays the same. The recording will be up by Saturday noon.', 3],
                ['Model test 4 this Sunday', 'Model test 4 opens on Sunday at 9 AM and closes at 11 PM. It covers Fundamentals of Nursing and Medical Surgical Nursing, 100 MCQ in 60 minutes with 0.25 negative marking. Revise lectures 9 to 14 before you sit.', 1],
            ];
            foreach ($notes as [$title, $body, $daysAgo]) {
                CourseAnnouncement::updateOrCreate(
                    ['course_id' => $course->id, 'title' => $title],
                    ['user_id' => $teacher->id, 'batch_id' => null, 'body' => $body, 'published_at' => now()->subDays($daysAgo)->setTime(18, 30)],
                );
            }
        }

        TeacherPayout::updateOrCreate(
            ['user_id' => $teacher->id, 'month' => now()->subMonth()->startOfMonth()->toDateString()],
            ['amount' => 18000, 'basis' => '12 live classes at Tk 1,500 each', 'status' => 'paid', 'paid_at' => now()->startOfMonth()->addDays(4)->setTime(15, 0), 'method' => 'bkash', 'reference' => 'BK7F3K9Q2L'],
        );
    }
}
