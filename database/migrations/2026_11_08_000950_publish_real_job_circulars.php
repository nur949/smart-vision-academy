<?php

use App\Models\JobPost;
use App\Support\Sanitizer;
use Illuminate\Database\Migrations\Migration;

/**
 * Real nursing and midwifery vacancies that were open on 8 Nov 2026, one per jobs
 * section where a verifiable circular existed. Every fact comes from the linked
 * source; nothing is filled in. Sections with no open verified circular on that
 * day (Autonomous, AFNS, International) are left empty on purpose.
 * Staff archive these from Admin > Job listings once they close.
 */
return new class extends Migration
{
    private const CHECKED_ON = '2026-11-08';

    public function up(): void
    {
        foreach ($this->jobs() as $slug => $job) {
            $job['responsibilities'] = Sanitizer::html($job['responsibilities']);

            JobPost::updateOrCreate(['slug' => $slug], $job + [
                'country' => 'Bangladesh',
                'deadline_timezone' => 'Asia/Dhaka',
                'last_checked_on' => self::CHECKED_ON,
                'status' => 'published',
                'is_own' => false,
                'is_featured' => false,
            ]);
        }
    }

    public function down(): void
    {
        JobPost::whereIn('slug', array_keys($this->jobs()))->delete();
    }

    private function jobs(): array
    {
        return [
            'bpsc-niport-nurse-midwife-2026' => [
                'title' => 'Nurse-Midwife (Grade 12), NIPORT',
                'title_bn' => 'নার্স মিডওয়াইফ (গ্রেড-১২), নিপোর্ট',
                'organisation' => 'National Institute of Population Research and Training (NIPORT)',
                'category' => 'government',
                'employment_type' => 'full_time',
                'location' => null,
                'vacancies' => 19,
                'salary_text' => 'গ্রেড-১২: টাকা ২৪,৩০০ থেকে ৫৮,৭০০ (জাতীয় বেতনস্কেল-২০২৬ অনুযায়ী)',
                'qualification' => 'নার্সিং বিষয়ে ডিপ্লোমা এবং বাংলাদেশ নার্সিং কাউন্সিলের রেজিস্ট্রেশন',
                'qualification_detail' => implode("\n", [
                    'কোনো স্বীকৃত নার্সিং ইনস্টিটিউট থেকে নার্সিং বিষয়ে ডিপ্লোমা।',
                    'বাংলাদেশ নার্সিং কাউন্সিল কর্তৃক রেজিস্ট্রেশন প্রাপ্ত।',
                    'বয়সসীমা: ০১.১০.২০২৬ তারিখে সর্বোচ্চ ৩২ বছর।',
                    'প্রার্থীকে বাংলাদেশের নাগরিক হতে হবে।',
                ]),
                'experience_years' => null,
                'experience_text' => 'বিজ্ঞপ্তিতে অভিজ্ঞতা চাওয়া হয়নি',
                'responsibilities' => '<p>বাংলাদেশ সরকারি কর্ম কমিশন (বিপিএসসি) নন-ক্যাডার বিজ্ঞপ্তি নম্বর (৮৩-৯৬)/২০২৬ (সমন্বিত), তারিখ ১৯ অক্টোবর ২০২৬। ক্রমিক নম্বর ৯৬, ইউনিট-০৭: স্বাস্থ্য ও পরিবার কল্যাণ মন্ত্রণালয়ের অধীন স্বাস্থ্য শিক্ষা ও পরিবার কল্যাণ বিভাগের জাতীয় জনসংখ্যা গবেষণা ও প্রশিক্ষণ ইনস্টিটিউটে (নিপোর্ট) নার্স মিডওয়াইফ পদে ১৯টি অস্থায়ী পদ। এটি পুনঃনিয়োগ বিজ্ঞপ্তি।</p><p>পদটি টেকনিক্যাল/প্রফেশনাল ধরনের; নিয়োগ হবে কমিশনের পরীক্ষার মাধ্যমে। বিষয় কোড: ৮২।</p>',
                'benefits' => null,
                'tags' => ['Nurse-Midwife', 'BPSC', 'Grade 12', 'Government'],
                'deadline_date' => '2026-11-30',
                'deadline_time' => '18:00:00',
                'published_on' => '2026-10-19',
                'source_name' => 'Bangladesh Public Service Commission (BPSC), non-cadre circular on the Teletalk application site',
                'source_url' => 'https://bpsc.teletalk.com.bd/ncad/doc/ad_202608.pdf',
                'apply_method' => 'online',
                'apply_url' => 'https://bpsc.teletalk.com.bd/ncad/',
                'apply_instructions' => implode("\n", [
                    'অনলাইনে আবেদন: ০১.১১.২০২৬ দুপুর ১২টা থেকে ৩০.১১.২০২৬ সন্ধ্যা ৬টা পর্যন্ত, bpsc.teletalk.com.bd অথবা www.bpsc.gov.bd থেকে Non-cadre অপশনে গিয়ে BPSC Form-5A পূরণ করুন।',
                    'আবেদন জমার পর পাওয়া User ID দিয়ে টেলিটক প্রি-পেইড নম্বর থেকে SMS-এ পরীক্ষার ফি দিন: গ্রেড-১২ পদের জন্য ১৫০ টাকা; অনগ্রসর নাগরিকদের জন্য ৫০ টাকা।',
                    'User ID প্রাপ্তরা ৩০.১১.২০২৬ সন্ধ্যা ৬টা থেকে পরবর্তী ৭২ ঘণ্টার মধ্যে, অর্থাৎ ০৩.১২.২০২৬ সন্ধ্যা ৬টা পর্যন্ত ফি দিতে পারবেন।',
                    'একাধিক পদে আবেদন করলে প্রতিটি পদের জন্য আলাদা ফি দিতে হবে। আবেদনের আগে বিজ্ঞপ্তি ও Instructions পুরোটা পড়ে নিন।',
                ]),
            ],

            'bmu-super-specialized-hospital-nurse-2026' => [
                'title' => 'Specialized Nurse and General Nurse, BMU Super Specialized Hospital',
                'title_bn' => 'স্পেশালাইজড নার্স ও জেনারেল নার্স, বিএমইউ সুপার স্পেশালাইজড হাসপাতাল',
                'organisation' => 'BMU Super Specialized Hospital Ltd. (Bangladesh Medical University)',
                'category' => 'university',
                'employment_type' => 'contract',
                'location' => 'Shahbag, Dhaka',
                'vacancies' => 600,
                'salary_text' => null,
                'qualification' => 'ডিপ্লোমা ইন নার্সিং সাইন্স অ্যান্ড মিডওয়াইফারি অথবা বিএসসি ইন নার্সিং, বিএনএমসি রেজিস্টার্ড',
                'qualification_detail' => implode("\n", [
                    'স্পেশালাইজড নার্স (আইসিইউ, সিসিইউ, ওটি কমপ্লেক্স, ইমার্জেন্সি, লিভার/কিডনি ট্রান্সপ্ল্যান্ট, ডায়ালাইসিস): ২০০টি পদ।',
                    'জেনারেল নার্স: ৪০০টি পদ; বয়স ১২.১১.২০২৬ তারিখে সর্বোচ্চ ৩৫ বছর।',
                    'উভয় পদে: ডিপ্লোমা ইন নার্সিং সাইন্স অ্যান্ড মিডওয়াইফারি অথবা বিএসসি ইন নার্সিং (বিএসসি অগ্রাধিকার পাবে)। বাংলাদেশ নার্সিং ও মিডওয়াইফারি কাউন্সিল কর্তৃক রেজিস্টার্ড হতে হবে।',
                    'আন্তর্জাতিক হেলথকেয়ার অ্যাক্রেডিটেশন (যেমন JCI, AACI, ACHS) সম্পর্কিত অভিজ্ঞতা থাকলে অগ্রাধিকার।',
                    'একজন প্রার্থী শুধু একটি পদে আবেদন করতে পারবেন।',
                ]),
                'experience_years' => 3,
                'experience_text' => 'জেনারেল নার্স: ন্যূনতম ৩ বছর; স্পেশালাইজড নার্স: ন্যূনতম ৫ বছর (স্বনামধন্য বেসরকারি/কর্পোরেট/সরকারি হাসপাতালের সংশ্লিষ্ট বিভাগে)',
                'responsibilities' => '<p>বাংলাদেশ মেডিক্যাল বিশ্ববিদ্যালয়ের ওয়েবসাইটে প্রকাশিত বিএমইউ সুপার স্পেশালাইজড হাসপাতাল লিমিটেডের নিয়োগ বিজ্ঞপ্তি (স্মারক নং বিএমইউ এসএসএইচএল/২০২৬/০০৯, তারিখ ২৯/১০/২০২৬)। হাসপাতালটি কোম্পানি আইন, ১৯৯৪-এর অধীনে নিবন্ধিত প্রাইভেট কোম্পানি; নিবন্ধিত কার্যালয় শাহবাগ, ঢাকা।</p><p>নার্সিং ও ক্লিনিক্যাল সাপোর্ট অংশে স্পেশালাইজড নার্স ২০০টি ও জেনারেল নার্স ৪০০টি পদ। নিয়োগ সম্পূর্ণ চুক্তিভিত্তিক; চুক্তির মেয়াদ ২ বছর, সন্তোষজনক কর্মদক্ষতায় নবায়নযোগ্য। এই পদগুলোতে লিখিত ও মৌখিক পরীক্ষা হবে।</p>',
                'benefits' => 'বেতন ও অন্যান্য আর্থিক সুবিধা চুক্তি অনুযায়ী (বিজ্ঞপ্তিতে অঙ্ক উল্লেখ নেই)।',
                'tags' => ['Staff Nurse', 'ICU', 'OT', 'Emergency', 'Dialysis', 'BMU'],
                'deadline_date' => '2026-11-13',
                'deadline_time' => null,
                'published_on' => '2026-10-29',
                'source_name' => 'Bangladesh Medical University official website (notice of 31 Oct 2026)',
                'source_url' => 'https://www.bmu.ac.bd/storage/files/BMU%20SSHL-2026-009.pdf',
                'apply_method' => 'online',
                'apply_url' => 'https://ssh.bmu.ac.bd',
                'apply_instructions' => implode("\n", [
                    'অনলাইনে আবেদন: ০১/১১/২০২৬ থেকে ১৩/১১/২০২৬ পর্যন্ত https://ssh.bmu.ac.bd ওয়েবসাইটে।',
                    'পরীক্ষার ফি ১,০০০ টাকা (অফেরতযোগ্য): পূবালী ব্যাংকের যেকোনো অনলাইন শাখায় বিএমইউ সুপার স্পেশালাইজড হাসপাতাল লিমিটেডের অনুকূলে (শাহবাগ এভিনিউ শাখা) বিজ্ঞপ্তিতে দেওয়া হিসাব নম্বরে, ১২/১১/২০২৬ পর্যন্ত ব্যাংকের সময়ের মধ্যে জমা দিন। হিসাব নম্বর বিজ্ঞপ্তি থেকে মিলিয়ে নিন।',
                    'টাকা জমার পরবর্তী কর্মদিবসে ব্যাংকের দেওয়া ব্যাচ ও স্ক্রল নম্বর দিয়ে অনলাইনে আবেদন করা যাবে।',
                    'আপলোড করতে হবে: সদ্য তোলা ছবি (২৪০x২৪০ পিক্সেল), স্বাক্ষর (৩০০x৮০ পিক্সেল), ব্যাংক রশিদের কপি।',
                    'Tracking Number ও Password সংরক্ষণ করুন; এগুলো দিয়ে Admit Card প্রিন্ট করতে হবে।',
                    'মৌখিক পরীক্ষায় সব সনদের মূলকপি ও ৭ সেট ফটোকপি লাগবে; সরকারি/স্বায়ত্তশাসিত প্রতিষ্ঠানে কর্মরতদের যথাযথ কর্তৃপক্ষের অনুমতিপত্র লাগবে।',
                ]),
            ],

            'bangladesh-specialized-hospital-nurse-manager-2026' => [
                'title' => 'Nurse Manager / Junior Nurse Manager (Nursing Services)',
                'title_bn' => 'নার্স ম্যানেজার / জুনিয়র নার্স ম্যানেজার (নার্সিং সার্ভিসেস)',
                'organisation' => 'Bangladesh Specialized Hospital PLC',
                'category' => 'ngo_private',
                'employment_type' => 'full_time',
                'location' => 'Shyamoli, Dhaka',
                'vacancies' => 1,
                'salary_text' => null,
                'qualification' => 'B.Sc. or Diploma in Nursing Science & Midwifery, RNRM',
                'qualification_detail' => implode("\n", [
                    'B.Sc. or Diploma in Nursing Science & Midwifery.',
                    'RNRM (Registered Nurse & Registered Midwife) with 6 years experience.',
                    'Minimum 2 years experience as a Nurse Manager or equivalent post / Nurse In-charge will get preference.',
                    'Extensive clinical skills for the specific unit, ability to lead and motivate others, good communication and proficiency in Microsoft Office.',
                ]),
                'experience_years' => 6,
                'experience_text' => '৬ বছর; নার্স ম্যানেজার বা সমমানের পদে / নার্স ইনচার্জ হিসেবে অন্তত ২ বছর থাকলে অগ্রাধিকার',
                'responsibilities' => '<p>শ্যামলীর বাংলাদেশ স্পেশালাইজড হাসপাতালে নার্সিং স্টাফ ও ইউনিটের কাজ তত্ত্বাবধান: ডিউটি রোস্টার ও প্রতি শিফটে পর্যাপ্ত নার্স নিশ্চিত করা, ইউনিটে রাউন্ড ও নার্সিং কেয়ার পরিকল্পনা, শিফট ইনচার্জদের রিপোর্ট পর্যালোচনা, স্টাফদের পরামর্শ ও মূল্যায়ন, রোগীর রেকর্ড হালনাগাদ রাখা এবং স্টোরের সরঞ্জাম ও সাপ্লাই নিয়মিত যাচাই। কাজটি DCNO ও হেড নার্সের সঙ্গে সমন্বয় করে।</p>',
                'benefits' => implode("\n", [
                    'Provident fund',
                    'Gratuity',
                    'Health benefit',
                    'Festival bonus: 2',
                    'Yearly salary review',
                    'Partially subsidised lunch',
                    'Earned leave encashment and profit incentive',
                ]),
                'tags' => ['Nurse Manager', 'Nursing Supervisor', 'RNRM', 'Private hospital'],
                'deadline_date' => '2026-11-30',
                'deadline_time' => null,
                'published_on' => '2026-11-01',
                'source_name' => 'Bdjobs (advert posted by Bangladesh Specialized Hospital PLC)',
                'source_url' => 'https://bdjobs.com/h/details/1551348',
                'apply_method' => 'online',
                'apply_url' => 'https://bdjobs.com/h/details/1551348',
                'apply_instructions' => implode("\n", [
                    'Bdjobs-এ অনলাইনে আবেদন করুন, অথবা হালনাগাদ সিভি পাঠান: HR & Administration Department, Bangladesh Specialized Hospital, 21 Shyamoli, Mirpur Road, Dhaka-1207, অথবা ইমেইল jobs@bshl.com.bd।',
                    'খামের উপরে বা ইমেইলের subject-এ পদের নাম ও বিভাগ লিখুন।',
                    'শেষ তারিখ: ৩০ নভেম্বর ২০২৬।',
                ]),
            ],

            'fivdb-mnch-midwife-2026' => [
                'title' => 'Midwife, FIVDB MNCH Project',
                'title_bn' => 'মিডওয়াইফ, এফআইভিডিবি এমএনসিএইচ প্রকল্প',
                'organisation' => 'Friends in Village Development Bangladesh (FIVDB)',
                'category' => 'ngo',
                'employment_type' => 'contract',
                'location' => 'Bagerhat, Kishoreganj, Noakhali, Sirajganj',
                'vacancies' => null,
                'salary_text' => 'BDT 35,000 per month, inclusive of all',
                'qualification' => 'Diploma in Midwifery with valid registration and licence as a Diploma Midwife',
                'qualification_detail' => implode("\n", [
                    'Diploma in Midwifery; valid registration and licensure as a Diploma Midwife in Bangladesh.',
                    'Minimum 2 years work experience in midwifery services; experience in government hospitals or facilities gets preference.',
                    'Female candidates only. Age as published: at least 27 years.',
                    'Familiarity with government healthcare policies, programmes and guidelines; local language and basic computer skills (MS Word, Excel, internet).',
                ]),
                'experience_years' => 2,
                'experience_text' => 'ন্যূনতম ২ বছর মিডওয়াইফারি সেবায়',
                'responsibilities' => '<p>বাগেরহাট, নোয়াখালী, কিশোরগঞ্জ ও সিরাজগঞ্জ জেলায় জেলা স্বাস্থ্য ও পরিবার পরিকল্পনা বিভাগের তত্ত্বাবধানে এফআইভিডিবি-র এমএনসিএইচ প্রকল্প; কারিগরি সহায়তা কনসার্ন ওয়ার্ল্ডওয়াইড, অর্থায়ন ইউনিসেফ। প্রকল্পের মেয়াদ ১৫ জুলাই ২০২৭ পর্যন্ত, চাকরি প্রকল্পকাল পর্যন্ত চুক্তিভিত্তিক।</p><p>কাজ: প্রি-কনসেপশন সেবা, এএনসি, পিএনসি, নবজাতকের অত্যাবশ্যকীয় সেবা, প্রজনন ও কিশোর-কিশোরী স্বাস্থ্যসেবা; ঝুঁকিপূর্ণ গর্ভ শনাক্ত করে চিকিৎসকের সঙ্গে যোগাযোগ বা রেফার; বেসিক ইমার্জেন্সি অবস্টেট্রিক ও নিওনেটাল কেয়ার; স্বাভাবিক প্রসব; REMN আউটরিচ সেশন। কর্মস্থল নির্ধারিত জেলার ইউএইচঅ্যান্ডএফডব্লিউসি, উপজেলা স্বাস্থ্য কমপ্লেক্স ইত্যাদি। রিপোর্ট করবেন জেলা টেকনিক্যাল কোঅর্ডিনেটরকে।</p>',
                'benefits' => 'As per the project policy of FIVDB and the budgeted provision of this project.',
                'tags' => ['Midwife', 'MNCH', 'NGO', 'UNICEF'],
                'deadline_date' => '2026-11-17',
                'deadline_time' => null,
                'published_on' => '2026-11-02',
                'source_name' => 'Bdjobs (advert posted by FIVDB)',
                'source_url' => 'https://bdjobs.com/h/details/1551578',
                'apply_method' => 'online',
                'apply_url' => 'https://bdjobs.com/h/details/1551578',
                'apply_instructions' => implode("\n", [
                    'Bdjobs-এ অনলাইনে আবেদন করুন।',
                    'শুধু সংক্ষিপ্ত তালিকাভুক্ত প্রার্থীদের সাক্ষাৎকারের জন্য ডাকা হবে; কোনো তদবির অযোগ্যতা হিসেবে গণ্য হবে।',
                ]),
            ],
        ];
    }
};
