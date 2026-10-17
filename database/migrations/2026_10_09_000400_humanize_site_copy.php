<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;

/**
 * Replaces the first-draft English marketing copy with plain Bangla-first copy.
 * A value is only changed when it still matches the original seeded text, so
 * anything the Academy has already edited in the admin panel is kept.
 */
return new class extends Migration
{
    public const COPY = [
        'hero_kicker' => ['Nursing coaching, exams and publications', 'আপনার প্রস্তুতির সঙ্গী'],
        'hero_title' => ['Prepare smarter for *nursing admission*, licensing and jobs', 'নার্সিং ভর্তি, *BNMC লাইসেন্সিং* আর চাকরির প্রস্তুতি এক জায়গায়'],
        'hero_text' => ['Live and recorded classes, free model tests with merit lists, and books written for Bangladeshi nursing and midwifery exams. All in one place.', 'লাইভ ও রেকর্ড করা ক্লাস, প্রতি সপ্তাহে ফ্রি মডেল টেস্ট আর মেধাতালিকা, পরীক্ষার ধরন মেনে লেখা বই। ঢাকা থেকে চৌষট্টি জেলার শিক্ষার্থীরা আমাদের সাথে পড়ছেন।'],
        'hero_primary_text' => ['Explore courses', 'কোর্সগুলো দেখুন'],
        'hero_secondary_text' => ['Take a free test', 'ফ্রি মডেল টেস্ট দিন'],
        'hero_chip_title' => ['Merit list published', 'আজ রাত ৮টায় লাইভ ক্লাস'],
        'hero_chip_text' => ['BNMC Model Test 05, 1,240 candidates', 'BNMC লাইসেন্সিং ব্যাচ'],
        'cta_title' => ['Your nursing career starts with the right preparation', 'প্রস্তুতি শুরু করুন আজই'],
        'cta_text' => ['Join live classes, practise with free model tests and study from books written for Bangladeshi nursing exams.', 'কোন কোর্স আপনার জন্য ঠিক, বুঝতে না পারলে ফোন দিন। আমাদের ভর্তি টিম খুশি মনে সাহায্য করবে।'],
        'about_mission' => ['Make quality exam preparation affordable and reachable for every nursing and midwifery student in Bangladesh.', 'বাংলাদেশের প্রতিটি নার্সিং ও মিডওয়াইফারি শিক্ষার্থীর কাছে মানসম্মত প্রস্তুতি সাশ্রয়ী দামে পৌঁছে দেওয়া।'],
        'about_vision' => ['A trusted national platform for nursing education, careers, research and publications.', 'নার্সিং শিক্ষা, ক্যারিয়ার, গবেষণা আর প্রকাশনার একটি বিশ্বস্ত জাতীয় প্ল্যাটফর্ম।'],
        'chairman_message' => ["Nursing is a profession of knowledge and compassion. Smart Vision Academy was started so that a student in any district can learn from experienced teachers, practise with real exam patterns and grow into a confident professional.\n\nWe will keep our classes, tests and books honest, updated and affordable.", "নার্সিং জ্ঞান আর মমতার পেশা। স্মার্ট ভিশন একাডেমি শুরু করেছিলাম যাতে যেকোনো জেলার একজন শিক্ষার্থী অভিজ্ঞ শিক্ষকের কাছে শিখতে পারে, আসল পরীক্ষার ধরনে অনুশীলন করতে পারে এবং আত্মবিশ্বাসী পেশাজীবী হয়ে উঠতে পারে।\n\nআমাদের ক্লাস, পরীক্ষা আর বই সবসময় সৎ, হালনাগাদ আর সাশ্রয়ী রাখব, এটাই আমাদের প্রতিশ্রুতি।"],
    ];

    public function up(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            $s = Setting::firstOrNew(['key' => $key]);
            if ($s->value === null || $s->value === '' || trim($s->value) === trim($old)) {
                $s->value = $new;
                $s->save();
            }
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        foreach (self::COPY as $key => [$old, $new]) {
            Setting::where('key', $key)->where('value', $new)->update(['value' => $old]);
        }
        Cache::forget('site_settings');
    }
};
