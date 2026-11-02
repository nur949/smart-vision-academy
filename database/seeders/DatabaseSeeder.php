<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Batch;
use App\Models\Book;
use App\Models\CareerPost;
use App\Models\Category;
use App\Models\ConsultancyService;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Faq;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notice;
use App\Models\Page;
use App\Models\PaymentMethod;
use App\Models\Programme;
use App\Models\QrCode;
use App\Models\Question;
use App\Models\Resource;
use App\Models\Setting;
use App\Models\Stat;
use App\Models\StockMovement;
use App\Models\Subject;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Training;
use App\Models\User;
use App\Support\Numbering;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Realistic starter content so every workflow can be demonstrated on staging.
 * Replace with the Academy's approved content before launch.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        [$admin, $staff] = $this->users();
        $tax = $this->taxonomy();
        $this->paymentMethods();
        $courses = $this->courses($tax, $staff['instructor']);
        $questions = $this->questions($tax['subjects']);
        $exams = $this->exams($questions, $courses, $admin);
        $books = $this->books($tax, $courses);
        $this->resources($books, $courses, $exams);
        $this->content($courses);
        $this->demoStudent($courses, $books);
        $this->images();
        $this->call(CatalogExpansionSeeder::class);
        $wide = include database_path('migrations/2026_10_09_000500_expand_catalog_all_subjects.php');
        $wide::seedSlides();
        $logos = include database_path('migrations/2026_10_09_000600_payment_method_logos.php');
        $logos::fill();
        $official = include database_path('migrations/2026_10_24_000100_official_payment_logos.php');
        $official::fill();
        $reviews = include database_path('migrations/2026_10_09_000700_more_sample_testimonials.php');
        $reviews::add();
        $partners = include database_path('migrations/2026_10_09_000800_create_partners_table.php');
        $partners::seed();
        $brand = include database_path('migrations/2026_10_09_000900_set_brand_logo.php');
        $brand::apply();
        $english = include database_path('migrations/2026_10_09_001100_english_site_copy.php');
        $english::apply();
        $v2cats = include database_path('migrations/2026_10_10_000100_locale_and_brief_categories.php');
        $v2cats::apply();
        $v2copy = include database_path('migrations/2026_10_10_000200_brief_home_copy.php');
        $v2copy::apply();
        $mcq = include database_path('migrations/2026_10_10_000400_practice_tracks_and_mcq_bank.php');
        $mcq::seed();
        $shop = include database_path('migrations/2026_10_10_000500_shop_categories_and_course_books.php');
        $shop::apply();
        $hero = include database_path('migrations/2026_10_10_000600_hero_card_slides.php');
        $hero::apply();
        $title3 = include database_path('migrations/2026_10_10_000700_hero_title_v3.php');
        $title3::apply();
        $ssl = include database_path('migrations/2026_10_10_000800_sslcommerz_online_payments.php');
        $ssl::seed();
        // The five coaching categories' named courses from the Oct 2026 feedback.
        $this->call(CoachingCatalogSeeder::class);
        // Branches (campuses) + spread existing batches/enrollments/students across them.
        $this->call(BranchSeeder::class);
        // Publications: representative books across the five book categories.
        $this->call(BooksCatalogSeeder::class);
        $this->call(BookFacetsSeeder::class);
        // Question Bank & Practice: categories, institutions, posts, papers, model tests.
        $this->call(QuestionBankSeeder::class);
        // Career & Research, Training and More pages.
        $this->call(CareerTrainingSeeder::class);
    }

    /**
     * The Academy's own photos live in public/uploads/seed/sva; the rest are
     * demo photos from Pexels (free licence) in public/uploads/seed/pexels.
     */
    public function images(): void
    {
        $img = fn (string $n) => 'uploads/seed/pexels/'.$n.'.jpg';
        Setting::updateOrCreate(['key' => 'og_image'], ['value' => $img('og')]);
        foreach (['hero_image' => 'hero-classroom', 'hero_image_2' => 'study-hall', 'about_image' => 'banner-nursing-books'] as $key => $file) {
            Setting::updateOrCreate(['key' => $key], ['value' => 'uploads/seed/sva/'.$file.'.jpg']);
        }
        foreach ([
            'BNMC-LIC-01' => 'course-bnmc', 'ADM-NUR-27' => 'course-admission', 'ADM-PB-01' => 'course-postbasic',
            'REC-GOV-01' => 'course-gov', 'REC-NGO-01' => 'course-ngo', 'ACA-DIP-1' => 'course-diploma',
            'ACA-OSCE-1' => 'course-osce', 'ADM-MPH-01' => 'course-mph', 'LIC-IELTS-1' => 'course-ielts',
        ] as $code => $file) {
            Course::where('code', $code)->update(['thumbnail' => $img($file)]);
        }
        foreach (['post-basic-bsc-in-nursing-complete-pathway' => 'career-pathway', 'mph-or-msn-choosing-your-masters-degree' => 'career-mph', 'scholarships-for-nurses-2026-to-2027-calendar' => 'career-scholarship', 'writing-a-nursing-cv-that-gets-shortlisted' => 'career-cv'] as $slug => $file) {
            CareerPost::where('slug', $slug)->update(['image' => $img($file)]);
        }
        Training::where('slug', 'infection-prevention-and-control-for-nurses')->update(['image' => $img('training-ipc')]);
        Training::where('slug', 'research-proposal-writing-workshop')->update(['image' => $img('training-research')]);
        foreach (['Md. Rafiqul Islam' => 'faculty-rafiqul', 'Farzana Yasmin' => 'faculty-farzana', 'Shahidul Alam' => 'faculty-shahidul', 'Nusrat Jahan' => 'faculty-nusrat'] as $name => $file) {
            TeamMember::where('name', $name)->update(['photo' => $img($file)]);
        }
        User::where('role', 'instructor')->where('name', 'Md. Rafiqul Islam')->update(['avatar' => $img('faculty-rafiqul')]);
        foreach (['Sumaiya Akter' => 'story-sumaiya', 'Md. Habibur Rahman' => 'story-habibur', 'Rokeya Begum' => 'story-rokeya'] as $name => $file) {
            Testimonial::where('name', $name)->update(['photo' => $img($file)]);
        }
        // Demo printed-style covers (generated from Pexels photos) in public/uploads/seed/covers.
        foreach ([
            'ngo-and-private-nursing-recruitment-exam-guide' => 'ngo-recruitment-guide', 'nursing-career-and-cv-guide' => 'career-cv-guide',
            'bnmc-licensing-question-bank' => 'bnmc-question-bank', 'bnmc-licensing-model-test-book-20-sets' => 'bnmc-model-tests',
            'nursing-admission-complete-guide' => 'admission-guide', 'post-basic-admission-guide' => 'post-basic-guide',
            'senior-staff-nurse-recruitment-guide' => 'staff-nurse-guide', 'fundamentals-of-nursing-lecture-notes-diploma-1st-year' => 'fundamentals-notes',
            'research-methodology-for-nursing-students' => 'research-methodology',
        ] as $slug => $file) {
            Book::where('slug', $slug)->update(['cover' => 'uploads/seed/covers/'.$file.'.jpg']);
        }
        Cache::forget('site_settings');
    }

    protected function settings(): void
    {
        $values = [
            'site_name' => 'Smart Vision Academy', 'site_short_name' => 'Smart Vision', 'site_name_bn' => 'স্মার্ট ভিশন একাডেমি',
            'site_tagline' => 'Nursing coaching, online exams and publications',
            'phone' => '+880 1711-000000', 'phone_2' => '+880 1911-000000', 'whatsapp' => '8801711000000',
            'email' => 'info@smartvisionacademy.com', 'address' => 'House 12, Road 5, Dhanmondi, Dhaka 1205', 'office_hours' => 'Saturday to Thursday, 9:00 AM to 8:00 PM',
            'facebook' => 'https://www.facebook.com/', 'youtube' => 'https://www.youtube.com/',
            'footer_text' => 'Smart Vision Academy prepares nursing and midwifery students across Bangladesh for admission, licensing, recruitment and academic exams.',
            'hero_kicker' => 'Nursing coaching, exams and publications',
            'hero_title' => 'Prepare smarter for *nursing admission*, licensing and jobs',
            'hero_text' => 'Live and recorded classes, free model tests with merit lists, and books written for Bangladeshi nursing and midwifery exams. All in one place.',
            'hero_primary_text' => 'Explore courses', 'hero_primary_url' => '/coaching',
            'hero_secondary_text' => 'Take a free test', 'hero_secondary_url' => '/tests',
            'hero_chip_title' => 'Merit list published', 'hero_chip_text' => 'BNMC Model Test 05, 1,240 candidates',
            'home_why_points' => "Experienced nursing faculty | Classes by senior nurses, educators and recent toppers.\nLive and recorded classes | Missed a class? Watch the recording any time before your exam.\nExam-focused books | Written for BNMC, admission and recruitment question patterns.\nMerit list after every test | Know exactly where you stand among thousands of candidates.\nBangla and English content | Learn and answer in the language you think in.\nSupport that answers | Call, WhatsApp or ask in your batch discussion board.",
            'cta_title' => 'Your nursing career starts with the right preparation',
            'cta_text' => 'Join live classes, practise with free model tests and study from books written for Bangladeshi nursing exams.',
            'about_title' => 'An academy built *by nurses, for nurses*',
            'about_intro' => 'Institution, coaching and publications working together so every nursing and midwifery student can prepare with confidence.',
            'about_mission' => 'Make quality exam preparation affordable and reachable for every nursing and midwifery student in Bangladesh.',
            'about_vision' => 'A trusted national platform for nursing education, careers, research and publications.',
            'chairman_name' => 'Chairman, Smart Vision Academy',
            'chairman_message' => "Nursing is a profession of knowledge and compassion. Smart Vision Academy was started so that a student in any district can learn from experienced teachers, practise with real exam patterns and grow into a confident professional.\n\nWe will keep our classes, tests and books honest, updated and affordable.",
            'research_text' => 'Proposal writing, data collection and analysis, academic guidance and consultancy for nursing institutions and health organisations.',
            'email_chairman' => 'smartvisionacademy2020@gmail.com', 'email_info' => 'info@smartvisionacademy.com',
            'email_coaching' => 'coaching@smartvisionacademy.com', 'email_publications' => 'publications@smartvisionacademy.com',
            'email_support' => 'support@smartvisionacademy.com', 'email_admin' => 'admin@smartvisionacademy.com',
            'delivery_inside' => '70', 'delivery_outside' => '130', 'free_delivery_over' => '1500', 'cod_enabled' => '1', 'cod_outside_dhaka' => '1',
            'low_stock_threshold' => '10', 'delivery_time_text' => 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days',
            'enrollment_note' => 'Send the course fee first, then enter the transaction ID below. Our admission team checks every payment and opens your classes, usually within a few hours.',
            'seo_description' => 'Smart Vision Academy: nursing admission, BNMC licensing, government and NGO recruitment coaching, free online model tests and nursing books with cash on delivery.',
            'seo_keywords' => 'nursing coaching, BNMC licensing, nursing admission, nursing model test, nursing books Bangladesh',
            'currency_symbol' => 'Tk', 'backup_keep_daily' => '7',
        ];
        foreach ($values as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        // Bangla-first public copy (same text the humanize migration applies).
        $copy = include database_path('migrations/2026_10_09_000400_humanize_site_copy.php');
        foreach ($copy::COPY as $k => [$old, $new]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $new]);
        }
        $wide = include database_path('migrations/2026_10_09_000500_expand_catalog_all_subjects.php');
        foreach ($wide::COPY as $k => [$old, $new]) {
            Setting::updateOrCreate(['key' => $k], ['value' => $new]);
        }
    }

    protected function users(): array
    {
        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        $admin = User::updateOrCreate(['email' => env('SEED_ADMIN_EMAIL', 'admin@smartvisionacademy.com')], [
            'name' => 'Super Admin', 'phone' => '01700000001', 'role' => 'super_admin', 'status' => 'active', 'password' => Hash::make($password), 'designation' => 'System administrator',
        ]);
        if (! env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn("Super Admin: {$admin->email} / {$password}  (change it after first login)");
        }
        $staffPassword = env('SEED_STAFF_PASSWORD') ?: $password;
        $staff = [];
        foreach ([
            'coaching_admin' => ['Nasrin Akter', 'coaching.admin@smartvisionacademy.com', '01700000002', 'Admission coordinator'],
            'instructor' => ['Md. Rafiqul Islam', 'instructor@smartvisionacademy.com', '01700000003', 'Senior Staff Nurse, Instructor'],
            'publications_admin' => ['Shirin Sultana', 'publications.admin@smartvisionacademy.com', '01700000004', 'Publications manager'],
            'content_manager' => ['Tanvir Hasan', 'content@smartvisionacademy.com', '01700000005', 'Content manager'],
        ] as $role => [$name, $email, $phone, $designation]) {
            $staff[$role] = User::updateOrCreate(['email' => $email], ['name' => $name, 'phone' => $phone, 'role' => $role, 'status' => 'active', 'password' => Hash::make($staffPassword), 'designation' => $designation, 'bio' => $role === 'instructor' ? 'BSc in Nursing, MPH. Twelve years of clinical and teaching experience. Leads the BNMC licensing batch.' : null]);
        }

        return [$admin, $staff];
    }

    protected function taxonomy(): array
    {
        $programmes = [];
        foreach ([
            ['Diploma in Nursing Science and Midwifery', 'Diploma NSM', ['1st Year', '2nd Year', '3rd Year', 'Internship']],
            ['BSc in Nursing (Basic)', 'BSc Basic', ['1st Year', '2nd Year', '3rd Year', '4th Year']],
            ['Post Basic BSc in Nursing', 'Post Basic', ['1st Year', '2nd Year']],
            ['Diploma in Midwifery', 'Diploma Midwifery', ['1st Year', '2nd Year', '3rd Year']],
            ['MPH / MSN', 'MPH / MSN', ['Admission', 'Semester 1', 'Semester 2']],
            ['Other Nursing and Midwifery Programmes', 'Other N and M', ['Certificate', 'Short course']],
        ] as $i => [$name, $short, $years]) {
            $p = Programme::create(['name' => $name, 'short_name' => $short, 'slug' => Str::slug($short), 'sort_order' => $i]);
            foreach ($years as $j => $y) {
                AcademicYear::create(['programme_id' => $p->id, 'name' => $y, 'sort_order' => $j]);
            }
            $programmes[$short] = $p;
        }

        $subjects = [];
        foreach ([
            'Fundamentals of Nursing', 'Anatomy and Physiology', 'Microbiology', 'Medical-Surgical Nursing', 'Midwifery',
            'Paediatric Nursing', 'Community Health Nursing', 'Psychiatric Nursing', 'Pharmacology', 'Nutrition',
            'Nursing Management and Leadership', 'Research and Statistics', 'English', 'General Knowledge', 'Bangla',
        ] as $i => $name) {
            $subjects[$name] = Subject::create(['name' => $name, 'sort_order' => $i, 'programme_id' => in_array($name, ['English', 'General Knowledge', 'Bangla'], true) ? null : $programmes['Diploma NSM']->id]);
        }

        $groups = [];
        foreach ([
            ['Admissions', 'graduation', '#2563eb', 'Entrance preparation for nursing, Post Basic and MPH/MSN programmes.', ['Nursing Admission', 'Post Basic Admission', 'MPH / MSN Admission']],
            ['Licensing', 'award', '#0f766e', 'BNMC licensing exam preparation, plus NCLEX and IELTS/OET guidance.', ['BNMC Licensing', 'NCLEX Preparation', 'IELTS / OET']],
            ['Recruitment', 'briefcase', '#ea580c', 'Government, NGO and private hospital job exam preparation.', ['Government Nursing', 'NGO / Private Hospital', 'Question Bank Practice']],
            ['Academic / Higher Education', 'book-open', '#7c3aed', 'Year-wise academic coaching, practical, viva and OSCE support.', ['Diploma Academic', 'BSc Academic', 'Post Basic Academic', 'MPH / MSN Guidance', 'Practical, Viva and OSCE']],
        ] as $i => [$name, $icon, $color, $desc, $children]) {
            $g = Category::create(['type' => 'course', 'name' => $name, 'slug' => Str::slug($name), 'icon' => $icon, 'color' => $color, 'description' => $desc, 'sort_order' => $i]);
            foreach ($children as $j => $c) {
                $groups[$c] = Category::create(['type' => 'course', 'parent_id' => $g->id, 'name' => $c, 'slug' => Str::slug($c), 'sort_order' => $j, 'color' => $color, 'icon' => $icon]);
            }
        }

        $bookCats = [];
        foreach ([
            ['Exam Preparation', ['Admission', 'BNMC Licensing', 'Government Recruitment', 'NGO / Private Recruitment', 'Model Tests / Question Banks']],
            ['Academic Books', ['Diploma Nursing', 'BSc Nursing', 'Post Basic', 'MPH / MSN']],
            ['Career', ['Career and CV Guides']],
        ] as $i => [$name, $children]) {
            $g = Category::create(['type' => 'book', 'name' => $name, 'slug' => 'books-'.Str::slug($name), 'sort_order' => $i]);
            foreach ($children as $j => $c) {
                $bookCats[$c] = Category::create(['type' => 'book', 'parent_id' => $g->id, 'name' => $c, 'slug' => 'books-'.Str::slug($c), 'sort_order' => $j]);
            }
        }

        return ['programmes' => $programmes, 'subjects' => $subjects, 'cats' => $groups, 'bookCats' => $bookCats];
    }

    protected function paymentMethods(): void
    {
        foreach ([
            ['bKash', 'bkash', 'Personal (Send Money)', '01711-000000', 'Smart Vision Academy', 'Open bKash, choose Send Money, enter the number above and the exact amount. Use your mobile number as the reference. Copy the Transaction ID from the confirmation SMS.'],
            ['Nagad', 'nagad', 'Personal (Send Money)', '01911-000000', 'Smart Vision Academy', 'Send Money to the number above, then enter the Transaction ID from the Nagad SMS.'],
            ['Rocket', 'rocket', 'Personal', '01711-0000001', 'Smart Vision Academy', 'Send Money from your Rocket account and keep the TxnID.'],
            ['Bank transfer', 'bank', 'Current account', '1234567890123', 'Smart Vision Academy, Dutch-Bangla Bank, Dhanmondi Branch', 'Transfer or deposit to the account above. Enter the deposit slip or transfer reference number as the transaction ID and upload a photo of the slip.'],
        ] as $i => [$name, $code, $type, $acc, $accName, $ins]) {
            PaymentMethod::create(['name' => $name, 'code' => $code, 'account_type' => $type, 'account_number' => $acc, 'account_name' => $accName, 'instructions' => $ins, 'sort_order' => $i]);
        }
    }

    protected function courses(array $tax, User $instructor): array
    {
        $c = $tax['cats'];
        $p = $tax['programmes'];
        $defs = [
            ['BNMC Licensing Exam Complete Preparation', 'BNMC-LIC-01', 'BNMC Licensing', null, 6500, 4900, '4 months', 48, 20, true, 'Full syllabus coverage for the Bangladesh Nursing and Midwifery Council licensing exam with live classes, recorded lectures, chapter tests and 10 full model tests.'],
            ['Nursing Admission Test Preparation 2027', 'ADM-NUR-27', 'Nursing Admission', null, 5500, 3900, '3 months', 40, 15, false, 'Biology, Chemistry, Physics, English and General Knowledge for government and private nursing college admission.'],
            ['Post Basic BSc Admission Coaching', 'ADM-PB-01', 'Post Basic Admission', 'Post Basic', 6000, null, '3 months', 36, 12, true, 'Nursing subjects, English and GK for Post Basic BSc in Nursing admission, with previous year questions solved.'],
            ['Government Nursing Recruitment (Senior Staff Nurse)', 'REC-GOV-01', 'Government Nursing', null, 4500, 3500, '2 months', 30, 12, true, 'PSC and DGNM senior staff nurse recruitment preparation: written, MCQ and viva.'],
            ['NGO and Private Hospital Recruitment Crash Course', 'REC-NGO-01', 'NGO / Private Hospital', null, 3000, 2400, '6 weeks', 18, 8, true, 'Focused preparation for NGO, international organisation and private hospital nursing recruitment exams and interviews.'],
            ['Diploma 1st Year Academic Coaching', 'ACA-DIP-1', 'Diploma Academic', 'Diploma NSM', 4000, null, 'Full year', 60, 10, false, 'Year-wise subject coaching for Diploma in Nursing Science and Midwifery 1st year: Anatomy, Physiology, Fundamentals and Microbiology.'],
            ['Practical, Viva and OSCE Preparation', 'ACA-OSCE-1', 'Practical, Viva and OSCE', null, 2500, 1900, '1 month', 12, 4, false, 'Station-by-station OSCE practice, procedure checklists and mock viva boards.'],
            ['MPH / MSN Admission Guidance', 'ADM-MPH-01', 'MPH / MSN Admission', 'MPH / MSN', 7000, null, '2 months', 20, 6, false, 'Research methods, statistics, public health and written test preparation for MPH and MSN admission.'],
            ['IELTS for Nurses', 'LIC-IELTS-1', 'IELTS / OET', null, 8000, 6500, '3 months', 36, 8, false, 'IELTS Academic preparation with healthcare vocabulary for nurses planning to study or work abroad.'],
        ];
        $courses = [];
        foreach ($defs as $i => [$title, $code, $cat, $prog, $fee, $disc, $dur, $classes, $exams, $bnmc, $excerpt]) {
            $course = Course::create([
                'title' => $title, 'code' => $code, 'slug' => Str::slug($title), 'category_id' => $c[$cat]->id,
                'programme_id' => $prog ? $p[$prog]->id : null, 'instructor_id' => $instructor->id, 'excerpt' => $excerpt,
                'description' => '<p>'.$excerpt.'</p><p>Every class is recorded and stays in your dashboard until your access ends. Lecture sheets are shared as PDFs, and each chapter ends with a timed MCQ test so you can measure your progress against the whole batch.</p><h3>How classes run</h3><ul><li>Live classes on Zoom or Google Meet, three evenings a week</li><li>Recordings within 24 hours</li><li>Weekly model test with merit list</li><li>Batch discussion board for doubts</li></ul>',
                'syllabus' => '<ol><li>Orientation and exam pattern</li><li>Core subject review, chapter by chapter</li><li>Previous year question analysis</li><li>Full-length model tests</li><li>Final revision and exam strategy</li></ol>',
                'eligibility' => $cat === 'BNMC Licensing' ? 'Diploma or BSc nursing graduates eligible to sit the BNMC licensing exam.' : 'Open to all students preparing for this exam.',
                'duration' => $dur, 'mode' => $i === 6 ? 'offline' : ($i % 3 === 0 ? 'hybrid' : 'online'), 'seats' => $i < 3 ? 150 : null,
                'deadline' => now()->addDays(25 + $i * 3)->toDateString(), 'fee' => $fee, 'discount_fee' => $disc, 'access_days' => 180,
                'benefits' => ["{$classes} live classes with recordings", "{$exams} exams with merit list", 'PDF lecture sheets', 'Batch notices and discussion', 'Doubt-solving sessions'],
                'faqs' => [['label' => 'When do classes open after I pay?', 'value' => 'As soon as our admission team verifies your transaction ID, usually within a few hours during office time.'], ['label' => 'Can I watch classes later?', 'value' => 'Yes. Every live class is recorded and stays available until your access ends.']],
                'class_count' => $classes, 'exam_count' => $exams, 'needs_bnmc' => $bnmc, 'is_featured' => $i < 6, 'sort_order' => $i,
            ]);
            $b1 = Batch::create(['course_id' => $course->id, 'name' => 'November 2026 Evening Batch', 'code' => $code.'-N26', 'instructor_id' => $instructor->id, 'start_date' => now()->addDays(20)->toDateString(), 'end_date' => now()->addMonths(5)->toDateString(), 'schedule' => 'Sat, Mon, Wed 8:00 PM to 9:30 PM', 'seats' => 80]);
            Batch::create(['course_id' => $course->id, 'name' => 'October 2026 Morning Batch', 'code' => $code.'-O26', 'instructor_id' => $instructor->id, 'start_date' => now()->subDays(10)->toDateString(), 'end_date' => now()->addMonths(4)->toDateString(), 'schedule' => 'Fri, Sat 10:00 AM to 12:00 PM', 'seats' => 60, 'is_open' => false]);

            foreach (['Orientation and exam strategy', 'Core concepts, part 1', 'Core concepts, part 2', 'Previous questions and revision'] as $m => $mt) {
                $module = Module::create(['course_id' => $course->id, 'title' => 'Module '.($m + 1).': '.$mt, 'sort_order' => $m]);
                $lessons = [
                    ['Live class: '.$mt, 'live', null, now()->addDays(2 + $m * 2)->setTime(20, 0)],
                    ['Recorded lecture: '.$mt, 'video', null, null],
                    ['Lecture sheet: '.$mt, 'note', null, null],
                ];
                foreach ($lessons as $l => [$lt, $type, $video, $liveAt]) {
                    Lesson::create([
                        'module_id' => $module->id, 'title' => $lt, 'type' => $type, 'video_url' => $video, 'live_at' => $liveAt,
                        'live_url' => $type === 'live' ? 'https://meet.google.com/' : null, 'duration_minutes' => $type === 'note' ? null : 90,
                        'body' => $type === 'note' ? '<p>Key points for this module. Read before the live class and bring your questions.</p><ul><li>Definitions and core principles</li><li>Common exam traps</li><li>Five practice questions with answers</li></ul>' : null,
                        'is_preview' => $m === 0 && $l === 1, 'sort_order' => $l,
                    ]);
                }
            }
            $courses[$code] = $course;
        }

        return $courses;
    }

    protected function questions(array $s): array
    {
        $bank = [
            ['Fundamentals of Nursing', 'Vital signs', 'প্রাপ্তবয়স্ক মানুষের স্বাভাবিক নাড়ির গতি প্রতি মিনিটে কত?', ['৪০ থেকে ৬০', '৬০ থেকে ১০০', '১০০ থেকে ১২০', '১২০ থেকে ১৪০'], 1, 'স্বাভাবিক নাড়ির গতি প্রতি মিনিটে ৬০ থেকে ১০০ বার।'],
            ['Fundamentals of Nursing', 'Vital signs', 'Normal adult respiratory rate per minute is:', ['8 to 10', '12 to 20', '22 to 30', '30 to 40'], 1, 'A healthy adult breathes 12 to 20 times per minute.'],
            ['Fundamentals of Nursing', 'Infection control', 'The most effective way to prevent hospital-acquired infection is:', ['Wearing a mask', 'Hand hygiene', 'Using antibiotics', 'Isolating all patients'], 1, 'Hand hygiene is the single most effective infection-control measure.'],
            ['Fundamentals of Nursing', 'Documentation', 'Which of the following is NOT a principle of good nursing documentation?', ['Accurate', 'Timely', 'Using correction fluid for errors', 'Legible'], 2, 'Errors are crossed out with a single line and initialled, never covered.'],
            ['Anatomy and Physiology', 'Heart', 'Which chamber of the heart pumps oxygenated blood to the body?', ['Right atrium', 'Right ventricle', 'Left atrium', 'Left ventricle'], 3, 'The left ventricle pumps blood into the aorta.'],
            ['Anatomy and Physiology', 'Blood', 'রক্তের কোন উপাদান রক্ত জমাট বাঁধতে সাহায্য করে?', ['লোহিত রক্তকণিকা', 'শ্বেত রক্তকণিকা', 'অণুচক্রিকা', 'প্লাজমা'], 2, 'অণুচক্রিকা (প্লেটলেট) রক্ত জমাট বাঁধায়।'],
            ['Anatomy and Physiology', 'Kidney', 'The functional unit of the kidney is the:', ['Neuron', 'Nephron', 'Alveolus', 'Hepatocyte'], 1, 'Each kidney contains about one million nephrons.'],
            ['Anatomy and Physiology', 'Bones', 'মানবদেহে মোট হাড়ের সংখ্যা কত?', ['২০৬', '২১২', '১৯৬', '৩০০'], 0, 'প্রাপ্তবয়স্ক মানুষের দেহে ২০৬টি হাড় থাকে।'],
            ['Microbiology', 'Organisms', 'Tuberculosis is caused by:', ['Virus', 'Mycobacterium tuberculosis', 'Plasmodium', 'Fungus'], 1, 'TB is caused by the bacterium Mycobacterium tuberculosis.'],
            ['Microbiology', 'Sterilization', 'The standard autoclave temperature for sterilization is:', ['100°C', '121°C', '80°C', '160°C'], 1, '121°C at 15 psi for 15 to 20 minutes.'],
            ['Medical-Surgical Nursing', 'Diabetes', 'A classic sign of hypoglycaemia is:', ['Hot dry skin', 'Sweating and tremor', 'Fruity breath', 'Polyuria'], 1, 'Low blood glucose causes sweating, tremor, palpitation and confusion.'],
            ['Medical-Surgical Nursing', 'Shock', 'The first priority in managing a patient in shock is:', ['Give food', 'Maintain airway and circulation', 'Take a history', 'Give a sedative'], 1, 'Follow ABC: airway, breathing, circulation.'],
            ['Medical-Surgical Nursing', 'Burns', 'Rule of nines: one entire adult arm is approximately:', ['4.5%', '9%', '18%', '1%'], 1, 'Each arm is 9% of total body surface area.'],
            ['Midwifery', 'Labour', 'স্বাভাবিক প্রসবের প্রথম ধাপ শেষ হয় কখন?', ['জরায়ুমুখ পূর্ণ খুললে', 'শিশু জন্মালে', 'গর্ভফুল বের হলে', 'প্রসব ব্যথা শুরু হলে'], 0, 'জরায়ুমুখ ১০ সেমি খুললে প্রথম ধাপ শেষ হয়।'],
            ['Midwifery', 'Antenatal care', 'WHO recommends a minimum of how many antenatal contacts?', ['2', '4', '8', '12'], 2, 'The 2016 WHO model recommends at least eight contacts.'],
            ['Midwifery', 'Postpartum', 'The most common cause of postpartum haemorrhage is:', ['Uterine atony', 'Retained placenta', 'Trauma', 'Coagulation disorder'], 0, 'Uterine atony causes about 70% of PPH.'],
            ['Paediatric Nursing', 'Immunization', 'BCG vaccine is given to protect against:', ['Measles', 'Tuberculosis', 'Polio', 'Tetanus'], 1, 'BCG protects infants against severe forms of TB.'],
            ['Paediatric Nursing', 'Growth', 'A healthy baby usually doubles birth weight by:', ['2 months', '5 months', '9 months', '12 months'], 1, 'Birth weight doubles by around 5 months and triples by 1 year.'],
            ['Community Health Nursing', 'Primary health care', 'The Alma-Ata Declaration on primary health care was made in:', ['1948', '1978', '1990', '2000'], 1, 'The declaration was adopted in 1978.'],
            ['Community Health Nursing', 'Epidemiology', 'অসুখের নতুন রোগীর হারকে বলা হয়:', ['প্রিভ্যালেন্স', 'ইনসিডেন্স', 'মর্টালিটি', 'মরবিডিটি'], 1, 'নির্দিষ্ট সময়ে নতুন রোগীর হার হলো ইনসিডেন্স।'],
            ['Psychiatric Nursing', 'Therapeutic communication', 'Which response shows therapeutic communication?', ['"Don\'t worry, it will be fine."', '"Tell me more about how you feel."', '"Why did you do that?"', '"You should stop crying."'], 1, 'Open-ended prompts encourage the patient to share.'],
            ['Pharmacology', 'Dosage', 'A doctor orders 500 mg. Tablets are 250 mg each. How many tablets?', ['1', '2', '3', '4'], 1, '500 divided by 250 is 2 tablets.'],
            ['Pharmacology', 'Antidotes', 'The antidote for paracetamol overdose is:', ['Naloxone', 'N-acetylcysteine', 'Atropine', 'Vitamin K'], 1, 'N-acetylcysteine replenishes glutathione.'],
            ['Pharmacology', 'Routes', 'Insulin is most commonly given by which route?', ['Oral', 'Subcutaneous', 'Intramuscular', 'Rectal'], 1, 'Routine insulin is given subcutaneously.'],
            ['Nutrition', 'Vitamins', 'রাতকানা রোগ কোন ভিটামিনের অভাবে হয়?', ['ভিটামিন এ', 'ভিটামিন বি', 'ভিটামিন সি', 'ভিটামিন ডি'], 0, 'ভিটামিন এ-র অভাবে রাতকানা হয়।'],
            ['Nutrition', 'Minerals', 'Iron deficiency mainly causes:', ['Rickets', 'Anaemia', 'Scurvy', 'Goitre'], 1, 'Iron is needed to make haemoglobin.'],
            ['Nursing Management and Leadership', 'Leadership', 'A leadership style where the leader makes all decisions alone is:', ['Democratic', 'Autocratic', 'Laissez-faire', 'Participative'], 1, 'Autocratic leaders decide without consulting the team.'],
            ['Research and Statistics', 'Statistics', 'The value that occurs most often in a data set is the:', ['Mean', 'Median', 'Mode', 'Range'], 2, 'Mode is the most frequent value.'],
            ['English', 'Grammar', 'Choose the correct sentence:', ['She have finished her shift.', 'She has finished her shift.', 'She finish her shift.', 'She finishing her shift.'], 1, 'Third person singular takes "has".'],
            ['English', 'Vocabulary', 'The word "benign" in medicine means:', ['Cancerous', 'Not harmful', 'Infectious', 'Painful'], 1, 'A benign tumour is not cancerous.'],
            ['General Knowledge', 'Bangladesh', 'বাংলাদেশ নার্সিং ও মিডওয়াইফারি কাউন্সিলের সংক্ষিপ্ত রূপ কী?', ['BMDC', 'BNMC', 'DGNM', 'BMRC'], 1, 'Bangladesh Nursing and Midwifery Council: BNMC।'],
            ['General Knowledge', 'World', 'International Nurses Day is observed on:', ['7 April', '12 May', '1 December', '10 October'], 1, '12 May, the birthday of Florence Nightingale.'],
            ['General Knowledge', 'Bangladesh', 'বাংলাদেশের স্বাস্থ্য বিষয়ক সর্বোচ্চ প্রশাসনিক মন্ত্রণালয় কোনটি?', ['শিক্ষা মন্ত্রণালয়', 'স্বাস্থ্য ও পরিবার কল্যাণ মন্ত্রণালয়', 'সমাজকল্যাণ মন্ত্রণালয়', 'স্থানীয় সরকার মন্ত্রণালয়'], 1, null],
        ];
        $ids = [];
        foreach ($bank as $i => [$subject, $topic, $q, $opts, $correct, $exp]) {
            $ids[] = Question::create([
                'subject_id' => $s[$subject]->id, 'topic' => $topic, 'type' => 'mcq', 'question' => $q, 'options' => $opts,
                'correct_option' => $correct, 'marks' => 1, 'explanation' => $exp, 'difficulty' => ['easy', 'medium', 'hard'][$i % 3],
            ])->id;
        }
        foreach ([
            ['Community Health Nursing', 'Primary health care', 'Write five elements of primary health care and explain the role of a community nurse in any two.', 5],
            ['Fundamentals of Nursing', 'Nursing process', 'নার্সিং প্রসেসের ধাপগুলো লিখুন এবং একটি উদাহরণ দিয়ে Nursing Diagnosis ব্যাখ্যা করুন।', 5],
        ] as [$subject, $topic, $q, $marks]) {
            $ids[] = Question::create(['subject_id' => $s[$subject]->id, 'topic' => $topic, 'type' => 'written', 'question' => $q, 'marks' => $marks])->id;
        }

        return $ids;
    }

    protected function exams(array $q, array $courses, User $admin): array
    {
        $mcq = array_slice($q, 0, count($q) - 2);
        $written = array_slice($q, -2);
        $defs = [
            ['BNMC Licensing Free Model Test 01', 'public', 'mcq', array_slice($mcq, 0, 25), 25, 0.25, null, true, 'instant'],
            ['Nursing Admission Free Model Test', 'public', 'mcq', array_merge(array_slice($mcq, 4, 4), array_slice($mcq, 24, 9)), 15, 0.25, null, true, 'instant'],
            ['General Knowledge and English Quick Test', 'public', 'mcq', array_slice($mcq, 26, 7), 7, 0, null, false, 'instant'],
            ['BNMC Licensing Batch Weekly Exam 01 (MCQ + Written)', 'course', 'mixed', array_merge(array_slice($mcq, 0, 10), $written), 40, 0.25, $courses['BNMC-LIC-01']->id, false, 'manual'],
        ];
        $exams = [];
        foreach ($defs as [$title, $access, $type, $ids, $mins, $neg, $courseId, $featured, $mode]) {
            $exam = Exam::create([
                'title' => $title, 'slug' => Str::slug($title), 'type' => $type, 'access' => $access, 'course_id' => $courseId,
                'description' => 'Timed test following the latest exam pattern. Results and merit list included.',
                'instructions' => "Each MCQ carries 1 mark.\n".($neg > 0 ? "{$neg} mark is deducted for each wrong MCQ answer.\n" : '').'Do not refresh or close the page while taking the test.',
                'duration_minutes' => $mins, 'negative_mark' => $neg, 'pass_mark' => round(count($ids) * 0.5), 'max_attempts' => $access === 'public' ? 3 : 1,
                'shuffle_questions' => true, 'shuffle_options' => $access === 'public', 'show_explanation' => 'after_result', 'result_mode' => $mode,
                'is_featured' => $featured, 'created_by' => $admin->id,
            ]);
            $exam->questions()->sync(collect($ids)->values()->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i + 1]])->all());
            $exams[] = $exam;
        }
        // Link the batch exam into the course LMS.
        $module = $courses['BNMC-LIC-01']->modules()->first();
        Lesson::create(['module_id' => $module->id, 'title' => 'Weekly Exam 01', 'type' => 'exam', 'exam_id' => $exams[3]->id, 'sort_order' => 9]);

        return $exams;
    }

    protected function books(array $tax, array $courses): array
    {
        $b = $tax['bookCats'];
        $defs = [
            ['NGO and Private Nursing Recruitment Exam Guide', 'Examinations, previous questions, question bank, model tests and focused preparation for NGO and private nursing recruitment.', 'NGO / Private Recruitment', 'guide', 450, 380, 120, 'REC-NGO-01', true],
            ['Nursing Career and CV Guide', 'Professional CV, cover letter, job application, interview preparation and career development, supported by QR resources.', 'Career and CV Guides', 'career', 300, 250, 85, null, true],
            ['BNMC Licensing Question Bank', 'Ten years of solved BNMC licensing questions with explanations, arranged subject by subject.', 'BNMC Licensing', 'question_bank', 550, 450, 200, 'BNMC-LIC-01', true],
            ['BNMC Licensing Model Test Book (20 Sets)', 'Twenty full-length model tests with answer keys and OMR practice sheets.', 'Model Tests / Question Banks', 'model_test', 350, null, 6, 'BNMC-LIC-01', false],
            ['Nursing Admission Complete Guide', 'Biology, Chemistry, Physics, English and GK for nursing college admission, with previous year questions.', 'Admission', 'guide', 480, 420, 150, 'ADM-NUR-27', true],
            ['Post Basic Admission Guide', 'Nursing subjects, English and GK for Post Basic BSc in Nursing admission.', 'Post Basic', 'guide', 420, null, 60, 'ADM-PB-01', false],
            ['Senior Staff Nurse Recruitment Guide', 'Written and MCQ preparation for government senior staff nurse recruitment, with viva tips.', 'Government Recruitment', 'guide', 500, 440, 0, 'REC-GOV-01', false],
            ['Fundamentals of Nursing Lecture Notes (Diploma 1st Year)', 'Concise chapter notes and practice questions for Diploma 1st year Fundamentals of Nursing.', 'Diploma Nursing', 'lecture_sheet', 280, null, 90, 'ACA-DIP-1', false],
            ['Research Methodology for Nursing Students', 'Research design, sampling, data collection and basic statistics for BSc, Post Basic and MPH students.', 'MPH / MSN', 'textbook', 380, null, 45, 'ADM-MPH-01', false],
        ];
        $books = [];
        foreach ($defs as $i => [$title, $excerpt, $cat, $type, $price, $disc, $stock, $course, $featured]) {
            $book = Book::create([
                'title' => $title, 'slug' => Str::slug($title), 'category_id' => $b[$cat]->id, 'book_type' => $type,
                'author' => 'Smart Vision Academy Editorial Board', 'edition' => '2026 Edition', 'publish_year' => 2026,
                'isbn' => '978-984-'.str_pad((string) (90100 + $i), 5, '0', STR_PAD_LEFT).'-'.($i % 10), 'sku' => 'SVP-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'pages' => 180 + $i * 24, 'language' => 'Bangla and English', 'excerpt' => $excerpt,
                'description' => '<p>'.$excerpt.'</p><p>Each chapter ends with practice questions. QR codes inside the book open video explanations, updated notices and free model tests on the Smart Vision website.</p>',
                'highlights' => ['Latest exam pattern', 'Bangla and English explanations', 'QR-linked video and PDF supplements', 'Practice questions after every chapter'],
                'price' => $price, 'discount_price' => $disc, 'stock' => $stock, 'course_id' => $course ? $courses[$course]->id : null,
                'is_featured' => $featured, 'sort_order' => $i,
            ]);
            if ($stock > 0) {
                StockMovement::create(['book_id' => $book->id, 'change' => $stock, 'balance' => $stock, 'reason' => 'purchase', 'note' => 'Opening stock']);
            }
            $books[] = $book;
        }

        return $books;
    }

    protected function resources(array $books, array $courses, array $exams): void
    {
        $pdf = $this->samplePdf('Smart Vision Academy - Sample Material');
        $defs = [
            ['BNMC Licensing Exam Syllabus and Mark Distribution', 'syllabus', 'public', null, null, $pdf, null, 'uploads/seed/pexels/course-bnmc.jpg'],
            ['Nursing Admission Previous Questions (Free PDF)', 'pdf', 'public', null, null, $pdf, null, 'uploads/seed/pexels/course-admission.jpg'],
            ['NGO Guide Chapter 1: Sample Chapter', 'sample_chapter', 'public', $books[0]->id, null, $pdf, null, 'uploads/seed/pexels/course-ngo.jpg'],
            ['NGO Guide Supplement: Interview Questions Video', 'supplement', 'public', $books[0]->id, null, null, $exams[1]->id, 'uploads/seed/pexels/career-pathway.jpg'],
            ['Professional CV Template for Nurses', 'cv', 'public', $books[1]->id, null, $pdf, null, 'uploads/seed/pexels/career-cv.jpg'],
            ['Licensing Batch Lecture Sheet Pack (students only)', 'practice', 'course', null, $courses['BNMC-LIC-01']->id, $pdf, null, 'uploads/seed/pexels/training-ipc.jpg'],
            ['Free Model Test: BNMC Practice Set', 'model_test', 'public', $books[2]->id, null, null, $exams[0]->id, 'uploads/seed/pexels/course-osce.jpg'],
            ['Class Routine: November 2026 Batches', 'routine', 'login', null, null, $pdf, null, 'uploads/seed/pexels/course-diploma.jpg'],
        ];
        $res = [];
        foreach ($defs as $i => [$title, $type, $access, $book, $course, $file, $exam, $thumbnail]) {
            $res[] = Resource::create([
                'title' => $title, 'slug' => Str::slug($title), 'type' => $type, 'access' => $access, 'book_id' => $book, 'course_id' => $course,
                'exam_id' => $exam, 'file' => $file, 'thumbnail' => $thumbnail, 'description' => 'Prepared by the Smart Vision academic team. Updated for 2026.',
                'is_featured' => $i < 4, 'view_count' => 120 - $i * 9, 'download_count' => 40 - $i * 3,
            ]);
        }
        QrCode::create(['code' => 'NGOCH01', 'title' => 'NGO Guide, Chapter 1 sample', 'target_type' => 'resource', 'target_id' => $res[2]->id, 'book_id' => $books[0]->id, 'note' => 'Printed on page 9', 'scan_count' => 37]);
        QrCode::create(['code' => 'NGOINT1', 'title' => 'NGO Guide, interview video', 'target_type' => 'resource', 'target_id' => $res[3]->id, 'book_id' => $books[0]->id, 'note' => 'Printed on page 146', 'scan_count' => 21]);
        QrCode::create(['code' => 'CVTMPL1', 'title' => 'Career Guide, CV template', 'target_type' => 'resource', 'target_id' => $res[4]->id, 'book_id' => $books[1]->id, 'scan_count' => 14]);
        QrCode::create(['code' => 'BNMCMT1', 'title' => 'Question Bank, free model test', 'target_type' => 'exam', 'target_id' => $exams[0]->id, 'book_id' => $books[2]->id, 'scan_count' => 52]);
    }

    /** A tiny valid PDF so resource and lesson file flows can be demonstrated. */
    protected function samplePdf(string $text): string
    {
        $rel = 'private/resources/seed/sample-material.pdf';
        $abs = storage_path('app/'.$rel);
        File::ensureDirectoryExists(dirname($abs));
        $stream = "BT /F1 18 Tf 60 760 Td ({$text}) Tj 0 -30 Td /F1 12 Tf (Replace this sample with the real PDF from the admin panel.) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= str_pad((string) $off, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }
        $pdf .= 'trailer << /Size '.(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
        File::put($abs, $pdf);

        return $rel;
    }

    protected function content(array $courses): void
    {
        foreach ([
            ['BNMC licensing exam schedule announced for December 2026', 'licensing', true, null],
            ['Admission open: November 2026 BNMC Licensing evening batch', 'course', true, null],
            ['Free model test every Friday at 9:00 PM', 'exam', false, null],
            ['Result published: BNMC Free Model Test 01', 'result', false, null],
            ['NGO and Private Nursing Recruitment Exam Guide now in stock', 'book', false, null],
            ['Senior staff nurse recruitment circular 2026', 'job', false, null],
            ['Commonwealth scholarship for MPH and MSN: application window', 'scholarship', false, now()->addDays(40)],
            ['Professional training: Infection prevention and control, registration open', 'training', false, null],
            ['Licensing batch: class moved to Thursday 8:00 PM this week', 'class', false, null],
        ] as $i => [$title, $cat, $pinned, $expires]) {
            Notice::create([
                'title' => $title, 'slug' => Str::slug($title), 'category' => $cat, 'is_pinned' => $pinned, 'publish_at' => now()->subDays($i * 2),
                'expires_at' => $expires, 'body' => '<p>'.$title.'. Please read the details below and contact our office for any questions.</p><ul><li>Keep your registration documents ready.</li><li>Follow our Facebook page and this notice board for updates.</li></ul>',
                'course_id' => $cat === 'class' ? $courses['BNMC-LIC-01']->id : null, 'is_public' => $cat !== 'class',
            ]);
        }
        Notice::create(['title' => 'Holiday notice: Victory Day', 'slug' => 'holiday-notice-victory-day-2025', 'category' => 'general', 'publish_at' => now()->subMonths(10), 'expires_at' => now()->subMonths(9), 'body' => '<p>The office was closed on 16 December.</p>']);

        foreach ([
            ['pathway', 'Post Basic BSc in Nursing: complete pathway', 'Eligibility, admission test pattern, institutes and timeline for Post Basic BSc after your diploma.'],
            ['pathway', 'MPH or MSN? Choosing your master\'s degree', 'How public health and nursing master\'s programmes differ, and which career each opens.'],
            ['scholarship', 'Scholarships for nurses: 2026 to 2027 calendar', 'Local and international scholarships for nursing and midwifery higher study, with deadlines.'],
            ['cv', 'Writing a nursing CV that gets shortlisted', 'Structure, wording and mistakes to avoid, with a free template.'],
        ] as $i => [$type, $title, $excerpt]) {
            CareerPost::create(['type' => $type, 'title' => $title, 'slug' => Str::slug($title), 'excerpt' => $excerpt, 'body' => '<p>'.$excerpt.'</p><h3>Key steps</h3><ol><li>Check eligibility and documents</li><li>Prepare for the written test</li><li>Plan finances and timeline</li></ol><p>Need personal advice? Request a counselling session below.</p>', 'is_featured' => $i < 2, 'sort_order' => $i, 'deadline' => $type === 'scholarship' ? now()->addDays(45)->toDateString() : null]);
        }

        Training::create(['title' => 'Infection Prevention and Control (IPC) for Nurses', 'slug' => 'infection-prevention-and-control-for-nurses', 'excerpt' => 'Two-day practical IPC training with certificate of participation.', 'description' => '<p>Hands-on sessions on hand hygiene, PPE, waste management and outbreak response.</p>', 'trainer' => 'Prof. Dr. Ayesha Rahman', 'trainer_bio' => 'Infection control specialist, 20 years in tertiary hospitals.', 'starts_at' => now()->addDays(18)->setTime(10, 0), 'ends_at' => now()->addDays(19)->setTime(16, 0), 'schedule' => '2 days, 10:00 AM to 4:00 PM', 'mode' => 'offline', 'venue' => 'Smart Vision Academy, Dhanmondi', 'fee' => 1500, 'seats' => 40, 'registration_deadline' => now()->addDays(14)->toDateString(), 'outcomes' => ['Apply WHO hand hygiene moments', 'Select and use PPE correctly', 'Manage hospital waste safely'], 'is_featured' => true]);
        Training::create(['title' => 'Research Proposal Writing Workshop (Online)', 'slug' => 'research-proposal-writing-workshop', 'excerpt' => 'Write your first research proposal step by step.', 'description' => '<p>For BSc, Post Basic and MPH students.</p>', 'trainer' => 'Dr. Kamrul Hasan', 'starts_at' => now()->addDays(30)->setTime(20, 0), 'schedule' => '4 evenings, 8:00 PM to 10:00 PM', 'mode' => 'online', 'platform' => 'Zoom', 'fee' => 0, 'seats' => 100, 'outcomes' => ['Frame a research question', 'Write objectives and methodology', 'Plan data analysis']]);

        foreach ([
            ['Research proposal development', 'file-text', 'From topic selection to a complete proposal with objectives, methods and work plan.'],
            ['Data collection and analysis', 'bar-chart', 'Questionnaire design, field data collection, SPSS and statistical analysis.'],
            ['Thesis and dissertation guidance', 'graduation', 'Chapter-by-chapter supervision support for BSc, Post Basic and MPH theses.'],
            ['Academic writing and publication', 'pen', 'Manuscript preparation, referencing and journal submission support.'],
            ['Institutional consultancy', 'building', 'Curriculum review, training needs assessment and quality improvement for nursing institutes.'],
        ] as $i => [$title, $icon, $excerpt]) {
            ConsultancyService::create(['title' => $title, 'slug' => Str::slug($title), 'icon' => $icon, 'excerpt' => $excerpt, 'sort_order' => $i]);
        }

        foreach ([['Md. Rafiqul Islam', 'Lead Instructor, Licensing', 'BSc Nursing, MPH'], ['Farzana Yasmin', 'Instructor, Midwifery', 'BSc Midwifery, MSN'], ['Shahidul Alam', 'Instructor, Recruitment', 'Post Basic BSc, Nursing Supervisor'], ['Nusrat Jahan', 'Instructor, English and IELTS', 'MA English, IELTS 8.0']] as $i => [$n, $d, $q]) {
            TeamMember::create(['name' => $n, 'designation' => $d, 'qualification' => $q, 'group' => 'faculty', 'sort_order' => $i]);
        }
        TeamMember::create(['name' => 'Chairman', 'designation' => 'Founder and Chairman', 'group' => 'leadership']);

        foreach ([
            ['Sumaiya Akter', 'Diploma NSM, Rajshahi', 'BNMC Licensing passed, first attempt', 'The weekly model tests showed me exactly where I was weak. I passed the licensing exam on my first try.'],
            ['Md. Habibur Rahman', 'Senior Staff Nurse', 'Merit 34, Government recruitment 2025', 'The recruitment batch and the guide book covered almost every question pattern I saw in the exam.'],
            ['Rokeya Begum', 'Post Basic student', 'Post Basic admission, BSMMU', 'Classes were recorded, so I could study after my hospital duty. The teachers answered every doubt in the group.'],
        ] as $i => [$n, $r, $a, $q]) {
            Testimonial::create(['name' => $n, 'role' => $r, 'achievement' => $a, 'quote' => $q, 'sort_order' => $i]);
        }

        foreach ([
            ['admission', 'How do I enroll in a course?', 'Choose a course, create an account, fill in the admission form and send the fee by bKash, Nagad, Rocket or bank. Enter the transaction ID. Our team verifies it and opens your classes.'],
            ['admission', 'When will my classes open after payment?', 'Usually within a few hours during office time. You get a notification as soon as your enrollment is approved.'],
            ['lms', 'Can I watch classes on my phone?', 'Yes. The website works on any phone, and the same account will work on our Android app.'],
            ['exam', 'Are the model tests really free?', 'Yes. Public model tests are free. Enter your name and mobile number, take the test and see your result and merit position.'],
            ['books', 'Do you deliver books outside Dhaka?', 'Yes, all over Bangladesh. Cash on delivery is available. Delivery takes 2 to 4 days outside Dhaka.'],
            ['general', 'Where is your office?', 'House 12, Road 5, Dhanmondi, Dhaka. Open Saturday to Thursday, 9:00 AM to 8:00 PM.'],
        ] as $i => [$g, $q, $a]) {
            Faq::create(['group' => $g, 'question' => $q, 'answer' => $a, 'sort_order' => $i]);
        }

        foreach ([['12,000+', 'Students trained', 'users'], ['85%', 'Licensing pass rate', 'award'], ['250+', 'Model tests published', 'clipboard-check'], ['64', 'Districts reached', 'map-pin']] as $i => [$v, $l, $ic]) {
            Stat::create(['value' => $v, 'label' => $l, 'icon' => $ic, 'sort_order' => $i]);
        }

        foreach ([
            ['Privacy policy', 'privacy-policy', '<p>We collect only the information needed to run your account, courses, exams and orders: name, mobile number, email, academic details and payment references. We never sell personal data.</p><p>Payment proofs are stored privately and seen only by authorised staff. You can ask us to correct or delete your data by emailing support@smartvisionacademy.com.</p>'],
            ['Terms and conditions', 'terms', '<p>Course access is personal and may not be shared. Recordings, PDFs and exam questions are the property of Smart Vision Academy. Accounts that share content may be suspended without refund.</p>'],
            ['Refund policy', 'refund-policy', '<p>Course fees can be refunded in full before the batch starts. After the batch starts, refunds are considered case by case. Books can be returned within 7 days if damaged or wrong.</p>'],
            ['Delivery policy', 'delivery-policy', '<p>Inside Dhaka: 1 to 2 working days. Outside Dhaka: 2 to 4 working days. Cash on delivery is available all over Bangladesh.</p>'],
        ] as [$t, $slug, $body]) {
            Page::create(['title' => $t, 'slug' => $slug, 'body' => $body, 'is_system' => true, 'in_footer' => true]);
        }

        Coupon::create(['code' => 'WELCOME50', 'type' => 'fixed', 'value' => 50, 'min_amount' => 400, 'expires_at' => now()->addMonths(3)]);
    }

    /** One approved student so the LMS can be reviewed during UAT. */
    protected function demoStudent(array $courses, array $books): void
    {
        $student = User::create(['name' => 'Demo Student', 'phone' => '01800000000', 'email' => 'student@example.com', 'role' => 'student', 'status' => 'active', 'password' => Hash::make(env('SEED_STUDENT_PASSWORD', 'Student@2026')), 'institution' => 'Dhaka Nursing College', 'district' => 'Dhaka']);
        $course = $courses['BNMC-LIC-01'];
        Enrollment::create(['enrollment_no' => Numbering::enrollment(), 'user_id' => $student->id, 'course_id' => $course->id, 'batch_id' => $course->batches()->first()->id, 'status' => 'approved', 'amount' => $course->price(), 'payment_method' => 'bkash', 'sender_number' => '01800000000', 'transaction_id' => 'DEMO1234TRX', 'paid_at' => now()->subDays(3), 'access_starts_at' => now()->subDays(3), 'access_ends_at' => now()->addDays(177), 'verified_at' => now()->subDays(3), 'admission' => ['institution' => 'Dhaka Nursing College', 'bnmc_reg_no' => 'DEMO-0001']]);
        $other = $courses['ADM-PB-01'];
        Enrollment::create(['enrollment_no' => Numbering::enrollment(), 'user_id' => $student->id, 'course_id' => $other->id, 'status' => 'pending', 'amount' => $other->price(), 'payment_method' => 'nagad', 'sender_number' => '01800000000', 'transaction_id' => 'DEMO5678NGD', 'paid_at' => now()->subHours(2), 'admission' => ['institution' => 'Dhaka Nursing College']]);
    }
}
