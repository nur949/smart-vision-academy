<?php

namespace Database\Seeders;

use App\Models\AbroadGuide;
use App\Models\BlogPost;
use App\Models\Course;
use App\Models\SalaryScale;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Starter content for the content module: six study articles, government
 * nursing pay grades (National Pay Scale 2015) and country guides for nurses
 * going abroad. Idempotent: rows are matched on slug or title.
 * Exam dates and government notices are not seeded on purpose; they must come
 * from official circulars.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->posts();
        $this->salaries();
        $this->guides();
    }

    protected function posts(): void
    {
        foreach (require __DIR__.'/content/blog-posts.php' as $i => $p) {
            BlogPost::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'],
                'category' => $p['category'],
                'excerpt' => $p['excerpt'],
                'body' => $p['body'],
                'tags' => $p['tags'],
                'published_at' => Carbon::parse($p['date'], 'Asia/Dhaka'),
                'is_featured' => $i === 0,
                'is_active' => true,
                'sort_order' => $i,
            ]);
        }
    }

    protected function salaries(): void
    {
        $rows = [
            ['Senior Staff Nurse', 'সিনিয়র স্টাফ নার্স', 'Grade 10', 16000, 38640],
            ['Midwife', 'মিডওয়াইফ', 'Grade 10', 16000, 38640],
            ['Nursing Supervisor', 'নার্সিং সুপারভাইজার', 'Grade 9', 22000, 53060],
        ];
        foreach ($rows as $i => [$title, $bn, $grade, $min, $max]) {
            SalaryScale::updateOrCreate(['title' => $title, 'sector' => 'govt'], [
                'title_bn' => $bn,
                'grade' => $grade,
                'basic_min' => $min,
                'basic_max' => $max,
                'scale_reference' => 'National Pay Scale 2015',
                'notes' => 'Check the latest gazette.',
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }
    }

    protected function guides(): void
    {
        foreach (require __DIR__.'/content/abroad-guides.php' as $i => $g) {
            $courses = $g['course_codes'];
            unset($g['course_codes']);
            $guide = AbroadGuide::updateOrCreate(['slug' => $g['slug']], $g + ['sort_order' => $i, 'is_active' => true]);
            $guide->courses()->sync(Course::whereIn('code', $courses)->pluck('id'));
        }
    }
}
