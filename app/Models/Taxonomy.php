<?php

namespace App\Models;

/**
 * Lookup lists shared by forms, filters and the API.
 */
class Taxonomy
{
    public const COURSE_MODES = ['online' => 'Online', 'offline' => 'Offline (campus)', 'hybrid' => 'Hybrid'];

    public const BOOK_TYPES = [
        'textbook' => 'Textbook', 'guide' => 'Guide', 'question_bank' => 'Question Bank', 'model_test' => 'Model Test',
        'practical_record' => 'Practical / Clinical Record Book', 'lecture_sheet' => 'Lecture Sheet',
        'reference' => 'Reference', 'omr' => 'OMR Sheet',
    ];

    public const RESOURCE_TYPES = [
        'pdf' => 'Free PDF', 'sample_chapter' => 'Sample chapter', 'syllabus' => 'Syllabus', 'routine' => 'Routine',
        'video' => 'Video class', 'guideline' => 'Guideline', 'supplement' => 'Book supplement',
        'practice' => 'Practice material', 'model_test' => 'Model test', 'cv' => 'CV and career',
    ];

    public const ACCESS_LEVELS = [
        'public' => 'Public (anyone)', 'login' => 'Login required', 'course' => 'Enrolled course students', 'batch' => 'One batch only',
    ];

    public const NOTICE_CATEGORIES = [
        'general' => 'General', 'course' => 'Course', 'class' => 'Class', 'exam' => 'Exam', 'result' => 'Result',
        'book' => 'Book', 'job' => 'Nursing job', 'licensing' => 'Licensing', 'higher_education' => 'Higher education',
        'training' => 'Training', 'scholarship' => 'Scholarship',
    ];

    public const CAREER_TYPES = [
        'pathway' => 'Study pathway', 'scholarship' => 'Scholarship', 'opportunity' => 'Opportunity',
        'cv' => 'CV and interview', 'guide' => 'Guide', 'research' => 'Research',
    ];

    public const DEPARTMENTS = [
        'general' => 'General inquiry', 'coaching' => 'Admission and courses', 'publications' => 'Books and orders',
        'support' => 'Student support', 'career' => 'Career counselling', 'training' => 'Professional training',
        'research' => 'Research and consultancy', 'accounts' => 'Payments and invoices',
    ];

    /** Department => settings key holding its routing address. */
    public const DEPARTMENT_EMAIL = [
        'general' => 'email_info', 'coaching' => 'email_coaching', 'publications' => 'email_publications',
        'support' => 'email_support', 'career' => 'email_career', 'training' => 'email_training',
        'research' => 'email_research', 'accounts' => 'email_accounts',
    ];

    public const INQUIRY_STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'in_progress' => 'In progress', 'closed' => 'Closed', 'spam' => 'Spam'];

    public const TRAINING_CATEGORIES = ['clinical' => 'Clinical and Patient Care Skills', 'research' => 'Research and Data Skills', 'teaching' => 'Teaching and Leadership', 'digital' => 'Digital and Workplace Skills'];

    public const TRAINING_MODES = ['online' => 'Online', 'offline' => 'Offline (campus)', 'hybrid' => 'Hybrid'];

    public const PURPOSES = ['admission' => 'Admission', 'jobs' => 'Jobs', 'academic' => 'Academic', 'licensing' => 'Licensing', 'career' => 'Career', 'research' => 'Research'];

    public const SERVICE_GROUPS = ['career' => 'Career Guidance', 'higher_education' => 'Higher Education', 'research' => 'Research and Consultancy'];

    public const NEWS_TYPES = ['news' => 'News', 'video' => 'Videos and vlogs', 'event' => 'Events', 'social' => 'Social activities'];

    public const LESSON_TYPES = [
        'video' => 'Recorded video', 'live' => 'Live class', 'pdf' => 'PDF / lecture sheet', 'note' => 'Text note',
        'assignment' => 'Assignment', 'practice' => 'Practice questions', 'exam' => 'Exam link',
    ];

    public const DISTRICTS = [
        'Dhaka', 'Chattogram', 'Rajshahi', 'Khulna', 'Barishal', 'Sylhet', 'Rangpur', 'Mymensingh', 'Bagerhat', 'Bandarban',
        'Barguna', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapainawabganj', 'Chuadanga', 'Cumilla', "Cox's Bazar",
        'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokati',
        'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat',
        'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj', 'Naogaon', 'Narail', 'Narayanganj',
        'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur',
        'Rajbari', 'Rangamati', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Tangail', 'Thakurgaon',
    ];
}
