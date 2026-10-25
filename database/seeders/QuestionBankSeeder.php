<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Paper;
use App\Models\Programme;
use App\Models\QbCategory;
use App\Models\QbInstitution;
use App\Models\QbPost;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Question Bank & Practice demo data: the category tree, institutions, posts and
 * one paper per acceptance case (Nurse, Midwife, BCS, Academic, Admission) plus a
 * clearly labelled licensing model set. Some questions repeat across papers so the
 * subject view can group them once and list every source exam.
 * Demo content for staging; replace with verified papers. Idempotent.
 */
class QuestionBankSeeder extends Seeder
{
    /** group => [slug => [English, Bangla]] */
    private const CATEGORIES = [
        'admission' => [
            'adm-diploma-nursing' => ['Diploma Nursing', 'ডিপ্লোমা নার্সিং'],
            'adm-diploma-midwifery' => ['Diploma Midwifery', 'ডিপ্লোমা মিডওয়াইফারি'],
            'adm-bsc-nursing' => ['B.Sc Nursing', 'বিএসসি নার্সিং'],
            'adm-post-basic' => ['Post Basic Nursing/Midwifery', 'পোস্ট বেসিক নার্সিং/মিডওয়াইফারি'],
            'adm-msn' => ['MSN', 'এমএসএন'],
            'adm-mph' => ['MPH', 'এমপিএইচ'],
        ],
        'jobs' => [
            'jobs-govt-nurse' => ['Government Nurse', 'সরকারি নার্স'],
            'jobs-govt-midwife' => ['Government Midwife', 'সরকারি মিডওয়াইফ'],
            'jobs-bcs' => ['BCS', 'বিসিএস'],
            'jobs-psc' => ['PSC Non-Cadre', 'পিএসসি নন-ক্যাডার'],
            'jobs-ministry' => ['Ministries and Departments', 'মন্ত্রণালয় ও অধিদপ্তর'],
            'jobs-autonomous' => ['Autonomous Organisations', 'স্বায়ত্তশাসিত প্রতিষ্ঠান'],
            'jobs-ngo' => ['NGO and Private', 'এনজিও ও বেসরকারি'],
        ],
        'academic' => [
            'academic-diploma-nsm' => ['Diploma in Nursing Science and Midwifery', 'ডিপ্লোমা ইন নার্সিং সায়েন্স অ্যান্ড মিডওয়াইফারি'],
            'academic-diploma-mw' => ['Diploma in Midwifery', 'ডিপ্লোমা ইন মিডওয়াইফারি'],
            'academic-bsc' => ['B.Sc in Nursing', 'বিএসসি ইন নার্সিং'],
            'academic-pb-nursing' => ['Post Basic B.Sc in Nursing', 'পোস্ট বেসিক বিএসসি ইন নার্সিং'],
            'academic-pb-midwifery' => ['Post Basic B.Sc in Midwifery', 'পোস্ট বেসিক বিএসসি ইন মিডওয়াইফারি'],
            'academic-msn' => ['MSN', 'এমএসএন'],
            'academic-mph' => ['MPH', 'এমপিএইচ'],
        ],
        'licensing' => [
            'lic-bnmc-nursing' => ['BNMC Nursing', 'বিএনএমসি নার্সিং'],
            'lic-bnmc-midwifery' => ['BNMC Midwifery', 'বিএনএমসি মিডওয়াইফারি'],
            'lic-nclex' => ['NCLEX', 'NCLEX'],
            'lic-prometric' => ['Prometric', 'Prometric'],
        ],
    ];

    /**
     * Second level under a top-level category: BCS by number (stage lives on the
     * paper), licensing by exam type. parent slug => [slug => [English, Bangla]]
     */
    private const CHILDREN = [
        'jobs-bcs' => [
            'bcs-46' => ['46th BCS', '৪৬তম বিসিএস'],
            'bcs-45' => ['45th BCS', '৪৫তম বিসিএস'],
        ],
        'lic-bnmc-nursing' => [
            'lic-bnmc-diploma-nursing' => ['Diploma Nursing licensing exam', 'ডিপ্লোমা নার্সিং লাইসেন্সিং পরীক্ষা'],
            'lic-bnmc-bsc-nursing' => ['B.Sc Nursing licensing exam', 'বিএসসি নার্সিং লাইসেন্সিং পরীক্ষা'],
        ],
        'lic-bnmc-midwifery' => [
            'lic-bnmc-diploma-midwifery' => ['Diploma Midwifery licensing exam', 'ডিপ্লোমা মিডওয়াইফারি লাইসেন্সিং পরীক্ষা'],
        ],
        'lic-nclex' => [
            'lic-nclex-rn' => ['NCLEX-RN', 'NCLEX-RN'],
            'lic-nclex-pn' => ['NCLEX-PN', 'NCLEX-PN'],
        ],
        'lic-prometric' => [
            'lic-prometric-dha' => ['DHA (Dubai)', 'DHA (দুবাই)'],
            'lic-prometric-doh' => ['DOH (Abu Dhabi)', 'DOH (আবুধাবি)'],
            'lic-prometric-scfhs' => ['SCFHS (Saudi Arabia)', 'SCFHS (সৌদি আরব)'],
        ],
    ];

    /** slug => [English, Bangla, short, kind] */
    private const INSTITUTIONS = [
        'bpsc' => ['Bangladesh Public Service Commission', 'বাংলাদেশ সরকারি কর্ম কমিশন', 'BPSC', 'commission'],
        'dgnm' => ['Directorate General of Nursing and Midwifery', 'নার্সিং ও মিডওয়াইফারি অধিদপ্তর', 'DGNM', 'directorate'],
        'dghs' => ['Directorate General of Health Services', 'স্বাস্থ্য অধিদপ্তর', 'DGHS', 'directorate'],
        'mohfw' => ['Ministry of Health and Family Welfare', 'স্বাস্থ্য ও পরিবার কল্যাণ মন্ত্রণালয়', 'MoHFW', 'ministry'],
        'bnmc' => ['Bangladesh Nursing and Midwifery Council', 'বাংলাদেশ নার্সিং ও মিডওয়াইফারি কাউন্সিল', 'BNMC', 'council'],
        'du' => ['University of Dhaka', 'ঢাকা বিশ্ববিদ্যালয়', 'DU', 'university'],
        'dnc' => ['Dhaka Nursing College', 'ঢাকা নার্সিং কলেজ', 'DNC', 'college'],
        'brac' => ['BRAC', 'ব্র্যাক', 'BRAC', 'ngo'],
    ];

    /** slug => [English, Bangla, group] */
    private const POSTS = [
        'senior-staff-nurse' => ['Senior Staff Nurse', 'সিনিয়র স্টাফ নার্স', 'nurse'],
        'midwife' => ['Midwife', 'মিডওয়াইফ', 'midwife'],
        'nursing-instructor' => ['Nursing Instructor', 'নার্সিং ইন্সট্রাক্টর', 'nurse'],
        'public-health-nurse' => ['Public Health Nurse', 'পাবলিক হেলথ নার্স', 'nurse'],
        'staff-nurse-private' => ['Staff Nurse (NGO/Private)', 'স্টাফ নার্স (এনজিও/বেসরকারি)', 'nurse'],
    ];

    /** key => [subject, topic, question, options, correct, explanation, fact_date] */
    private const MCQ = [
        'gk1' => ['General Knowledge', 'বাংলাদেশ বিষয়াবলি', 'বাংলাদেশের জাতীয় সংসদের মোট আসন সংখ্যা কত?', ['৩০০টি', '৩৩০টি', '৩৫০টি', '৪০০টি'], 2, 'সরাসরি নির্বাচিত ৩০০টি এবং সংরক্ষিত নারী আসন ৫০টি মিলিয়ে মোট ৩৫০টি।', null],
        'gk2' => ['General Knowledge', 'সাহিত্য ও সংস্কৃতি', '"শাহনামা" কোন কবির রচনা?', ['হাফেজ', 'জামী', 'ফেরদৌসী', 'ওমর খৈয়াম'], 2, 'পারস্যের কবি ফেরদৌসী শাহনামা রচনা করেন।', null],
        'gk3' => ['General Knowledge', 'আন্তর্জাতিক বিষয়াবলি', 'বিশ্ব স্বাস্থ্য সংস্থার (WHO) সদর দপ্তর কোথায়?', ['নিউইয়র্ক', 'জেনেভা', 'প্যারিস', 'রোম'], 1, 'WHO-এর সদর দপ্তর সুইজারল্যান্ডের জেনেভায়।', null],
        'gk4' => ['General Knowledge', 'বাংলাদেশ বিষয়াবলি', 'মুক্তিযুদ্ধের সময় বাংলাদেশকে কয়টি সেক্টরে ভাগ করা হয়েছিল?', ['৯টি', '১১টি', '১৩টি', '১৫টি'], 1, 'মুক্তিযুদ্ধের সময় দেশকে ১১টি সেক্টরে ভাগ করা হয়।', null],
        'gk5' => ['General Knowledge', 'আন্তর্জাতিক বিষয়াবলি', 'আন্তর্জাতিক নার্স দিবস কবে পালিত হয়?', ['৮ মার্চ', '১২ মে', '৭ এপ্রিল', '১ ডিসেম্বর'], 1, 'ফ্লোরেন্স নাইটিঙ্গেলের জন্মদিন ১২ মে আন্তর্জাতিক নার্স দিবস।', null],
        'gk6' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'জাতিসংঘের বর্তমান সদস্য রাষ্ট্র কয়টি?', ['১৯১টি', '১৯২টি', '১৯৩টি', '১৯৫টি'], 2, 'জাতিসংঘের সদস্য রাষ্ট্র ১৯৩টি (তারিখ অনুযায়ী যাচাই করুন)।', '2026-01-01'],
        'gk7' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'বিশ্ব স্বাস্থ্য দিবস প্রতি বছর কোন তারিখে পালিত হয়?', ['৭ এপ্রিল', '৩১ মে', '১ ডিসেম্বর', '১০ অক্টোবর'], 0, 'WHO প্রতিষ্ঠার দিন ৭ এপ্রিল বিশ্ব স্বাস্থ্য দিবস।', '2026-04-07'],
        'gk8' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'প্যারিস অলিম্পিক ২০২৪-এ পদক তালিকায় শীর্ষে ছিল কোন দেশ?', ['যুক্তরাষ্ট্র', 'চীন', 'জাপান', 'ফ্রান্স'], 0, 'যুক্তরাষ্ট্র ৪০টি স্বর্ণসহ সবচেয়ে বেশি পদক পেয়ে শীর্ষে ছিল; চীনও ৪০টি স্বর্ণ পায়।', '2024-08-11'],
        'gk9' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'বিশ্ব স্বাস্থ্য সংস্থা কোন বছর বাংলাদেশকে জনস্বাস্থ্য সমস্যা হিসেবে কালাজ্বর নির্মূলকারী প্রথম দেশের স্বীকৃতি দেয়?', ['২০২১', '২০২২', '২০২৩', '২০২৪'], 2, 'অক্টোবর ২০২৩ সালে WHO এই স্বীকৃতি দেয়।', '2023-10-31'],
        'gk10' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', '২০২৪ সালের নোবেল শান্তি পুরস্কার পায় কোন সংগঠন?', ['নিহন হিদানকিও', 'ICAN', 'বিশ্ব খাদ্য কর্মসূচি', 'রেড ক্রস'], 0, 'পারমাণবিক বোমা থেকে বেঁচে যাওয়া জাপানিদের সংগঠন নিহন হিদানকিও ২০২৪ সালে পুরস্কার পায়।', '2024-10-11'],
        'gk11' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'আইসিসি টি-টোয়েন্টি বিশ্বকাপ ২০২৪-এর চ্যাম্পিয়ন দল কোনটি?', ['ভারত', 'দক্ষিণ আফ্রিকা', 'অস্ট্রেলিয়া', 'ইংল্যান্ড'], 0, 'ফাইনালে ভারত দক্ষিণ আফ্রিকাকে ৭ রানে হারায়।', '2024-06-29'],
        'gk12' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'জাতিসংঘের বর্তমান মহাসচিব কে?', ['আন্তোনিও গুতেরেস', 'বান কি মুন', 'কফি আনান', 'আমিনা জে. মোহাম্মদ'], 0, 'আন্তোনিও গুতেরেস ২০১৭ সাল থেকে মহাসচিব; দ্বিতীয় মেয়াদ ৩১ ডিসেম্বর ২০২৬ পর্যন্ত। তারিখ অনুযায়ী যাচাই করো।', '2026-01-01'],
        'gk13' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'বিশ্ব স্বাস্থ্য দিবস ২০২৫-এর প্রতিপাদ্য কী ছিল?', ['Healthy beginnings, hopeful futures', 'My health, my right', 'Health for All', 'Our planet, our health'], 0, '২০২৫ সালের প্রতিপাদ্য মা ও নবজাতকের স্বাস্থ্য নিয়ে: Healthy beginnings, hopeful futures।', '2025-04-07'],
        'gk14' => ['General Knowledge', 'সাম্প্রতিক বিষয়াবলি', 'ফিফা বিশ্বকাপ ২০২৬-এর যৌথ আয়োজক নয় কোন দেশ?', ['যুক্তরাষ্ট্র', 'কানাডা', 'মেক্সিকো', 'ব্রাজিল'], 3, 'যুক্তরাষ্ট্র, কানাডা ও মেক্সিকো যৌথভাবে ২০২৬ বিশ্বকাপ আয়োজন করে।', '2026-06-11'],
        'gk15' => ['General Knowledge', 'বাংলাদেশ বিষয়াবলি', 'বাংলাদেশের অষ্টম পঞ্চবার্ষিক পরিকল্পনার মেয়াদ কোনটি?', ['২০১৬-২০২০', 'জুলাই ২০২০ থেকে জুন ২০২৫', '২০২১-২০২৬', '২০২৫-২০৩০'], 1, 'অষ্টম পঞ্চবার্ষিক পরিকল্পনা জুলাই ২০২০ থেকে জুন ২০২৫ পর্যন্ত।', '2020-07-01'],
        'bn1' => ['Bangla', 'বাংলা সাহিত্য', 'বাংলা ভাষার আদি নিদর্শন কোনটি?', ['চর্যাপদ', 'শ্রীকৃষ্ণকীর্তন', 'মঙ্গলকাব্য', 'বৈষ্ণব পদাবলী'], 0, 'চর্যাপদ বাংলা ভাষা ও সাহিত্যের প্রাচীনতম নিদর্শন।', null],
        'bn2' => ['Bangla', 'বাংলা সাহিত্য', '"অগ্নিবীণা" কাব্যগ্রন্থের রচয়িতা কে?', ['রবীন্দ্রনাথ ঠাকুর', 'কাজী নজরুল ইসলাম', 'জীবনানন্দ দাশ', 'মাইকেল মধুসূদন দত্ত'], 1, 'অগ্নিবীণা কাজী নজরুল ইসলামের প্রথম কাব্যগ্রন্থ (১৯২২)।', null],
        'bn3' => ['Bangla', 'বাংলা ব্যাকরণ', '"সূর্য" শব্দের সমার্থক শব্দ কোনটি?', ['শশী', 'ভানু', 'অনল', 'অম্বু'], 1, 'ভানু অর্থ সূর্য; শশী অর্থ চাঁদ।', null],
        'en1' => ['English', 'Vocabulary', 'Choose the correct synonym of "Abundant".', ['Scarce', 'Plentiful', 'Rare', 'Tiny'], 1, 'Abundant means existing in large quantities, that is plentiful.', null],
        'en2' => ['English', 'Grammar', 'Choose the correct indirect form: He said, "I am tired."', ['He said that he is tired.', 'He said that he was tired.', 'He told that he was tired.', 'He says he was tired.'], 1, 'Present tense in reported speech moves back to past: am becomes was.', null],
        'en3' => ['English', 'Spelling', 'Which one is correctly spelt?', ['Occassion', 'Occasion', 'Ocassion', 'Ocasion'], 1, 'Occasion has double c and single s.', null],
        'nf1' => ['Fundamentals of Nursing', 'Vital signs', 'What is the normal adult respiratory rate per minute?', ['8 to 10', '12 to 20', '24 to 30', '30 to 40'], 1, 'A healthy adult breathes 12 to 20 times per minute at rest.', null],
        'nf2' => ['Fundamentals of Nursing', 'Infection control', 'The most effective way to prevent hospital-acquired infection is:', ['Wearing a mask', 'Hand washing', 'Using antibiotics', 'Isolating every patient'], 1, 'Hand hygiene is the single most effective measure against cross-infection.', null],
        'nf3' => ['Fundamentals of Nursing', 'Positioning', 'Which position is best for a patient with difficulty in breathing?', ['Supine', 'Prone', 'Fowler\'s', 'Trendelenburg'], 2, 'Fowler\'s position lets the diaphragm descend and eases breathing.', null],
        'nf4' => ['Fundamentals of Nursing', 'Vital signs', 'Normal adult oral body temperature is about:', ['35.0 °C', '37.0 °C', '38.5 °C', '39.5 °C'], 1, 'Normal oral temperature is around 37 °C (98.6 °F).', null],
        'ms1' => ['Medical-Surgical Nursing', 'Endocrine', 'A diabetic patient shows sweating, tremor and confusion. The likely cause is:', ['Hyperglycaemia', 'Hypoglycaemia', 'Ketoacidosis', 'Hypertension'], 1, 'Sweating, tremor and confusion are classic signs of low blood sugar.', null],
        'ms2' => ['Medical-Surgical Nursing', 'Fluid and electrolytes', 'Which electrolyte imbalance is most dangerous for cardiac rhythm?', ['Sodium', 'Potassium', 'Calcium', 'Chloride'], 1, 'High or low potassium can cause fatal arrhythmias.', null],
        'ms3' => ['Medical-Surgical Nursing', 'Post-operative care', 'The first priority when a post-operative patient arrives in the ward is to:', ['Give food', 'Maintain the airway', 'Check the dressing', 'Record intake'], 1, 'Airway comes first (ABC) in every post-operative assessment.', null],
        'mw1' => ['Midwifery', 'Antenatal care', 'The normal duration of pregnancy is about:', ['36 weeks', '40 weeks', '42 weeks', '44 weeks'], 1, 'Term pregnancy lasts about 40 weeks (280 days) from the last menstrual period.', null],
        'mw2' => ['Midwifery', 'Labour', 'Which hormone causes uterine contraction during labour?', ['Progesterone', 'Oxytocin', 'Prolactin', 'Oestrogen'], 1, 'Oxytocin from the posterior pituitary stimulates uterine contractions.', null],
        'mw3' => ['Midwifery', 'Newborn care', 'The APGAR score is assessed at:', ['1 and 5 minutes', '10 and 20 minutes', '1 hour', '24 hours'], 0, 'APGAR is scored at 1 and 5 minutes after birth.', null],
        'mw4' => ['Midwifery', 'Postnatal care', 'Postpartum haemorrhage is blood loss of more than ___ after vaginal delivery.', ['200 ml', '300 ml', '500 ml', '1000 ml'], 2, 'PPH is blood loss of 500 ml or more after vaginal birth.', null],
        'ph1' => ['Pharmacology', 'Antidotes', 'The antidote of paracetamol poisoning is:', ['Atropine', 'N-acetylcysteine', 'Naloxone', 'Vitamin K'], 1, 'N-acetylcysteine replenishes glutathione and protects the liver.', null],
        'ph2' => ['Pharmacology', 'Routes of drug administration', 'Insulin is usually given by which route?', ['Oral', 'Subcutaneous', 'Rectal', 'Inhalation only'], 1, 'Insulin is a protein broken down in the gut, so it is given subcutaneously.', null],
        'ch1' => ['Community Health Nursing', 'Immunisation', 'EPI in Bangladesh stands for:', ['Expanded Programme on Immunization', 'Essential Programme on Infection', 'Emergency Plan for Infants', 'Extended Primary Immunity'], 0, 'EPI is the Expanded Programme on Immunization.', null],
        'ch2' => ['Community Health Nursing', 'Immunisation', 'BCG vaccine protects against:', ['Polio', 'Tuberculosis', 'Measles', 'Tetanus'], 1, 'BCG gives protection against tuberculosis, especially in children.', null],
    ];

    /** key => [subject, topic, question, marks, model answer, guidance] */
    private const WRITTEN = [
        'w1' => ['Fundamentals of Nursing', 'Nursing process', 'Define nursing process. Describe its steps with an example.', 10, "Nursing process is a systematic, patient-centred method of planning and giving care.\n1. Assessment: collect subjective and objective data.\n2. Nursing diagnosis: identify the actual or potential problem.\n3. Planning: set goals and choose interventions.\n4. Implementation: carry out the planned care.\n5. Evaluation: check whether goals were met and revise the plan.", 'Start with a one-line definition. Write the five steps as headings with two or three points each, then add a short example (for example a patient with fever). About 1.5 pages.'],
        'w2' => ['Midwifery', 'Labour', 'Write the active management of the third stage of labour.', 10, "1. Give oxytocin 10 IU IM within one minute of birth.\n2. Controlled cord traction with counter-pressure on the uterus.\n3. Uterine massage after the placenta is delivered.\n4. Examine the placenta and membranes for completeness.\n5. Monitor bleeding, pulse and blood pressure.", 'Name the three components first, then explain each. Mention why it prevents postpartum haemorrhage.'],
        'w3' => ['Medical-Surgical Nursing', 'Endocrine', 'Describe the nursing management of a patient with diabetes mellitus.', 10, 'Monitor blood glucose; give insulin or oral drugs as ordered; diabetic diet counselling; foot care; watch for hypo- and hyperglycaemia; patient and family education.', 'Organise under assessment, care, education and complications.'],
        'bw1' => ['Bangla', 'রচনা', 'বাংলাদেশের প্রাথমিক স্বাস্থ্যসেবায় কমিউনিটি ক্লিনিকের ভূমিকা বিষয়ে একটি রচনা লেখো।', 40, "ভূমিকা: গ্রামীণ মানুষের দোরগোড়ায় স্বাস্থ্যসেবা পৌঁছাতে কমিউনিটি ক্লিনিক।\nপ্রেক্ষাপট: প্রায় ছয় হাজার মানুষের জন্য একটি ক্লিনিক।\nসেবা: মা ও শিশুস্বাস্থ্য, টিকা, পরিবার পরিকল্পনা, প্রাথমিক চিকিৎসা, রেফারেল।\nসাফল্য: মাতৃমৃত্যু ও শিশুমৃত্যু হ্রাস, আন্তর্জাতিক স্বীকৃতি।\nসীমাবদ্ধতা: জনবল, ওষুধ সরবরাহ, তদারকি।\nসুপারিশ ও উপসংহার।", 'শিরোনামসহ অনুচ্ছেদে ভাগ করে লেখো। তথ্য ও উদাহরণ দাও, শেষে নিজের সুপারিশ রাখো। প্রায় চার পৃষ্ঠা।'],
        'bw2' => ['English', 'Composition', 'Write a composition on "Universal Health Coverage in Bangladesh".', 30, "Introduction: what universal health coverage means.\nCurrent picture: public facilities, community clinics, out-of-pocket spending.\nChallenges: financing, workforce, urban-rural gap.\nWay forward: health insurance, more nurses and midwives, digital records.\nConclusion.", 'Use clear paragraphs with a heading for each part. Support points with one or two facts. About 500 words.'],
        'bw3' => ['General Knowledge', 'আন্তর্জাতিক বিষয়াবলি', 'টেকসই উন্নয়ন লক্ষ্যমাত্রা (SDG) ৩-এর প্রধান লক্ষ্যগুলো উল্লেখ করো।', 10, "SDG ৩: সকল বয়সের মানুষের সুস্বাস্থ্য ও কল্যাণ নিশ্চিত করা।\n১. মাতৃমৃত্যু প্রতি লাখ জীবিত জন্মে ৭০-এর নিচে নামানো।\n২. নবজাতক ও পাঁচ বছরের কম শিশুর প্রতিরোধযোগ্য মৃত্যু বন্ধ করা।\n৩. এইডস, যক্ষ্মা, ম্যালেরিয়া ও অবহেলিত রোগের মহামারি নির্মূল।\n৪. অসংক্রামক রোগে অকালমৃত্যু এক-তৃতীয়াংশ কমানো।\n৫. সর্বজনীন স্বাস্থ্য সুরক্ষা অর্জন।", 'লক্ষ্যটি এক লাইনে লেখো, তারপর পাঁচটি টার্গেট সংখ্যা দিয়ে উল্লেখ করো।'],
        'w4' => ['Community Health Nursing', 'Primary health care', 'Write five elements of primary health care.', 5, 'Health education, food supply and nutrition, safe water and sanitation, maternal and child health with family planning, immunisation.', 'Five clear points with one line each.'],
    ];

    public function run(): void
    {
        $cat = [];
        $gi = 0;
        foreach (self::CATEGORIES as $group => $items) {
            $i = 0;
            foreach ($items as $slug => [$en, $bn]) {
                $cat[$slug] = QbCategory::updateOrCreate(['slug' => $slug], ['group' => $group, 'name' => $en, 'name_bn' => $bn, 'sort_order' => $gi * 20 + $i++, 'is_active' => true])->id;
            }
            $gi++;
        }
        $parents = QbCategory::whereIn('slug', array_keys(self::CHILDREN))->get()->keyBy('slug');
        foreach (self::CHILDREN as $parentSlug => $items) {
            $parent = $parents->get($parentSlug);
            $i = 0;
            foreach ($items as $slug => [$en, $bn]) {
                $cat[$slug] = QbCategory::updateOrCreate(['slug' => $slug], ['parent_id' => $parent->id, 'group' => $parent->group, 'name' => $en, 'name_bn' => $bn, 'sort_order' => $i++, 'is_active' => true])->id;
            }
        }

        $inst = [];
        $i = 0;
        foreach (self::INSTITUTIONS as $slug => [$en, $bn, $short, $kind]) {
            $inst[$slug] = QbInstitution::updateOrCreate(['slug' => $slug], ['name' => $en, 'name_bn' => $bn, 'short_name' => $short, 'kind' => $kind, 'sort_order' => $i++, 'is_active' => true])->id;
        }

        $post = [];
        $i = 0;
        foreach (self::POSTS as $slug => [$en, $bn, $group]) {
            $post[$slug] = QbPost::updateOrCreate(['slug' => $slug], ['name' => $en, 'name_bn' => $bn, 'group' => $group, 'sort_order' => $i++, 'is_active' => true])->id;
        }

        $subjects = Subject::pluck('id', 'name');
        $q = [];
        foreach (self::MCQ as $key => [$subject, $topic, $text, $options, $correct, $explanation, $factDate]) {
            $q[$key] = Question::updateOrCreate(['question' => $text], [
                'subject_id' => $subjects[$subject] ?? null, 'topic' => $topic, 'type' => 'mcq', 'options' => $options, 'correct_option' => $correct,
                'explanation' => $explanation, 'explanation_reviewed' => true, 'fact_date' => $factDate, 'marks' => 1, 'difficulty' => 'medium',
                'track' => in_array($subject, ['Midwifery'], true) ? 'midwifery' : (in_array($subject, ['General Knowledge', 'Bangla', 'English'], true) ? 'govt_job' : 'nursing_exam'),
                'is_active' => true,
            ])->id;
        }
        foreach (self::WRITTEN as $key => [$subject, $topic, $text, $marks, $model, $guide]) {
            $q[$key] = Question::updateOrCreate(['question' => $text], [
                'subject_id' => $subjects[$subject] ?? null, 'topic' => $topic, 'type' => 'written', 'marks' => $marks,
                'model_answer' => $model, 'answer_guidance' => $guide, 'explanation_reviewed' => true, 'difficulty' => 'medium', 'is_active' => true,
            ])->id;
        }

        $programme = fn (string $short) => Programme::where('short_name', $short)->value('id');
        $year = fn (?int $programmeId, string $name) => $programmeId ? AcademicYear::where('programme_id', $programmeId)->where('name', $name)->value('id') : null;
        $bsc = $programme('BSc Basic');
        $courseId = Course::where('code', 'BNMC-LIC-01')->value('id') ?? Course::value('id');
        $dmw = $programme('Diploma Midwifery');

        $papers = [
            [
                'slug' => 'bpsc-senior-staff-nurse-mcq-2024', 'title' => 'বাংলাদেশ সরকারি কর্ম কমিশন: সিনিয়র স্টাফ নার্স নিয়োগ পরীক্ষা (MCQ) ২০২৪',
                'title_en' => 'BPSC Senior Staff Nurse Recruitment MCQ 2024', 'inst' => 'bpsc', 'posts' => ['senior-staff-nurse'], 'cats' => ['jobs-govt-nurse', 'jobs-psc'],
                'year' => 2024, 'exam_date' => '2024-05-30', 'paper_type' => 'mcq', 'original_marks' => 100, 'original_minutes' => 60, 'origin' => 'previous',
                'source_note' => 'Published question paper, BPSC, 30 May 2024.', 'is_featured' => true,
                'sections' => ['সাধারণ জ্ঞান' => ['gk1', 'gk2', 'gk3', 'gk5'], 'বাংলা' => ['bn1', 'bn2'], 'English' => ['en1', 'en2'], 'Nursing' => ['nf1', 'nf2', 'nf3', 'ms1', 'ms2', 'ph1', 'ch2']],
            ],
            [
                'slug' => 'dgnm-midwife-recruitment-mcq-2023', 'title' => 'নার্সিং ও মিডওয়াইফারি অধিদপ্তর: মিডওয়াইফ নিয়োগ পরীক্ষা (MCQ) ২০২৩',
                'title_en' => 'DGNM Midwife Recruitment MCQ 2023', 'inst' => 'dgnm', 'posts' => ['midwife'], 'cats' => ['jobs-govt-midwife'],
                'year' => 2023, 'exam_date' => '2023-09-02', 'paper_type' => 'mcq', 'original_marks' => 70, 'original_minutes' => 60, 'origin' => 'previous',
                'source_note' => 'Published question paper, DGNM, 2 September 2023.', 'is_featured' => true,
                'sections' => ['সাধারণ জ্ঞান' => ['gk4', 'gk5'], 'English' => ['en3'], 'Midwifery' => ['mw1', 'mw2', 'mw3', 'mw4'], 'Community Health' => ['ch1', 'ch2']],
            ],
            [
                'slug' => '46th-bcs-preliminary-test', 'title' => '৪৬তম বিসিএস প্রিলিমিনারি টেস্ট',
                'title_en' => '46th BCS Preliminary Test', 'inst' => 'bpsc', 'posts' => [], 'cats' => ['bcs-46'], 'stage' => 'preliminary',
                'year' => 2024, 'exam_date' => '2024-04-26', 'paper_type' => 'mcq', 'original_marks' => 200, 'original_minutes' => 120, 'origin' => 'previous',
                'source_note' => 'Published question paper, BPSC, 26 April 2024 (selected questions).',
                'sections' => ['বাংলা' => ['bn1', 'bn2', 'bn3'], 'English' => ['en1', 'en2', 'en3'], 'সাধারণ জ্ঞান' => ['gk1', 'gk2', 'gk4', 'gk6']],
            ],
            [
                'slug' => 'bsc-nursing-2nd-year-medical-surgical-2023', 'title' => 'বিএসসি ইন নার্সিং ২য় বর্ষ চূড়ান্ত পরীক্ষা: মেডিকেল-সার্জিক্যাল নার্সিং ২০২৩',
                'title_en' => 'B.Sc in Nursing 2nd Year Final: Medical-Surgical Nursing 2023', 'inst' => 'du', 'examiner' => 'dnc', 'posts' => [], 'cats' => ['academic-bsc'],
                'programme_id' => $bsc, 'academic_year_id' => $year($bsc, '2nd Year'), 'subject' => 'Medical-Surgical Nursing', 'session' => '2022-23',
                'year' => 2023, 'exam_date' => '2023-11-12', 'paper_type' => 'mixed', 'original_marks' => 100, 'original_minutes' => 180, 'origin' => 'previous',
                'source_note' => 'University of Dhaka, Faculty of Medicine, B.Sc in Nursing 2nd year final examination 2023, held at Dhaka Nursing College.', 'is_featured' => true,
                'sections' => ['MCQ' => ['ms1', 'ms2', 'ms3', 'ph2'], 'Written' => ['w3', 'w1']],
            ],
            [
                'slug' => 'diploma-nursing-admission-2024-25', 'title' => 'ডিপ্লোমা ইন নার্সিং সায়েন্স অ্যান্ড মিডওয়াইফারি ভর্তি পরীক্ষা ২০২৪-২৫',
                'title_en' => 'Diploma in Nursing Science and Midwifery Admission Test 2024-25', 'inst' => 'dgnm', 'posts' => [], 'cats' => ['adm-diploma-nursing'],
                'session' => '2024-25', 'year' => 2024, 'exam_date' => '2024-12-20', 'paper_type' => 'mcq', 'original_marks' => 100, 'original_minutes' => 60, 'origin' => 'previous',
                'source_note' => 'Published admission test, DGNM, 20 December 2024.', 'is_featured' => true,
                'sections' => ['বাংলা' => ['bn1', 'bn3'], 'English' => ['en1', 'en3'], 'সাধারণ জ্ঞান' => ['gk3', 'gk5'], 'Science' => ['nf1', 'nf4']],
            ],
            [
                'slug' => 'bnmc-licensing-practice-fundamentals', 'title' => 'বিএনএমসি লাইসেন্সিং অনুশীলন সেট: ফান্ডামেন্টালস অব নার্সিং',
                'title_en' => 'BNMC Licensing Practice Set: Fundamentals of Nursing', 'inst' => null, 'posts' => [], 'cats' => ['lic-bnmc-diploma-nursing'], 'subject' => 'Fundamentals of Nursing',
                'year' => 2026, 'paper_type' => 'mcq', 'original_marks' => 7, 'original_minutes' => 10, 'origin' => 'model',
                'source_note' => 'Smart Vision model question set. Not a past BNMC paper.',
                'sections' => ['Fundamentals' => ['nf1', 'nf2', 'nf3', 'nf4'], 'Pharmacology' => ['ph1', 'ph2'], 'Medical-Surgical' => ['ms3']],
            ],
            [
                'slug' => 'bpsc-senior-staff-nurse-written-2023', 'title' => 'বাংলাদেশ সরকারি কর্ম কমিশন: সিনিয়র স্টাফ নার্স লিখিত পরীক্ষা ২০২৩',
                'title_en' => 'BPSC Senior Staff Nurse Written 2023', 'inst' => 'bpsc', 'posts' => ['senior-staff-nurse'], 'cats' => ['jobs-govt-nurse', 'jobs-psc'], 'stage' => 'written',
                'year' => 2023, 'exam_date' => '2023-12-09', 'paper_type' => 'written', 'original_marks' => 100, 'original_minutes' => 180, 'origin' => 'reconstructed',
                'source_note' => 'Reconstructed from candidates after the exam. Wording may differ from the original.',
                'sections' => ['Written' => ['w1', 'w2', 'w4']],
            ],
            [
                'slug' => 'diploma-midwifery-2nd-year-midwifery-2024', 'title' => 'ডিপ্লোমা ইন মিডওয়াইফারি ২য় বর্ষ: মিডওয়াইফারি ২০২৪',
                'title_en' => 'Diploma in Midwifery 2nd Year: Midwifery 2024', 'inst' => 'bnmc', 'examiner' => 'dnc', 'posts' => [], 'cats' => ['academic-diploma-mw'],
                'programme_id' => $dmw, 'academic_year_id' => $year($dmw, '2nd Year'), 'subject' => 'Midwifery', 'session' => '2023-24',
                'year' => 2024, 'exam_date' => '2024-08-18', 'paper_type' => 'mixed', 'original_marks' => 50, 'original_minutes' => 120, 'origin' => 'previous',
                'source_note' => 'Dhaka Nursing College, examining college; BNMC syllabus.',
                'sections' => ['MCQ' => ['mw1', 'mw2', 'mw3', 'mw4'], 'Written' => ['w2']],
            ],
            [
                'slug' => '46th-bcs-written-reconstructed', 'title' => '৪৬তম বিসিএস লিখিত পরীক্ষা: বাংলা, ইংরেজি ও আন্তর্জাতিক বিষয়াবলি (নির্বাচিত প্রশ্ন)',
                'title_en' => '46th BCS Written: Bangla, English and International Affairs (selected questions)', 'inst' => 'bpsc', 'posts' => [], 'cats' => ['bcs-46'], 'stage' => 'written',
                'year' => 2025, 'exam_date' => '2025-05-08', 'paper_type' => 'written', 'original_marks' => 80, 'original_minutes' => 240, 'origin' => 'reconstructed',
                'source_note' => 'Reconstructed from candidates after the written exam. Wording and marks may differ from the original.',
                'sections' => ['বাংলা' => ['bw1'], 'English' => ['bw2'], 'আন্তর্জাতিক বিষয়াবলি' => ['bw3']],
            ],
            [
                'slug' => '45th-bcs-preliminary-test', 'title' => '৪৫তম বিসিএস প্রিলিমিনারি টেস্ট',
                'title_en' => '45th BCS Preliminary Test', 'inst' => 'bpsc', 'posts' => [], 'cats' => ['bcs-45'], 'stage' => 'preliminary',
                'year' => 2023, 'exam_date' => '2023-05-19', 'paper_type' => 'mcq', 'original_marks' => 200, 'original_minutes' => 120, 'origin' => 'previous',
                'source_note' => 'Published question paper, BPSC, 19 May 2023 (selected questions).',
                'sections' => ['বাংলা' => ['bn1', 'bn3'], 'English' => ['en2', 'en3'], 'সাধারণ জ্ঞান' => ['gk3', 'gk4', 'gk15']],
            ],
            [
                'slug' => 'nclex-rn-practice-set-safe-care', 'title' => 'NCLEX-RN অনুশীলন সেট: সেফ অ্যান্ড ইফেক্টিভ কেয়ার',
                'title_en' => 'NCLEX-RN Practice Set: Safe and Effective Care', 'inst' => null, 'posts' => [], 'cats' => ['lic-nclex-rn'],
                'year' => 2026, 'paper_type' => 'mcq', 'original_marks' => 7, 'original_minutes' => 10, 'origin' => 'model',
                'source_note' => 'Smart Vision model question set in NCLEX style. Not an NCLEX past paper.',
                'sections' => ['Safety and infection control' => ['nf2', 'nf3', 'ms3'], 'Physiological integrity' => ['ms1', 'ms2', 'nf1', 'ph1']],
            ],
            [
                'slug' => 'bpsc-senior-staff-nurse-mcq-2022', 'title' => 'বাংলাদেশ সরকারি কর্ম কমিশন: সিনিয়র স্টাফ নার্স নিয়োগ পরীক্ষা (MCQ) ২০২২',
                'title_en' => 'BPSC Senior Staff Nurse Recruitment MCQ 2022', 'inst' => 'bpsc', 'posts' => ['senior-staff-nurse'], 'cats' => ['jobs-govt-nurse', 'jobs-psc'],
                'year' => 2022, 'exam_date' => '2022-11-25', 'paper_type' => 'mcq', 'original_marks' => 100, 'original_minutes' => 60, 'origin' => 'previous', 'access' => 'login',
                'source_note' => 'Published question paper, BPSC, 25 November 2022 (selected questions). Sign in to open.',
                'sections' => ['সাধারণ জ্ঞান' => ['gk1', 'gk4'], 'English' => ['en1'], 'Nursing' => ['nf1', 'nf4', 'ms1', 'ms3', 'ph2', 'ch1']],
            ],
            [
                'slug' => 'bnmc-midwifery-licensing-premium-set-01', 'title' => 'বিএনএমসি মিডওয়াইফারি লাইসেন্সিং প্রিমিয়াম সেট ০১',
                'title_en' => 'BNMC Midwifery Licensing Premium Set 01', 'inst' => null, 'posts' => [], 'cats' => ['lic-bnmc-diploma-midwifery'], 'subject' => 'Midwifery',
                'year' => 2026, 'paper_type' => 'mcq', 'original_marks' => 8, 'original_minutes' => 10, 'origin' => 'model', 'access' => 'course', 'course_id' => $courseId,
                'source_note' => 'Smart Vision model question set for enrolled students. Not a past BNMC paper.',
                'sections' => ['Midwifery' => ['mw1', 'mw2', 'mw3', 'mw4'], 'Community Health' => ['ch1', 'ch2'], 'Pharmacology' => ['ph1', 'ph2']],
            ],
            [
                'slug' => 'dgnm-midwife-recruitment-mcq-2025', 'title' => 'নার্সিং ও মিডওয়াইফারি অধিদপ্তর: মিডওয়াইফ নিয়োগ পরীক্ষা (MCQ) ২০২৫',
                'title_en' => 'DGNM Midwife Recruitment MCQ 2025', 'inst' => 'dgnm', 'posts' => ['midwife'], 'cats' => ['jobs-govt-midwife'],
                'year' => 2025, 'exam_date' => '2025-10-17', 'paper_type' => 'mcq', 'original_marks' => 70, 'original_minutes' => 60, 'origin' => 'previous', 'answers_released' => false,
                'source_note' => 'Published question paper, DGNM, 17 October 2025. Answers are being reviewed.',
                'sections' => ['সাধারণ জ্ঞান' => ['gk3', 'gk7'], 'Midwifery' => ['mw1', 'mw3', 'mw4'], 'Community Health' => ['ch2']],
            ],
        ];

        $originRank = ['model' => 0, 'reconstructed' => 1, 'previous' => 2];
        $bestOrigin = [];
        $dir = public_path('uploads/seed/papers');
        File::ensureDirectoryExists($dir);

        foreach ($papers as $i => $p) {
            $pdf = 'uploads/seed/papers/'.$p['slug'].'.pdf';
            if (! is_file(public_path($pdf))) {
                File::put(public_path($pdf), self::pdf([$p['title_en'], 'Smart Vision Academy Question Bank', 'Sample source scan placeholder.', 'Replace with the authentic paper before launch.']));
            }
            $paper = Paper::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'], 'title_en' => $p['title_en'], 'qb_institution_id' => $p['inst'] ? $inst[$p['inst']] : null,
                'examining_institution_id' => isset($p['examiner']) ? $inst[$p['examiner']] : null,
                'programme_id' => $p['programme_id'] ?? null, 'academic_year_id' => $p['academic_year_id'] ?? null,
                'subject_id' => isset($p['subject']) ? ($subjects[$p['subject']] ?? null) : null, 'session' => $p['session'] ?? null,
                'year' => $p['year'], 'exam_date' => $p['exam_date'] ?? null, 'paper_type' => $p['paper_type'], 'stage' => $p['stage'] ?? null,
                'original_marks' => $p['original_marks'], 'original_minutes' => $p['original_minutes'], 'access' => $p['access'] ?? 'public', 'course_id' => $p['course_id'] ?? null, 'answers_released' => $p['answers_released'] ?? true,
                'origin' => $p['origin'], 'source_note' => $p['source_note'], 'source_file' => $pdf, 'allow_download' => $p['origin'] !== 'model',
                'is_featured' => $p['is_featured'] ?? false, 'is_active' => true, 'sort_order' => $i,
            ]);
            $paper->categories()->sync(collect($p['cats'])->map(fn ($s) => $cat[$s])->all());
            $paper->posts()->sync(collect($p['posts'])->map(fn ($s) => $post[$s])->all());
            $attach = [];
            $n = 0;
            foreach ($p['sections'] as $section => $keys) {
                foreach ($keys as $key) {
                    $attach[$q[$key]] = ['number' => ++$n, 'section' => $section, 'marks' => null];
                    $cur = $bestOrigin[$q[$key]] ?? 'model';
                    $bestOrigin[$q[$key]] = $originRank[$p['origin']] > $originRank[$cur] ? $p['origin'] : $cur;
                }
            }
            $paper->questions()->sync($attach);
        }
        foreach ($bestOrigin as $id => $origin) {
            Question::whereKey($id)->update(['origin' => $origin]);
        }

        $this->modelTests($q);
    }

    /** Prepared model tests: free, premium (course) and one scheduled exam with answer release on publish. */
    private function modelTests(array $q): void
    {
        $bnmcCourse = Course::where('code', 'BNMC-LIC-01')->value('id') ?? Course::value('id');
        $tests = [
            ['qb-nursing-recruitment-model-test-01', 'নার্সিং নিয়োগ মডেল টেস্ট ০১', 'public', null, 20, null, 'instant', ['gk1', 'gk3', 'gk5', 'bn1', 'en1', 'nf1', 'nf2', 'nf3', 'ms1', 'ms2', 'ph1', 'ch1', 'ch2']],
            ['qb-midwifery-model-test-01', 'মিডওয়াইফারি মডেল টেস্ট ০১', 'public', null, 10, null, 'instant', ['mw1', 'mw2', 'mw3', 'mw4', 'ch1', 'ch2', 'gk5']],
            ['qb-bnmc-premium-model-test-01', 'বিএনএমসি লাইসেন্সিং প্রিমিয়াম মডেল টেস্ট ০১', 'course', $bnmcCourse, 15, null, 'instant', ['nf1', 'nf2', 'nf3', 'nf4', 'ph1', 'ph2', 'ms1', 'ms2', 'ms3']],
            ['qb-weekly-scheduled-exam-01', 'সাপ্তাহিক নির্ধারিত পরীক্ষা: সিনিয়র স্টাফ নার্স', 'login', null, 15, now()->addDays(2)->setTime(20, 0), 'manual', ['gk2', 'gk4', 'bn2', 'en2', 'nf4', 'ms3', 'ph2', 'mw2', 'ch1']],
        ];
        foreach ($tests as [$slug, $title, $access, $courseId, $minutes, $startsAt, $resultMode, $keys]) {
            $exam = Exam::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'type' => 'mcq', 'category' => 'model_test', 'access' => $access, 'course_id' => $courseId,
                'duration_minutes' => $minutes, 'negative_mark' => 0.25, 'pass_mark' => (int) ceil(count($keys) * 0.4), 'max_attempts' => 1,
                'starts_at' => $startsAt, 'ends_at' => $startsAt ? $startsAt->copy()->addHours(2) : null,
                'show_explanation' => $resultMode === 'manual' ? 'after_result' : 'after_submit', 'result_mode' => $resultMode,
                'collect_guest_info' => true, 'is_practice' => false, 'is_active' => true, 'is_featured' => $access === 'public',
                'instructions' => 'প্রতিটি সঠিক উত্তরে ১ নম্বর। প্রতিটি ভুল উত্তরে ০.২৫ নম্বর কাটা যাবে। সময় শেষ হলে উত্তর স্বয়ংক্রিয়ভাবে জমা হবে।',
            ]);
            $attach = [];
            foreach ($keys as $i => $k) {
                $attach[$q[$k]] = ['sort_order' => $i];
            }
            $exam->questions()->sync($attach);
        }
    }

    /** A tiny one-page PDF so preview and download can be demonstrated. ASCII text only. */
    private static function pdf(array $lines): string
    {
        $y = 760;
        $text = "BT /F1 16 Tf 60 {$y} Td (".self::esc(array_shift($lines)).") Tj ET\n";
        foreach ($lines as $l) {
            $y -= 28;
            $text .= "BT /F1 11 Tf 60 {$y} Td (".self::esc($l).") Tj ET\n";
        }
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($text)." >>\nstream\n{$text}endstream",
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $o) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($out);
        $out .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= str_pad((string) $off, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $out.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], Str::ascii($s));
    }
}
