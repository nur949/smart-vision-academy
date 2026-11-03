<?php

namespace Database\Seeders;

use App\Models\CvResource;
use App\Models\JobPost;
use Illuminate\Database\Seeder;

/**
 * Jobs & Recruitment starter content. Templates are the Academy's own files with
 * placeholders only. No vacancy is published: the two example listings are drafts
 * that show the admin how a verified listing is filled in. Safe to run again.
 */
class JobsSeeder extends Seeder
{
    public function run(): void
    {
        $own = [
            ['bd_cv', 'bangladesh-cv-nurses', 'Bangladesh CV for Nurses and Midwives', 'নার্স ও মিডওয়াইফদের জন্য বাংলাদেশি সিভি', 'The format most government, autonomous and private employers in Bangladesh expect: registration, education table, experience, personal information and declaration.', 'Government, autonomous, NGO and private hospital jobs in Bangladesh', 'English', 'Simple one-column layout with plain headings and tables only where Bangladeshi forms expect them.', "Replace every [bracketed] line with your own true details.\nKeep it to two pages.\nWrite the career objective again for each job.\nAdd personal information only as far as the circular asks."],
            ['intl_cv', 'international-resume-nurses', 'International Resume for Nurses', 'নার্সদের জন্য আন্তর্জাতিক রিজিউম', 'A skills-first resume for jobs abroad: licences, clinical experience with numbers, English test and certifications.', 'Jobs in the Middle East, UK, USA, Australia and other countries; check each employer\'s own instructions', 'English', 'Simple one-column layout with standard headings, easy for applicant tracking systems to read. This helps, but no layout is guaranteed to pass every system.', "Match the words in the job advert, truthfully.\nList licences and exam status near the top.\nLeave out photo, date of birth, religion and marital status unless the employer asks.\nSave as PDF unless Word is requested."],
            ['academic_cv', 'academic-cv', 'Academic CV (Teaching, Research, Higher Study)', 'একাডেমিক সিভি (শিক্ষকতা, গবেষণা, উচ্চশিক্ষা)', 'For instructor and lecturer posts, research jobs, MPH/MSN admission and scholarships.', 'Nursing instructor and lecturer posts, research jobs, higher study and scholarships', 'English', 'Simple one-column layout; length grows with your publications and teaching.', "Put education and teaching first for teaching posts, research first for research jobs.\nList only published or accepted work and mark which.\nAsk referees before you list them."],
            ['cover_letter', 'cover-letter', 'Cover Letter for a Nursing Job', 'নার্সিং চাকরির কভার লেটার', 'A one-page letter that shows you meet the eligibility and why you want this post.', 'Any job where the circular asks for a cover letter or forwarding letter', 'English', 'Standard business letter, one page.', "Quote the circular reference and date in the subject.\nUse one example from your work that matches the job.\nSign it if you send it on paper."],
            ['application_email', 'application-email', 'Application Email', 'আবেদনের ইমেইল', 'A short email to send your CV and documents when the circular asks you to apply by email.', 'Email applications to employers and recruiters', 'English', 'Plain text email; attachments as PDF.', "Use the subject line format the circular gives, if any.\nName files clearly, for example Name_CV.pdf.\nSend only the documents asked for."],
            ['supporting_statement', 'supporting-statement', 'Supporting Statement', 'সাপোর্টিং স্টেটমেন্ট', 'Answers the person specification point by point, as UK and some international employers ask.', 'NHS and other jobs that ask for a supporting statement or personal statement', 'English', 'Headings follow the advert\'s person specification.', "Use the criteria in the advert as headings, in order.\nGive one real example for each.\nKeep within the word limit."],
            ['checklist', 'application-checklist', 'Job Application Checklist', 'চাকরির আবেদনের চেকলিস্ট', 'Eligibility, documents and follow-up steps to tick before and after you apply.', 'Any government or private job application', 'English', 'Printable one-page checklist.', 'Print it or keep it open while you apply.'],
        ];
        foreach ($own as $i => [$group, $slug, $title, $titleBn, $desc, $use, $lang, $layout, $how]) {
            CvResource::updateOrCreate(['slug' => $slug], [
                'group' => $group, 'title' => $title, 'title_bn' => $titleBn, 'description' => $desc,
                'intended_use' => $use, 'language' => $lang, 'layout_note' => $layout, 'instructions' => $how,
                'preview_image' => "uploads/seed/cv/$slug.jpg", 'word_file' => "uploads/seed/cv/$slug.docx", 'pdf_file' => "uploads/seed/cv/$slug.pdf",
                'sort_order' => $i, 'is_active' => true,
            ]);
        }

        // Outside websites: link out only, cost as published by the site; checked dates only where the site answered.
        $sites = [
            ['teletalk-all-jobs', 'Teletalk All Jobs (government applications)', 'টেলিটক অল জবস (সরকারি আবেদন)', 'Where most Bangladesh government job applications and admit cards are handled.', 'http://alljobs.teletalk.com.bd/', 'free', true],
            ['bnmc-website', 'Bangladesh Nursing and Midwifery Council', 'বাংলাদেশ নার্সিং অ্যান্ড মিডওয়াইফারি কাউন্সিল', 'Registration, licensing exam notices and verification.', 'https://bnmc.gov.bd/', 'free', false],
            ['dgnm-website', 'Directorate General of Nursing and Midwifery', 'নার্সিং ও মিডওয়াইফারি অধিদপ্তর', 'Government notices, recruitment and posting information for nurses and midwives.', 'https://dgnm.gov.bd/', 'free', false],
            ['bdjobs', 'Bdjobs', 'বিডিজবস', 'Private and NGO job listings in Bangladesh; free to search and apply, with optional paid services.', 'https://www.bdjobs.com/', 'free_and_paid', true],
            ['nhs-jobs', 'NHS Jobs (UK)', 'এনএইচএস জবস (যুক্তরাজ্য)', 'Official job site of the UK National Health Service.', 'https://www.jobs.nhs.uk/', 'free', true],
            ['reliefweb-jobs', 'ReliefWeb Jobs', 'রিলিফওয়েব জবস', 'Humanitarian and development jobs, including health programme roles.', 'https://reliefweb.int/jobs', 'free', true],
            ['europass-cv', 'Europass CV builder', 'ইউরোপাস সিভি বিল্ডার', 'The European Union\'s free online CV editor.', 'https://europa.eu/europass/en/create-europass-cv', 'free', true],
            ['canva-resumes', 'Canva resume templates', 'ক্যানভা রিজিউম টেমপ্লেট', 'Design-led resume templates; many are free, some need a paid plan. Plain layouts suit applicant tracking systems better.', 'https://www.canva.com/resumes/templates/', 'free_and_paid', false],
        ];
        foreach ($sites as $i => [$slug, $title, $titleBn, $desc, $url, $cost, $checked]) {
            CvResource::updateOrCreate(['slug' => $slug], [
                'group' => 'website', 'title' => $title, 'title_bn' => $titleBn, 'description' => $desc,
                'external_url' => $url, 'cost' => $cost, 'last_checked_on' => $checked ? '2026-11-03' : null,
                'sort_order' => 100 + $i, 'is_active' => true,
            ]);
        }

        // Packages for when the admin turns on paid posting; prices are starting points to edit in admin.
        foreach ([
            ['Single job post', 'একটি জব পোস্ট', 'One job, live for its full deadline.', 500, 1, 0, 30],
            ['Starter pack', 'স্টার্টার প্যাক', 'Five jobs and one featured post for a recruitment season.', 2000, 5, 1, 90],
            ['Hospital pack', 'হসপিটাল প্যাক', 'Ten jobs and three featured posts for hospitals that hire all year.', 3500, 10, 3, 180],
        ] as $i => [$name, $nameBn, $desc, $price, $posts, $featured, $days]) {
            \App\Models\EmployerPackage::firstOrCreate(['name' => $name], [
                'name_bn' => $nameBn, 'description' => $desc, 'price' => $price, 'post_credits' => $posts,
                'featured_credits' => $featured, 'validity_days' => $days, 'sort_order' => $i, 'is_active' => true,
            ]);
        }

        // Two drafts that show the admin the fields of a verified listing. Not visible to visitors.
        JobPost::firstOrCreate(['slug' => 'example-government-staff-nurse-listing'], [
            'title' => 'Example draft: Senior Staff Nurse (replace with a verified circular)',
            'organisation' => '[Employer from the circular]', 'category' => 'government', 'employment_type' => 'full_time',
            'location' => '[District]', 'country' => 'Bangladesh',
            'qualification' => '[Qualification exactly as stated in the circular]',
            'qualification_detail' => "[Copy the eligibility points in your own words]\n[Registration requirement]\n[Age limit and the date it is counted on]",
            'responsibilities' => '<p>[Short verified summary of the role.]</p>',
            'apply_method' => 'online', 'apply_url' => 'http://alljobs.teletalk.com.bd/',
            'apply_instructions' => '[Application steps and fee as given in the circular]',
            'source_name' => '[Employer official website]', 'deadline_timezone' => 'Asia/Dhaka', 'status' => 'draft',
        ]);
        JobPost::firstOrCreate(['slug' => 'example-smart-vision-instructor-vacancy'], [
            'title' => 'Example draft: Nursing Instructor (part time), Smart Vision Academy',
            'organisation' => 'Smart Vision Academy', 'category' => 'ngo_private', 'employment_type' => 'part_time',
            'location' => 'Dhaka', 'country' => 'Bangladesh',
            'qualification' => '[For example: BSc in Nursing with BNMC registration]',
            'responsibilities' => '<p>[Classes, batches and hours for this post.]</p>',
            'apply_method' => 'own', 'is_own' => true, 'source_name' => 'Smart Vision Academy',
            'deadline_timezone' => 'Asia/Dhaka', 'status' => 'draft',
        ]);
    }
}
