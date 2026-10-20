<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\CareerPost;
use App\Models\ConsultancyService;
use App\Models\NewsPost;
use App\Models\OfficialLink;
use App\Models\Resource;
use App\Models\Training;
use Illuminate\Database\Seeder;

/**
 * Career & Research, Professional Training and More pages demo content
 * (Oct 2026 feedback). Staging only: the Academy replaces services, dates,
 * fees, trainers and links with verified details. Idempotent.
 */
class CareerTrainingSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['career-guidance', 'career', 'Career Guidance', 'compass', 'Nursing and midwifery career pathways, CV and cover letter review, interview preparation and career planning.',
                'Diploma and B.Sc nurses and midwives planning their next career step, in Bangladesh or abroad.',
                ['One-to-one career planning session', 'CV and cover letter review with written comments', 'Mock interview with feedback', 'Job search and application checklist'],
                ['Submit an enquiry', 'We confirm a session time', 'Guidance session (online or campus)', 'Written follow-up notes'],
                'Career adviser, Smart Vision Academy', 'Fees depend on the support chosen. A first short consultation is free.'],
            ['higher-education', 'higher_education', 'Higher Education', 'graduation', 'Post Basic, MSN, MPH, Masters and PhD pathways; scholarship search and application guidance.',
                'Nurses and midwives applying for Post Basic, MSN, MPH, Masters or PhD programmes.',
                ['Programme and university shortlisting', 'Scholarship search and eligibility check', 'Statement of purpose review', 'Application timeline planning'],
                ['Submit an enquiry', 'Review of your qualifications', 'Guidance session', 'Document review rounds'],
                'Higher education adviser', 'Arranged per service. We do not charge university application fees.'],
            ['research-consultancy', 'research', 'Research and Consultancy', 'microscope', 'Topic and proposal guidance, methodology, literature review, analysis support and manuscript review.',
                'Students and practising nurses working on a thesis, proposal or manuscript.',
                ['Topic and research question refinement', 'Proposal and methodology review', 'Literature review guidance', 'Data analysis support (Excel/SPSS)', 'Manuscript review before submission'],
                ['Submit an enquiry', 'Scope and timeline agreed', 'Review and guidance sessions', 'Final feedback'],
                'Research consultant', 'Quoted after the scope is agreed.'],
        ];
        foreach ($services as $i => [$slug, $group, $title, $icon, $excerpt, $audience, $support, $process, $role, $fees]) {
            ConsultancyService::updateOrCreate(['slug' => $slug], [
                'group' => $group, 'title' => $title, 'icon' => $icon, 'excerpt' => $excerpt, 'audience' => $audience,
                'body' => '<p>'.$excerpt.'</p><p>Support is advisory, teaching and review based. We do not promise admission, employment or publication.</p>',
                'support' => $support, 'process' => $process, 'mentor_name' => 'Smart Vision adviser panel', 'mentor_role' => $role,
                'mentor_bio' => 'Experienced nursing educators and researchers. Named profiles are added after credentials are verified.',
                'fees_note' => $fees, 'faqs' => [
                    ['label' => 'Do I need to log in to ask?', 'value' => 'No. Submit the enquiry form; we reply by phone or email.'],
                    ['label' => 'Is my preferred time confirmed?', 'value' => 'It is a request until our team confirms the appointment.'],
                ], 'sort_order' => $i, 'is_active' => true,
            ]);
        }
        $research = ConsultancyService::where('slug', 'research-consultancy')->value('id');
        $higher = ConsultancyService::where('slug', 'higher-education')->value('id');
        $career = ConsultancyService::where('slug', 'career-guidance')->value('id');

        CareerPost::where('type', 'scholarship')->update(['country' => 'Multiple countries', 'study_level' => 'Masters', 'funding_type' => 'Full or partial', 'consultancy_service_id' => $higher]);
        CareerPost::whereIn('type', ['pathway'])->update(['consultancy_service_id' => $higher]);
        CareerPost::whereIn('type', ['cv', 'guide', 'opportunity'])->update(['consultancy_service_id' => $career]);
        CareerPost::query()->update(['author' => 'Smart Vision academic team', 'reviewer' => 'Senior nursing educator', 'sources' => "Bangladesh Nursing and Midwifery Council (bnmc.gov.bd)\nOfficial university admission notices"]);
        CareerPost::updateOrCreate(['slug' => 'writing-a-nursing-research-proposal'], [
            'type' => 'research', 'title' => 'Writing a nursing research proposal: a practical outline',
            'excerpt' => 'The sections every proposal needs, common mistakes and how to frame a researchable question.',
            'body' => '<h3>Core sections</h3><ol><li>Background and problem statement</li><li>Objectives and research questions</li><li>Methodology and sampling</li><li>Ethics</li><li>Analysis plan</li><li>Timeline and budget</li></ol>',
            'author' => 'Research consultant', 'reviewer' => 'Senior nursing educator', 'sources' => "WHO research ethics guidance\nUniversity proposal templates",
            'consultancy_service_id' => $research, 'is_active' => true, 'sort_order' => 10,
        ]);

        $tr = [
            'infection-prevention-and-control-for-nurses' => ['clinical', 12, 'Nurses, midwives and infection control link staff.', [['label' => 'Hand hygiene and standard precautions', 'value' => 'WHO five moments, glove use'], ['label' => 'PPE selection and use', 'value' => 'Donning and doffing practice'], ['label' => 'Waste and outbreak response', 'value' => 'Segregation, reporting']]],
            'research-proposal-writing-workshop' => ['research', 8, 'B.Sc, Post Basic and MPH students and practising nurses.', [['label' => 'Framing the question', 'value' => 'PICO and objectives'], ['label' => 'Methodology', 'value' => 'Design, sampling, tools'], ['label' => 'Analysis and timeline', 'value' => 'Plan, budget, ethics']]],
        ];
        foreach ($tr as $slug => [$cat, $hours, $audience, $modules]) {
            Training::where('slug', $slug)->update([
                'category' => $cat, 'duration_hours' => $hours, 'audience' => $audience, 'modules' => $modules,
                'provider' => 'Smart Vision Academy', 'practical' => 'Hands-on group activities with trainer feedback.',
                'assessment' => 'Short end-of-course assessment.', 'certificate_note' => 'Certificate of participation for participants who attend all sessions.',
                'cancellation_terms' => 'Full refund if cancelled 3 days before start. Batch may move if minimum numbers are not met.',
                'faqs' => [['label' => 'Is this accredited?', 'value' => 'This is a certificate of participation from Smart Vision Academy. Accreditation is stated only when verified.']],
            ]);
        }
        Training::updateOrCreate(['slug' => 'basic-life-support-bls'], [
            'title' => 'Basic Life Support (BLS)', 'category' => 'clinical', 'status' => 'coming_soon', 'mode' => 'offline', 'fee' => 0,
            'excerpt' => 'Adult CPR, AED use and choking relief. Dates are announced once the provider and instructors are confirmed.',
            'description' => '<p>Express interest and we will contact you when a batch is confirmed.</p>', 'is_active' => true,
            'audience' => 'Nurses, midwives and health professionals.',
        ]);
        Training::updateOrCreate(['slug' => 'excel-for-nurses'], [
            'title' => 'Excel for Nurses: records and simple analysis', 'category' => 'digital', 'status' => 'coming_soon', 'mode' => 'online', 'fee' => 0,
            'excerpt' => 'Spreadsheets for ward records, rosters and basic data summaries.', 'is_active' => true,
        ]);

        $news = [
            ['academy-orientation-november-2026', 'news', 'November batch orientation held', 'New coaching batches started with an orientation for students and guardians.', null, null],
            ['bnmc-preparation-vlog-01', 'video', 'BNMC preparation: how to plan your last 30 days', 'A short vlog with a study plan for the licensing exam.', null, 'https://www.youtube.com/'],
            ['career-fair-2026', 'event', 'Nursing career and higher education seminar', 'Guidance on Post Basic, MPH, MSN and scholarships.', now()->addDays(25)->setTime(15, 0), null],
            ['free-health-camp-2026', 'social', 'Free health awareness camp', 'Students joined a community health awareness programme.', null, null],
        ];
        foreach ($news as [$slug, $type, $title, $excerpt, $eventAt, $video]) {
            NewsPost::updateOrCreate(['slug' => $slug], [
                'type' => $type, 'title' => $title, 'excerpt' => $excerpt, 'body' => '<p>'.$excerpt.'</p>', 'video_url' => $video,
                'event_at' => $eventAt, 'venue' => $eventAt ? 'Smart Vision Academy, Dhanmondi' : null,
                'published_at' => now()->subDays(3), 'is_active' => true, 'is_featured' => $type === 'event',
            ]);
        }

        foreach ([
            ['facebook', 'Facebook page', 'facebook', 'News, notices and class updates', 'https://www.facebook.com/'],
            ['youtube', 'YouTube channel', 'youtube', 'Recorded classes and vlogs', 'https://www.youtube.com/'],
            ['whatsapp', 'WhatsApp help line', 'whatsapp', 'Admission and support chat', 'https://wa.me/8801711000000'],
            ['website', 'Official website', 'globe', 'Courses, books and question bank', url('/')],
        ] as $i => [$slug, $name, $icon, $purpose, $link]) {
            OfficialLink::updateOrCreate(['slug' => $slug], ['name' => $name, 'icon' => $icon, 'purpose' => $purpose, 'url' => $link, 'sort_order' => $i, 'is_active' => true]);
        }

        Branch::query()->each(fn ($b) => $b->update([
            'email' => 'info@smartvisionacademy.com', 'hours' => 'Sat to Thu, 9:00 AM to 8:00 PM',
            'map_url' => 'https://maps.google.com/?q='.urlencode($b->address ?: $b->name.' Dhaka'),
        ]));

        $purpose = ['syllabus' => 'licensing', 'routine' => 'academic', 'cv' => 'career', 'model_test' => 'licensing', 'sample_chapter' => 'jobs', 'supplement' => 'jobs', 'pdf' => 'admission'];
        foreach ($purpose as $type => $p) {
            Resource::where('type', $type)->whereNull('purpose')->update(['purpose' => $p]);
        }
        Resource::whereNotNull('file')->whereNull('page_count')->update(['page_count' => 12, 'file_size' => '1.2 MB']);
    }
}
