<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * The client's brand package (November 2026): logo, favicon, banners, contact details, the links
 * behind their printed QR codes, leadership photos and the latest book covers. Safe to run again:
 * it only writes these keys and records, matched by name.
 */
class BrandAssetsSeeder extends Seeder
{
    private const DIR = 'uploads/seed/brand-sva';

    public function run(): void
    {
        $settings = [
            'logo' => self::DIR.'/logo.png',
            'logo_light' => self::DIR.'/logo-light.png',
            'logo_icon' => self::DIR.'/logo-icon.png',
            'site_tagline' => 'We are committed to build smart nurses & midwives',
            'phone' => '01335-286318',
            'phone_2' => '01310-326682',
            'whatsapp' => '8801310326682',
            'address' => 'নাজিমুদ্দিন রোড, চানখারপুল, ঢাকা',
            'facebook' => 'https://www.facebook.com/share/19NYbwPJBs/',
            'facebook_coaching' => 'https://www.facebook.com/share/1ZvxJWSuL2/',
            'facebook_publications' => 'https://www.facebook.com/share/1Gs9VGEs2a/',
            'facebook_group' => 'https://www.facebook.com/groups/661590047998274',
            'youtube' => 'https://youtube.com/@smartvisionacademybd',
            'whatsapp_coaching_link' => 'https://wa.me/message/BT4PDXXSZIENE1',
            'whatsapp_publications_link' => 'https://wa.me/message/ZSXDM27MOLKWM1',
            'whatsapp_admin_link' => 'https://wa.me/message/BOG2ZX6YXU6VG1',
            'publications_logo' => self::DIR.'/publications-logo.webp',
            'about_banner' => self::DIR.'/banner-academy.webp',
            'coaching_banner' => self::DIR.'/banner-coaching.webp',
            'publications_banner' => self::DIR.'/banner-publications.webp',
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('site_settings');

        $leaders = [
            ['Md. Abu Taher', 'Chairman', 'team-chairman', 1, ['Chairman']],
            ['Abdur Rahman', 'Head of Operations', 'team-operations', 2, []],
            ['Mostafizur Rahman Sabuz', 'Project Coordinator', 'team-coordinator', 3, []],
        ];
        foreach ($leaders as [$name, $role, $photo, $order, $oldNames]) {
            // The seeded "Chairman" placeholder becomes the real chairman instead of a second card.
            $member = TeamMember::whereIn('name', array_merge([$name], $oldNames))->where('group', 'leadership')->first() ?? new TeamMember;
            $member->forceFill([
                'name' => $name, 'designation' => $role, 'group' => 'leadership', 'photo' => self::DIR."/{$photo}.webp",
                'sort_order' => $order, 'is_active' => true, 'show_profile' => false,
            ])->save();
        }

        // New covers arrive as drafts: the office adds the price and stock, then switches them on.
        $jobBooks = Category::where('slug', 'pub-job')->value('id');
        $books = [
            ['Smart Vision সিনিয়র স্টাফ নার্স ও মিডওয়াইফ নিয়োগ ডাইজেস্ট (প্রিলিমিনারি)', 'smart-vision-recruitment-digest-8th', '8th Edition, Re-print August 2026', 'book-digest-8th'],
            ['Smart Vision নার্স ও মিডওয়াইফ লিখিত নিয়োগ বুলেটিন ও সাজেশন', 'smart-vision-written-bulletin-suggestion', '4th Edition, Re-print August 2026', 'book-written-bulletin'],
            ['Smart Vision Senior Staff Nurse & Midwife নিয়োগ ডাইজেস্ট, Volume 1', 'smart-vision-master-edition-vol-1', '9th Edition, Master Edition (coming)', 'book-master-vol1'],
            ['Smart Vision প্রশ্নব্যাংক, ব্যাখ্যাসহ সমাধান ও মডেল টেস্ট, Volume 2', 'smart-vision-master-edition-vol-2', '9th Edition, Master Edition (coming)', 'book-master-vol2'],
        ];
        foreach ($books as $i => [$title, $slug, $edition, $cover]) {
            $book = Book::firstOrNew(['slug' => $slug]);
            $book->forceFill([
                'title' => $title, 'edition' => $edition, 'cover' => self::DIR."/{$cover}.webp", 'author' => 'Smart Vision Publications',
            ]);
            if (! $book->exists) {
                $book->forceFill(['category_id' => $jobBooks, 'price' => 0, 'stock' => 0, 'is_active' => false, 'sort_order' => $i + 1, 'language' => 'bn']);
            }
            $book->save();
        }

        $this->command?->info('Brand settings, '.count($leaders).' leaders and '.count($books).' book covers updated.');
    }
}
