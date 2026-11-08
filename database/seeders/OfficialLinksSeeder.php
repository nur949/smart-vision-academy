<?php

namespace Database\Seeders;

use App\Models\OfficialLink;
use Illuminate\Database\Seeder;

/**
 * The Academy's real channels, from the QR codes in the November 2026 brand package. Matched by
 * slug: the four original slugs keep their /go/ address (already printed), only the destination
 * changes. Running it again updates the same rows.
 */
class OfficialLinksSeeder extends Seeder
{
    public function run(): void
    {
        $links = [
            ['facebook', 'Smart Vision Academy', 'facebook', 'Main Facebook page: news, notices and class updates', 'https://www.facebook.com/share/19NYbwPJBs/'],
            ['youtube', 'YouTube channel', 'youtube', 'Recorded classes, exam tips and live sessions', 'https://youtube.com/@smartvisionacademybd'],
            ['whatsapp', 'Office WhatsApp', 'whatsapp', 'Admission, payment and general help', 'https://wa.me/message/BOG2ZX6YXU6VG1'],
            ['coaching-facebook', 'Smart Vision Nursing Coaching', 'facebook', 'Coaching Facebook page: batches, class schedule and results', 'https://www.facebook.com/share/1ZvxJWSuL2/'],
            ['coaching-whatsapp', 'Coaching on WhatsApp', 'whatsapp', 'Coaching admission and course questions: 01335286318', 'https://wa.me/message/BT4PDXXSZIENE1'],
            ['publications-facebook', 'Smart Vision Prokashoni', 'facebook', 'Publications Facebook page: new books and editions', 'https://www.facebook.com/share/1Gs9VGEs2a/'],
            ['publications-whatsapp', 'Book orders on WhatsApp', 'whatsapp', 'Order books with courier delivery across Bangladesh: 01310326682', 'https://wa.me/message/ZSXDM27MOLKWM1'],
            ['facebook-group', 'Facebook group', 'users', 'Study group for nurses and midwives preparing with Smart Vision', 'https://www.facebook.com/groups/661590047998274'],
            ['website', 'Official website', 'globe', 'Courses, books, question bank and exams', url('/')],
        ];

        foreach ($links as $i => [$slug, $name, $icon, $purpose, $url]) {
            OfficialLink::updateOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'purpose' => $purpose, 'url' => $url,
                'sort_order' => $i + 1, 'is_active' => true,
            ]);
        }

        $this->command?->info(count($links).' official links saved.');
    }
}
