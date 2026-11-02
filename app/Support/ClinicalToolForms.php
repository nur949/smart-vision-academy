<?php

namespace App\Support;

/**
 * Inputs, formula notes and the Bangla "why and when" text for each clinical tool.
 * The maths itself runs in public/assets/site/mod-tools.js; field keys here must
 * match the keys that file reads. `when` shows a field only for matching choices,
 * for example 'mode=weight' or 'device=nc|mask'.
 */
class ClinicalToolForms
{
    private const MASS = ['mg' => 'mg', 'g' => 'g', 'mcg' => 'mcg'];

    public static function for(string $slug): array
    {
        $form = match ($slug) {
            'drug-dosage-calculator' => [
                'fields' => [
                    self::seg('mode', 'Dose ordered as', ['adult' => 'A fixed dose', 'weight' => 'Per kg body weight']),
                    self::num('ordered', 'Ordered dose', '', 0.001, 100000, ['when' => 'mode=adult', 'unitSel' => ['k' => 'ordered_unit', 'options' => self::MASS]]),
                    self::num('weight', 'Body weight', 'kg', 0.3, 300, ['when' => 'mode=weight']),
                    self::num('perkg', 'Dose per kg', '/kg', 0.001, 1000, ['when' => 'mode=weight', 'unitSel' => ['k' => 'perkg_unit', 'options' => ['mg' => 'mg', 'mcg' => 'mcg']]]),
                    self::seg('basis', 'The mg/kg dose is', ['dose' => 'Per dose', 'day' => 'Per day, divided'], ['when' => 'mode=weight']),
                    self::sel('freq', 'Doses per day', ['2' => 'Twice a day (12 hourly)', '3' => 'Three times a day (8 hourly)', '4' => 'Four times a day (6 hourly)', '6' => 'Six times a day (4 hourly)', '1' => 'Once a day'], ['when' => 'mode=weight,basis=day']),
                    self::seg('form', 'Stock form', ['tablet' => 'Tablet or capsule', 'liquid' => 'Syrup or injection']),
                    self::num('strength', 'Stock strength', '', 0.001, 100000, ['unitSel' => ['k' => 'strength_unit', 'options' => self::MASS], 'hint' => 'Amount of drug in one tablet, or in the volume below']),
                    self::num('per_ml', 'In volume', 'ml', 0.1, 1000, ['when' => 'form=liquid', 'placeholder' => '5']),
                ],
                'formula' => [
                    'Weight-based dose = body weight (kg) × dose per kg',
                    'If the order is per day: dose per administration = daily dose ÷ doses per day',
                    'Tablets = dose needed ÷ strength of one tablet',
                    'Volume (ml) = (dose needed ÷ stock strength) × stock volume',
                    'Convert both doses to the same unit first: 1 g = 1000 mg, 1 mg = 1000 mcg',
                ],
                'why' => 'ডাক্তারের অর্ডার করা ডোজ আর ফার্মেসির স্টকের শক্তি প্রায়ই আলাদা হয়। যেমন অর্ডার ২৫০ mg, কিন্তু সিরাপে আছে ১২৫ mg/৫ ml। ওষুধ দেওয়ার আগে কত ট্যাবলেট বা কত ml দিতে হবে তা এই সূত্রে বের করো। শিশু ও ক্রিটিক্যাল রোগীর ক্ষেত্রে ডোজ সাধারণত mg/kg হিসেবে আসে, তখন ওজন দিয়ে গুণ করে প্রতি ডোজে কত mg তা আগে বের করো। ইউনিট (g, mg, mcg) না মিলিয়ে হিসাব করলে ১০০০ গুণ ভুল হতে পারে, তাই দুই পাশে একই ইউনিট আছে কি না দেখে নাও এবং উচ্চ ঝুঁকির ওষুধে আরেকজন নার্সকে দিয়ে মিলিয়ে নাও।',
                'source' => 'Standard dosage formula: desired ÷ have × quantity.',
            ],
            'iv-drip-rate-calculator' => [
                'fields' => [
                    self::num('volume', 'Volume to infuse', 'ml', 1, 10000),
                    self::num('hours', 'Time', 'hours', 0, 72),
                    self::num('minutes', 'Plus minutes', 'min', 0, 59, ['opt' => true]),
                    self::seg('df', 'Drop factor of the set', ['20' => '20 drops/ml', '15' => '15 drops/ml', '10' => '10 drops/ml', '60' => '60 (micro drip)']),
                ],
                'formula' => [
                    'Drops per minute = (volume in ml × drop factor) ÷ time in minutes',
                    'ml per hour = volume in ml ÷ time in hours',
                    'With a 60 drops/ml micro drip set, drops per minute equals ml per hour',
                ],
                'extra' => 'drip-sets',
                'why' => 'পাম্প ছাড়া স্যালাইন বা IV ফ্লুইড চালাতে হলে প্রতি মিনিটে কত ফোঁটা পড়বে তা হিসাব করে রোলার ঠিক করতে হয়। ড্রপ ফ্যাক্টর সেটের প্যাকেটে লেখা থাকে: সাধারণ সেটে ১৫ বা ২০, শিশু ও সূক্ষ্ম ডোজের মাইক্রো ড্রিপে ৬০। ১৫ সেকেন্ড ঘড়ি ধরে ফোঁটা গুনে ৪ দিয়ে গুণ করলে মিনিটের হিসাব মিলিয়ে নিতে পারবে। ইনফিউশন পাম্প থাকলে ml/ঘণ্টা মানটি সেট করো।',
                'source' => 'Standard gravity infusion formula.',
            ],
            'bmi-calculator' => [
                'fields' => [
                    self::num('weight', 'Weight', 'kg', 2, 300),
                    self::seg('hunit', 'Height in', ['cm' => 'Centimetres', 'ft' => 'Feet and inches']),
                    self::num('height', 'Height', 'cm', 50, 250, ['when' => 'hunit=cm']),
                    self::num('ft', 'Feet', 'ft', 1, 8, ['when' => 'hunit=ft']),
                    self::num('inch', 'Inches', 'in', 0, 11.9, ['when' => 'hunit=ft', 'opt' => true]),
                ],
                'formula' => [
                    'BMI = weight (kg) ÷ height (m)²',
                    'WHO: under 18.5 underweight, 18.5 to 24.9 normal, 25 to 29.9 overweight, 30 or more obese',
                    'Asian cut-offs (WHO expert consultation 2004): 18.5 to 22.9 normal, 23 to 24.9 overweight, 25 or more obese',
                ],
                'why' => 'বিএমআই দিয়ে দ্রুত বোঝা যায় একজন প্রাপ্তবয়স্কের ওজন উচ্চতার তুলনায় কম, ঠিক না বেশি। বাংলাদেশসহ দক্ষিণ এশিয়ার মানুষের একই বিএমআইতে ডায়াবেটিস ও হৃদরোগের ঝুঁকি বেশি থাকে, তাই এখানে এশিয়ান মানদণ্ড (২৩ থেকে অতিরিক্ত ওজন, ২৫ থেকে স্থূলতা) ধরে ফল দেখানো হয়েছে। ভর্তি রোগীর পুষ্টি মূল্যায়ন, অ্যান্টিনেটাল চেকআপ ও ডায়েট কাউন্সেলিংয়ে এটি ব্যবহার করো। শিশু, গর্ভবতী, বডিবিল্ডার বা ইডিমা আছে এমন রোগীর জন্য বিএমআই নির্ভরযোগ্য নয়।',
                'source' => 'WHO Expert Consultation, Lancet 2004;363:157-63.',
            ],
            'bsa-calculator' => [
                'fields' => [
                    self::num('height', 'Height', 'cm', 30, 250),
                    self::num('weight', 'Weight', 'kg', 0.5, 300),
                ],
                'formula' => ['BSA (m²) = √(height in cm × weight in kg ÷ 3600)'],
                'why' => 'কেমোথেরাপি, কিছু অ্যান্টিবায়োটিক ও শিশুদের কিছু ওষুধের ডোজ শরীরের ওজনের বদলে বডি সারফেস এরিয়া (m²) ধরে দেওয়া হয়। মস্টেলার সূত্রটি সহজ ও সবচেয়ে বেশি ব্যবহৃত। উচ্চতা ও ওজন সেদিনের মাপা মান দাও, আন্দাজে নয়, কারণ ছোট ভুলও ক্যান্সারের ওষুধে বড় পার্থক্য তৈরি করে।',
                'source' => 'Mosteller RD. N Engl J Med 1987;317:1098.',
            ],
            'ideal-body-weight-calculator' => [
                'fields' => [
                    self::seg('sex', 'Sex', ['male' => 'Male', 'female' => 'Female']),
                    self::num('height', 'Height', 'cm', 100, 250),
                    self::num('actual', 'Actual weight', 'kg', 20, 300, ['opt' => true, 'hint' => 'Optional, for adjusted body weight']),
                ],
                'formula' => [
                    'Male: IBW = 50 + 2.3 × (height in inches − 60)',
                    'Female: IBW = 45.5 + 2.3 × (height in inches − 60)',
                    'Height in inches = height in cm ÷ 2.54',
                    'Adjusted body weight = IBW + 0.4 × (actual weight − IBW), used when actual weight is over 120% of IBW',
                ],
                'why' => 'কিছু ওষুধ (যেমন অ্যামাইনোগ্লাইকোসাইড) এবং ভেন্টিলেটরের টাইডাল ভলিউম আসল ওজনে নয়, আদর্শ ওজন (IBW) ধরে হিসাব করা হয়, কারণ চর্বি টিস্যু ওষুধ বা ফুসফুসের মাপ বাড়ায় না। রোগীর ওজন আদর্শ ওজনের ১২০% এর বেশি হলে অনেক প্রোটোকলে অ্যাডজাস্টেড ওজন ব্যবহার করা হয়। ডেভাইন সূত্রটি ৫ ফুট (১৫২ সেমি) এর কম উচ্চতায় যাচাই করা হয়নি।',
                'source' => 'Devine BJ. Drug Intell Clin Pharm 1974;8:650-5.',
            ],
            'pediatric-dose-calculator' => [
                'fields' => [
                    self::seg('method', 'Rule', ['clark' => "Clark's (weight)", 'young' => "Young's (age 1 to 12)", 'fried' => "Fried's (infant)"]),
                    self::num('adult', 'Adult dose', 'mg', 0.01, 100000),
                    self::num('weight', "Child's weight", 'kg', 0.5, 70, ['when' => 'method=clark']),
                    self::num('age_y', "Child's age", 'years', 1, 12, ['when' => 'method=young']),
                    self::num('age_m', "Infant's age", 'months', 0, 24, ['when' => 'method=fried']),
                ],
                'formula' => [
                    "Clark's rule: child dose = (weight in lb ÷ 150) × adult dose. 1 kg = 2.2046 lb",
                    "Young's rule: child dose = (age in years ÷ (age + 12)) × adult dose",
                    "Fried's rule: infant dose = (age in months ÷ 150) × adult dose",
                ],
                'why' => 'শিশুর ডোজ আজকাল বেশিরভাগ ক্ষেত্রে mg/kg হিসেবে লেখা হয়, তখন ড্রাগ ডোজ ক্যালকুলেটর ব্যবহার করো। ক্লার্ক, ইয়াং ও ফ্রিডের নিয়ম পুরোনো অনুমাননির্ভর পদ্ধতি; নার্সিং পরীক্ষা ও ভাইভাতে প্রায়ই আসে এবং mg/kg ডোজ জানা না থাকলে মোটামুটি ধারণা দেয়। ওজনভিত্তিক ক্লার্কের নিয়ম বয়সভিত্তিক নিয়মের চেয়ে নির্ভরযোগ্য, কারণ একই বয়সের শিশুর ওজন অনেক আলাদা হতে পারে।',
                'source' => 'Classic paediatric dose rules as taught in pharmacology texts.',
            ],
            'fluid-requirement-calculator' => [
                'fields' => [
                    self::seg('mode', 'Calculate', ['maint' => 'Maintenance fluid', 'parkland' => 'Burn fluid (Parkland)']),
                    self::num('weight', 'Body weight', 'kg', 1, 250),
                    self::num('tbsa', 'Burned area', '% TBSA', 1, 100, ['when' => 'mode=parkland', 'hint' => 'Partial and full thickness burns only']),
                ],
                'formula' => [
                    'Holliday-Segar per day: 100 ml/kg for the first 10 kg, 50 ml/kg for the next 10 kg, 20 ml/kg for each kg above 20',
                    'Hourly 4-2-1 rule: 4 ml/kg/hr for the first 10 kg, 2 ml/kg/hr for the next 10 kg, 1 ml/kg/hr for each kg above 20',
                    'Parkland: 4 ml × weight (kg) × % TBSA of Ringer\'s lactate in the first 24 hours',
                    'Give half in the first 8 hours from the time of the burn, the other half over the next 16 hours',
                ],
                'extra' => 'fluid-urine',
                'why' => 'যে রোগী মুখে খেতে পারছে না, তার দৈনিক পানির চাহিদা ওজন দেখে হলিডে-সেগার নিয়মে বের করা হয়, বিশেষ করে শিশুদের ক্ষেত্রে। পোড়া রোগীর প্রথম ২৪ ঘণ্টার ফ্লুইড পার্কল্যান্ড সূত্রে হিসাব হয়; সময় গোনা শুরু হয় পোড়ার মুহূর্ত থেকে, হাসপাতালে আসার সময় থেকে নয়। এই সংখ্যা শুধু শুরুর হিসাব; প্রস্রাবের পরিমাণ, রক্তচাপ ও পালস দেখে ডাক্তার রেট বাড়ান বা কমান। হার্ট বা কিডনির রোগীর ক্ষেত্রে সতর্ক থাকো।',
                'source' => 'Holliday MA, Segar WE. Pediatrics 1957;19:823-32. Baxter CR, Parkland formula, 1968.',
            ],
            'oxygen-fio2-calculator' => [
                'fields' => [
                    self::sel('device', 'Device', ['nc' => 'Nasal cannula', 'mask' => 'Simple face mask', 'nrb' => 'Non-rebreather mask', 'venturi' => 'Venturi mask']),
                    self::num('flow', 'Oxygen flow', 'L/min', 0.5, 15, ['when' => 'device=nc|mask|nrb']),
                    self::sel('venturi', 'Venturi valve', ['24' => '24%', '28' => '28%', '31' => '31%', '35' => '35%', '40' => '40%', '60' => '60%'], ['when' => 'device=venturi']),
                ],
                'formula' => [
                    'Nasal cannula: FiO2 ≈ 20% + 4% for each L/min (1 to 6 L/min gives about 24% to 44%)',
                    'Simple face mask, 5 to 10 L/min: about 40% to 60%',
                    'Non-rebreather with a full reservoir bag, 10 to 15 L/min: about 60% to 90%',
                    'Venturi: FiO2 is fixed by the valve at its minimum flow: 24% 2 L, 28% 4 L, 31% 6 L, 35% 8 L, 40% 10 L, 60% 15 L',
                ],
                'why' => 'কম প্রবাহের ডিভাইসে (ক্যানুলা, মাস্ক) রোগী অক্সিজেনের সাথে ঘরের বাতাসও টানে, তাই আসল FiO2 শ্বাসের গতি অনুযায়ী বদলায়; এখানে দেখানো মান একটি গড় অনুমান। নির্দিষ্ট শতাংশ দরকার হলে (যেমন COPD রোগী) ভেঞ্চুরি মাস্ক ব্যবহার করো। লক্ষ্য হলো সাধারণত SpO2 ৯৪ থেকে ৯৮%, আর CO2 জমার ঝুঁকি থাকলে ৮৮ থেকে ৯২%। অক্সিজেন একটি ওষুধ, তাই লিখিত অর্ডার অনুযায়ী দাও ও নিয়মিত SpO2 দেখো।',
                'source' => 'BTS Guideline for oxygen use in adults, 2017.',
            ],
            'unit-converter' => [
                'fields' => [
                    self::seg('cat', 'Convert', ['weight' => 'Weight', 'temp' => 'Temperature', 'length' => 'Length', 'mass' => 'mg, g, mcg']),
                    self::num('val', 'Value', '', -100, 10000000),
                    self::sel('wfrom', 'From', ['kg' => 'Kilograms (kg)', 'lb' => 'Pounds (lb)'], ['when' => 'cat=weight']),
                    self::sel('tfrom', 'From', ['c' => 'Celsius (°C)', 'f' => 'Fahrenheit (°F)'], ['when' => 'cat=temp']),
                    self::sel('lfrom', 'From', ['cm' => 'Centimetres (cm)', 'in' => 'Inches (in)', 'ft' => 'Feet (ft)', 'm' => 'Metres (m)'], ['when' => 'cat=length']),
                    self::sel('mfrom', 'From', ['mg' => 'Milligrams (mg)', 'g' => 'Grams (g)', 'mcg' => 'Micrograms (mcg)'], ['when' => 'cat=mass']),
                ],
                'formula' => [
                    '1 kg = 2.2046 lb, 1 lb = 0.4536 kg',
                    '°C = (°F − 32) × 5 ÷ 9, °F = °C × 9 ÷ 5 + 32',
                    '1 inch = 2.54 cm, 1 foot = 12 inches = 30.48 cm',
                    '1 g = 1000 mg, 1 mg = 1000 mcg',
                ],
                'why' => 'বাংলাদেশে অনেক রোগী ওজন পাউন্ডে আর উচ্চতা ফুট-ইঞ্চিতে বলেন, অথচ ওষুধের হিসাব হয় কেজি ও সেমিতে। থার্মোমিটারে ফারেনহাইট থাকে, চার্টে লাগে সেলসিয়াস। mg ও mcg গুলিয়ে ফেলা ওষুধ ভুলের অন্যতম বড় কারণ, তাই হাতে লেখার সময় mcg পুরো লিখবে, µg সংক্ষেপে নয়।',
                'source' => 'SI conversion factors.',
            ],
            'meq-mmol-converter' => [
                'fields' => [
                    self::sel('sub', 'Substance', ['k' => 'Potassium (K⁺)', 'na' => 'Sodium (Na⁺)', 'cl' => 'Chloride (Cl⁻)', 'ca' => 'Calcium (Ca²⁺)', 'mg' => 'Magnesium (Mg²⁺)', 'hco3' => 'Bicarbonate (HCO₃⁻)', 'kcl' => 'Potassium chloride (KCl)', 'nacl' => 'Sodium chloride (NaCl)', 'nahco3' => 'Sodium bicarbonate (NaHCO₃)', 'custom' => 'Other (enter values)']),
                    self::num('mw', 'Molar mass', 'g/mol', 1, 2000, ['when' => 'sub=custom']),
                    self::num('valence', 'Valence (charge)', '', 1, 4, ['when' => 'sub=custom']),
                    self::num('amount', 'Amount', '', 0.001, 1000000),
                    self::seg('from', 'Amount is in', ['mmol' => 'mmol', 'meq' => 'mEq', 'mg' => 'mg']),
                ],
                'formula' => [
                    'mEq = mmol × valence',
                    'mmol = mg ÷ molar mass (g/mol)',
                    'For a salt like KCl, 1 mmol of the salt gives 1 mmol of each ion',
                ],
                'why' => 'ল্যাব রিপোর্টে ইলেক্ট্রোলাইট mmol/L এ আসে, কিন্তু অনেক ইনজেকশনের লেবেলে mEq বা mg লেখা থাকে। Na⁺, K⁺, Cl⁻ এর মতো এক চার্জের আয়নে mEq আর mmol সমান, কিন্তু Ca²⁺ ও Mg²⁺ এ mEq হলো mmol এর দ্বিগুণ। পটাশিয়াম ক্লোরাইড উচ্চ ঝুঁকির ওষুধ; কখনো সরাসরি পুশ করবে না, সবসময় পাতলা করে ধীরে দেবে।',
                'source' => 'Standard molar masses (IUPAC).',
            ],

            'apgar-score' => [
                'fields' => [
                    self::item('appearance', 'Appearance (skin colour)', [0 => 'Blue or pale all over', 1 => 'Body pink, hands and feet blue', 2 => 'Pink all over']),
                    self::item('pulse', 'Pulse (heart rate)', [0 => 'Absent', 1 => 'Below 100 per minute', 2 => '100 per minute or more']),
                    self::item('grimace', 'Grimace (reflex irritability)', [0 => 'No response to stimulation', 1 => 'Grimace on stimulation', 2 => 'Cries, coughs or pulls away']),
                    self::item('activity', 'Activity (muscle tone)', [0 => 'Limp', 1 => 'Some flexion of arms and legs', 2 => 'Active movement']),
                    self::item('respiration', 'Respiration', [0 => 'Absent', 1 => 'Slow, irregular, weak cry', 2 => 'Good, strong cry']),
                ],
                'formula' => [
                    'Each of the five signs scores 0, 1 or 2. Total 0 to 10',
                    '7 to 10 reassuring, 4 to 6 moderately abnormal, 0 to 3 low',
                    'Score at 1 and 5 minutes. If the 5 minute score is below 7, repeat every 5 minutes up to 20 minutes',
                ],
                'why' => 'জন্মের ১ ও ৫ মিনিটে নবজাতকের অবস্থা দ্রুত মূল্যায়নের জন্য এপগার স্কোর ব্যবহার হয়, আর ডেলিভারি নোটে এটি লিখতে হয়। মনে রাখো, শিশু শ্বাস না নিলে রিসাসিটেশন শুরু করতে এপগার স্কোরের জন্য অপেক্ষা করবে না; Helping Babies Breathe অনুযায়ী প্রথম মিনিটেই (গোল্ডেন মিনিট) ব্যবস্থা নাও। ৫ মিনিটে স্কোর ৭ এর কম হলে প্রতি ৫ মিনিটে আবার দেখো।',
                'source' => 'Apgar V, 1953. AAP/ACOG Committee Opinion 644, 2015.',
            ],
            'glasgow-coma-scale' => [
                'fields' => [
                    self::item('eye', 'Eye opening (E)', [4 => 'Opens spontaneously', 3 => 'Opens to voice', 2 => 'Opens to pain or pressure', 1 => 'No eye opening']),
                    self::item('verbal', 'Verbal response (V)', [5 => 'Oriented', 4 => 'Confused', 3 => 'Inappropriate words', 2 => 'Incomprehensible sounds', 1 => 'No verbal response']),
                    self::item('motor', 'Motor response (M)', [6 => 'Obeys commands', 5 => 'Localises to pain', 4 => 'Withdraws from pain (normal flexion)', 3 => 'Abnormal flexion (decorticate)', 2 => 'Extension (decerebrate)', 1 => 'No motor response']),
                ],
                'formula' => [
                    'GCS = E (1 to 4) + V (1 to 5) + M (1 to 6). Total 3 to 15',
                    '13 to 15 mild, 9 to 12 moderate, 8 or less severe',
                    'Record the parts as well as the total, for example E3 V4 M6 = 13',
                ],
                'why' => 'মাথায় আঘাত, স্ট্রোক, বিষক্রিয়া বা অজ্ঞান রোগীর চেতনার মাত্রা মাপতে GCS ব্যবহার হয়। বারবার মেপে স্কোর কমছে কি না দেখা সবচেয়ে গুরুত্বপূর্ণ; ২ পয়েন্ট কমলেই সাথে সাথে ডাক্তারকে জানাও। GCS ৮ বা তার কম হলে রোগী নিজের শ্বাসনালি রক্ষা করতে পারে না বলে ধরা হয়। ইনটিউবেটেড রোগীর ভার্বাল অংশে "T" লেখো।',
                'source' => 'Teasdale G, Jennett B. Lancet 1974;2:81-4.',
            ],
            'braden-scale' => [
                'fields' => [
                    self::item('sensory', 'Sensory perception', [1 => 'Completely limited', 2 => 'Very limited', 3 => 'Slightly limited', 4 => 'No impairment']),
                    self::item('moisture', 'Moisture', [1 => 'Constantly moist', 2 => 'Very moist', 3 => 'Occasionally moist', 4 => 'Rarely moist']),
                    self::item('activity', 'Activity', [1 => 'Bedfast', 2 => 'Chairfast', 3 => 'Walks occasionally', 4 => 'Walks frequently']),
                    self::item('mobility', 'Mobility', [1 => 'Completely immobile', 2 => 'Very limited', 3 => 'Slightly limited', 4 => 'No limitation']),
                    self::item('nutrition', 'Nutrition', [1 => 'Very poor', 2 => 'Probably inadequate', 3 => 'Adequate', 4 => 'Excellent']),
                    self::item('friction', 'Friction and shear', [1 => 'Problem', 2 => 'Potential problem', 3 => 'No apparent problem']),
                ],
                'formula' => [
                    'Six items, five scored 1 to 4 and friction scored 1 to 3. Total 6 to 23',
                    '19 to 23 no risk, 15 to 18 mild risk, 13 to 14 moderate risk, 10 to 12 high risk, 9 or less very high risk',
                    'A lower score means a higher risk',
                ],
                'why' => 'বিছানায় পড়ে থাকা রোগীর বেডসোর (প্রেশার আলসার) হওয়ার ঝুঁকি মাপতে ব্রেডেন স্কেল ব্যবহার হয়। ভর্তির দিন এবং অবস্থার পরিবর্তন হলে আবার স্কোর করো। স্কোর কম হলে প্রতি ২ ঘণ্টায় পাশ ফেরানো, ত্বক শুকনো রাখা, পুষ্টি ঠিক রাখা ও এয়ার ম্যাট্রেস ব্যবহারের পরিকল্পনা করো।',
                'source' => 'Bergstrom N, Braden BJ et al. Nurs Res 1987;36:205-10.',
            ],
            'morse-fall-scale' => [
                'fields' => [
                    self::item('history', 'History of falling (in the last 3 months)', [0 => 'No', 25 => 'Yes']),
                    self::item('secondary', 'Secondary diagnosis (more than one diagnosis)', [0 => 'No', 15 => 'Yes']),
                    self::item('aid', 'Ambulatory aid', [0 => 'None, bed rest or nurse assists', 15 => 'Crutches, cane or walker', 30 => 'Holds on to furniture']),
                    self::item('iv', 'IV line or heparin lock', [0 => 'No', 20 => 'Yes']),
                    self::item('gait', 'Gait', [0 => 'Normal, bed rest or wheelchair', 10 => 'Weak', 20 => 'Impaired']),
                    self::item('mental', 'Mental status', [0 => 'Knows own limits', 15 => 'Overestimates or forgets limits']),
                ],
                'formula' => [
                    'Add the points of the six items. Total 0 to 125',
                    '0 to 24 low risk, 25 to 44 moderate risk, 45 or more high risk',
                    'Some hospitals use 0 to 24, 25 to 50 and 51 or more. Follow your ward protocol',
                ],
                'why' => 'হাসপাতালে রোগী পড়ে গিয়ে হাড় ভাঙা বা মাথায় আঘাত খুব সাধারণ ও প্রতিরোধযোগ্য ঘটনা। ভর্তির সময়, ট্রান্সফারের পর এবং পড়ে যাওয়ার পর মর্স ফল স্কেল দিয়ে ঝুঁকি মাপো। উচ্চ ঝুঁকিতে বেড নিচু রাখো, সাইড রেইল তোলো, কল বেল হাতের কাছে দাও ও বাথরুমে যাওয়ার সময় সাথে থাকো।',
                'source' => 'Morse JM et al. Can J Aging 1989;8:366-77.',
            ],
            'wong-baker-pain-scale' => [
                'fields' => [
                    self::item('pain', 'Which face shows how much it hurts?', [0 => 'No hurt', 2 => 'Hurts a little bit', 4 => 'Hurts a little more', 6 => 'Hurts even more', 8 => 'Hurts a whole lot', 10 => 'Hurts worst'], ['faces' => true]),
                ],
                'formula' => [
                    'Six faces scored 0, 2, 4, 6, 8 and 10',
                    '0 no pain, 2 to 4 mild, 6 moderate, 8 to 10 severe',
                    'The patient chooses the face. Do not pick it from their expression',
                ],
                'why' => 'যে শিশু (সাধারণত ৩ বছরের বেশি) বা বয়স্ক রোগী ০ থেকে ১০ সংখ্যায় ব্যথা বোঝাতে পারে না, তার জন্য মুখের ছবির এই স্কেল কাজে আসে। রোগীকে বলো, "প্রত্যেকটি মুখ একজন মানুষের ব্যথার পরিমাণ বোঝায়; তোমার ব্যথা কোনটার মতো?" নিজে রোগীর মুখ দেখে বেছে নেবে না। ব্যথার ওষুধ দেওয়ার আগে ও পরে স্কোর লিখে রাখো।',
                'source' => 'Wong-Baker FACES Foundation. Used for education.',
            ],
            'rass-sedation-scale' => [
                'fields' => [
                    self::item('rass', 'Observe the patient, then pick the level', [4 => '+4 Combative: violent, danger to staff', 3 => '+3 Very agitated: pulls at tubes or catheters', 2 => '+2 Agitated: frequent purposeless movement, fights the ventilator', 1 => '+1 Restless: anxious, movements not aggressive', 0 => '0 Alert and calm', -1 => '-1 Drowsy: stays awake to voice, eye contact over 10 seconds', -2 => '-2 Light sedation: briefly awakens to voice, under 10 seconds', -3 => '-3 Moderate sedation: movement to voice but no eye contact', -4 => '-4 Deep sedation: no response to voice, moves to physical touch', -5 => '-5 Unarousable: no response to voice or touch']),
                ],
                'formula' => [
                    'Step 1: watch the patient for 30 seconds. Calm and alert is 0, restless or agitated is +1 to +4',
                    'Step 2: if not alert, call by name and ask to open eyes and look at you (-1 to -3)',
                    'Step 3: if there is no response to voice, shake the shoulder or rub the sternum (-4 or -5)',
                    'A common ICU target is 0 to -2 unless the doctor sets another',
                ],
                'why' => 'আইসিইউতে সিডেশনের ওষুধ চলা রোগী কতটা জেগে বা অস্থির আছে তা একই ভাষায় লিখতে RASS ব্যবহার হয়। ডাক্তার সাধারণত একটি লক্ষ্য মাত্রা দেন (যেমন ০ থেকে -২), আর নার্স প্রতি শিফটে মেপে ওষুধের রেট বাড়ানো-কমানোর কথা জানায়। ডেলিরিয়াম স্ক্রিনিং (CAM-ICU) করার আগে RASS -৩ বা তার বেশি হতে হয়।',
                'source' => 'Sessler CN et al. Am J Respir Crit Care Med 2002;166:1338-44.',
            ],
            'ciwa-ar-calculator' => [
                'fields' => [
                    self::item('nausea', 'Nausea and vomiting', self::ciwa(['No nausea, no vomiting', 'Mild nausea, no vomiting', 'Intermittent nausea with dry heaves', 'Constant nausea, frequent dry heaves and vomiting']), ['select' => true]),
                    self::item('tremor', 'Tremor (arms extended, fingers spread)', self::ciwa(['No tremor', 'Not visible, can be felt at fingertips', 'Moderate, with arms extended', 'Severe, even with arms not extended']), ['select' => true]),
                    self::item('sweats', 'Paroxysmal sweats', self::ciwa(['No sweat visible', 'Barely visible, palms moist', 'Beads of sweat on the forehead', 'Drenching sweats']), ['select' => true]),
                    self::item('anxiety', 'Anxiety', self::ciwa(['No anxiety, at ease', 'Mildly anxious', 'Moderately anxious or guarded', 'Acute panic state']), ['select' => true]),
                    self::item('agitation', 'Agitation', self::ciwa(['Normal activity', 'Somewhat more than normal activity', 'Moderately fidgety and restless', 'Paces or constantly thrashes about']), ['select' => true]),
                    self::item('tactile', 'Tactile disturbances (itching, pins and needles, crawling)', self::ciwa(['None', 'Very mild', 'Moderately severe hallucinations', 'Continuous hallucinations']), ['select' => true]),
                    self::item('auditory', 'Auditory disturbances', self::ciwa(['Not present', 'Very mild harshness or ability to frighten', 'Moderately severe hallucinations', 'Continuous hallucinations']), ['select' => true]),
                    self::item('visual', 'Visual disturbances', self::ciwa(['Not present', 'Very mild sensitivity to light', 'Moderately severe hallucinations', 'Continuous hallucinations']), ['select' => true]),
                    self::item('headache', 'Headache or fullness in the head', self::ciwa(['Not present', 'Very mild', 'Moderately severe', 'Extremely severe']), ['select' => true]),
                    self::item('orientation', 'Orientation and clouding of sensorium', [0 => 'Oriented, can do serial additions', 1 => 'Cannot do serial additions or unsure of date', 2 => 'Date off by no more than 2 days', 3 => 'Date off by more than 2 days', 4 => 'Disoriented to place or person'], ['select' => true]),
                ],
                'formula' => [
                    'Nine items scored 0 to 7 and orientation scored 0 to 4. Maximum 67',
                    'Under 10 minimal withdrawal, 10 to 18 mild to moderate, 19 or more severe',
                    'Many protocols give medicine when the score is 10 or more and reassess every 1 to 4 hours',
                ],
                'why' => 'মদ্যপানে আসক্ত রোগী হঠাৎ মদ বন্ধ করলে ৬ থেকে ২৪ ঘণ্টার মধ্যে উইথড্রয়াল শুরু হতে পারে, যা খিঁচুনি বা ডেলিরিয়াম ট্রেমেন্সে গড়াতে পারে। CIWA-Ar স্কোর দেখে ঠিক করা হয় ওষুধ (সাধারণত বেনজোডায়াজেপিন) লাগবে কি না এবং কত ঘন ঘন রোগী দেখতে হবে। রোগী কথা বলতে না পারলে এই স্কেল ব্যবহার করা যায় না।',
                'source' => 'Sullivan JT et al. Br J Addict 1989;84:1353-7.',
            ],
            'qsofa-score' => [
                'fields' => [
                    self::check('rr', 'Respiratory rate 22 per minute or more', 1),
                    self::check('mental', 'Altered mentation (GCS below 15)', 1),
                    self::check('sbp', 'Systolic blood pressure 100 mmHg or less', 1),
                ],
                'formula' => [
                    'One point for each sign. Total 0 to 3',
                    '2 or more: higher risk of a poor outcome in suspected infection',
                ],
                'why' => 'ওয়ার্ডে সংক্রমণ সন্দেহ হওয়া প্রাপ্তবয়স্ক রোগীর মধ্যে কারা দ্রুত খারাপ হতে পারে তা ধরতে qSOFA একটি দ্রুত বেডসাইড চেক; ল্যাব টেস্ট লাগে না। স্কোর ২ বা বেশি হলে সাথে সাথে ডাক্তারকে জানাও। তবে এটি সেপসিস নির্ণয়ের টেস্ট নয়; স্কোর কম হলেও রোগী অসুস্থ মনে হলে NEWS2 করো ও জানাও।',
                'source' => 'Seymour CW et al. JAMA 2016;315:762-74 (Sepsis-3).',
            ],
            'news2-score' => [
                'fields' => [
                    self::num('rr', 'Respiration rate', '/min', 1, 80),
                    self::num('spo2', 'SpO2', '%', 50, 100),
                    self::seg('scale', 'SpO2 scale', ['1' => 'Scale 1 (most patients)', '2' => 'Scale 2 (target 88 to 92%)']),
                    self::seg('o2', 'Breathing', ['air' => 'Room air', 'oxygen' => 'On oxygen']),
                    self::num('sbp', 'Systolic blood pressure', 'mmHg', 40, 300),
                    self::num('hr', 'Pulse', '/min', 20, 250),
                    self::seg('avpu', 'Consciousness', ['a' => 'Alert', 'cvpu' => 'New confusion, voice, pain or unresponsive']),
                    self::num('temp', 'Temperature', '°C', 30, 45),
                ],
                'formula' => [
                    'Each of seven parameters scores 0 to 3. Total 0 to 20',
                    '0 to 4 low, a single parameter scoring 3 is low-medium, 5 to 6 medium, 7 or more high',
                    'Use SpO2 scale 2 only when a doctor has set a target of 88 to 92%, for example in hypercapnic COPD',
                ],
                'extra' => 'news2-table',
                'why' => 'NEWS2 রুটিন ভাইটাল সাইন থেকে একটি স্কোর দেয়, যাতে রোগী খারাপ হওয়ার আগেই ধরা যায়। প্রতিবার ভাইটাল নেওয়ার পর স্কোর করো। ৫ বা বেশি হলে দ্রুত ডাক্তারকে জানাও, ৭ বা বেশি হলে জরুরি টিম ডাকো। কোনো একটি প্যারামিটারে ৩ পেলেও মোট স্কোর কম হলেও জানাতে হবে।',
                'source' => 'Royal College of Physicians. National Early Warning Score (NEWS) 2, 2017.',
            ],
            'shock-index-calculator' => [
                'fields' => [
                    self::num('hr', 'Heart rate', '/min', 20, 250),
                    self::num('sbp', 'Systolic blood pressure', 'mmHg', 40, 300),
                ],
                'formula' => [
                    'Shock index = heart rate ÷ systolic blood pressure',
                    'Healthy adults about 0.5 to 0.7. 0.9 or more is raised, 1.4 or more is severe',
                ],
                'why' => 'রক্তক্ষরণের শুরুতে শরীর হার্ট রেট বাড়িয়ে রক্তচাপ ধরে রাখে, তাই শুধু BP দেখলে বিপদ দেরিতে ধরা পড়ে। শক ইনডেক্স এই লুকানো শক আগে দেখায়। প্রসব-পরবর্তী রক্তক্ষরণে (PPH) শক ইনডেক্স ০.৯ বা বেশি হলে দ্রুত ব্যবস্থা ও রেফারের কথা ভাবতে হয়। বিটা ব্লকার খাওয়া রোগীর হার্ট রেট না বাড়ায় ফল কম আসতে পারে।',
                'source' => 'Allgöwer M, Burri C, 1967. Nathan HL et al. BJOG 2015;122:268-75.',
            ],
            'nihss-stroke-scale' => [
                'fields' => [
                    self::item('loc', '1a. Level of consciousness', [0 => 'Alert', 1 => 'Not alert, rouses to minor stimulation', 2 => 'Needs repeated or painful stimulation', 3 => 'Reflex responses only or unresponsive']),
                    self::item('locq', '1b. Questions (month and age)', [0 => 'Both correct', 1 => 'One correct', 2 => 'Neither correct']),
                    self::item('locc', '1c. Commands (open and close eyes, grip)', [0 => 'Both done', 1 => 'One done', 2 => 'Neither done']),
                    self::item('gaze', '2. Best gaze', [0 => 'Normal', 1 => 'Partial gaze palsy', 2 => 'Forced deviation']),
                    self::item('visual', '3. Visual fields', [0 => 'No visual loss', 1 => 'Partial hemianopia', 2 => 'Complete hemianopia', 3 => 'Bilateral hemianopia or blind']),
                    self::item('facial', '4. Facial palsy', [0 => 'Normal', 1 => 'Minor paralysis', 2 => 'Partial paralysis', 3 => 'Complete paralysis of one or both sides']),
                    self::item('arm_l', '5a. Motor, left arm', self::nihssMotor()),
                    self::item('arm_r', '5b. Motor, right arm', self::nihssMotor()),
                    self::item('leg_l', '6a. Motor, left leg', self::nihssMotor()),
                    self::item('leg_r', '6b. Motor, right leg', self::nihssMotor()),
                    self::item('ataxia', '7. Limb ataxia', [0 => 'Absent', 1 => 'Present in one limb', 2 => 'Present in two limbs']),
                    self::item('sensory', '8. Sensory', [0 => 'Normal', 1 => 'Mild to moderate loss', 2 => 'Severe or total loss']),
                    self::item('language', '9. Best language', [0 => 'No aphasia', 1 => 'Mild to moderate aphasia', 2 => 'Severe aphasia', 3 => 'Mute or global aphasia']),
                    self::item('dysarthria', '10. Dysarthria', [0 => 'Normal', 1 => 'Mild to moderate, can be understood', 2 => 'Severe, cannot be understood or mute']),
                    self::item('extinction', '11. Extinction and inattention', [0 => 'No abnormality', 1 => 'Inattention in one sensory modality', 2 => 'Profound inattention in more than one modality']),
                ],
                'formula' => [
                    'Fifteen items. Total 0 to 42',
                    '0 no stroke symptoms, 1 to 4 minor, 5 to 15 moderate, 16 to 20 moderate to severe, 21 to 42 severe',
                    'Arm is held at 90° sitting (45° lying) for 10 seconds, leg at 30° lying for 5 seconds',
                ],
                'why' => 'স্ট্রোকের রোগী এলে NIHSS দিয়ে স্ট্রোক কতটা গুরুতর তা মাপা হয় এবং থ্রম্বোলাইসিস দেওয়ার সিদ্ধান্তে এটি কাজে লাগে। পরে নিয়মিত মেপে দেখা হয় অবস্থা ভালো হচ্ছে না খারাপ। রোগী যা প্রথমবার করে সেটাই স্কোর করো, বারবার চেষ্টা করিয়ে নয়। লক্ষণ শুরুর সময় (last known well) অবশ্যই লিখে রাখো।',
                'source' => 'Brott T et al. Stroke 1989;20:864-70. NIH Stroke Scale.',
            ],

            'wells-dvt-score' => [
                'fields' => [
                    self::check('cancer', 'Active cancer (treatment within 6 months or palliative)', 1),
                    self::check('bedridden', 'Bedridden 3 days or more, or major surgery in the last 12 weeks', 1),
                    self::check('calf', 'Calf swelling 3 cm or more than the other leg', 1),
                    self::check('veins', 'Collateral superficial veins (not varicose)', 1),
                    self::check('leg', 'Entire leg swollen', 1),
                    self::check('tender', 'Tenderness along the deep veins', 1),
                    self::check('oedema', 'Pitting oedema in the symptomatic leg only', 1),
                    self::check('paralysis', 'Paralysis, paresis or recent plaster cast of the leg', 1),
                    self::check('previous', 'Previously documented DVT', 1),
                    self::check('alternative', 'Another diagnosis at least as likely as DVT', -2),
                ],
                'formula' => [
                    'Nine criteria score 1 each. Another diagnosis at least as likely scores -2',
                    'Two levels: 2 or more DVT likely, 1 or less DVT unlikely',
                    'Three levels: 0 or less low, 1 to 2 moderate, 3 or more high probability',
                ],
                'why' => 'পা ফোলা ও ব্যথা নিয়ে আসা রোগীর ডিপ ভেইন থ্রম্বোসিস (DVT) হওয়ার সম্ভাবনা কতটা, তা ওয়েলস স্কোর দিয়ে অনুমান করা হয়। এর ওপর ভিত্তি করে ডাক্তার ঠিক করেন D-dimer করবেন নাকি সরাসরি আলট্রাসাউন্ড। নার্স হিসেবে অপারেশন-পরবর্তী ও শয্যাশায়ী রোগীর পা দেখা এবং লক্ষণ জানানো তোমার দায়িত্ব।',
                'source' => 'Wells PS et al. N Engl J Med 2003;349:1227-35.',
            ],
            'wells-pe-score' => [
                'fields' => [
                    self::check('dvt', 'Clinical signs of DVT (leg swelling, pain on palpation)', 3),
                    self::check('likely', 'PE is the most likely diagnosis, or equally likely', 3),
                    self::check('hr', 'Heart rate over 100 per minute', 1.5),
                    self::check('immob', 'Immobilised 3 days or more, or surgery in the last 4 weeks', 1.5),
                    self::check('previous', 'Previous DVT or PE', 1.5),
                    self::check('haemoptysis', 'Haemoptysis', 1),
                    self::check('cancer', 'Cancer treated in the last 6 months or palliative', 1),
                ],
                'formula' => [
                    'Points: 3, 3, 1.5, 1.5, 1.5, 1 and 1. Total 0 to 12.5',
                    'Two levels: more than 4 PE likely, 4 or less PE unlikely',
                    'Three levels: under 2 low, 2 to 6 moderate, more than 6 high probability',
                ],
                'why' => 'হঠাৎ শ্বাসকষ্ট, বুকে ব্যথা বা কাশির সাথে রক্ত আসা রোগীর পালমোনারি এম্বোলিজম (PE) হওয়ার সম্ভাবনা অনুমান করতে এই স্কোর। PE জীবনঘাতী, তাই সন্দেহ হলেই রোগীকে একা রাখবে না, অক্সিজেন ও SpO2 দেখো এবং সাথে সাথে ডাক্তারকে জানাও। পরীক্ষা (D-dimer বা CT) কোনটা হবে তা ডাক্তার এই স্কোর দেখে ঠিক করেন।',
                'source' => 'Wells PS et al. Thromb Haemost 2000;83:416-20.',
            ],
            'cha2ds2-vasc-score' => [
                'fields' => [
                    self::item('age', 'Age', [0 => 'Under 65', 1 => '65 to 74', 2 => '75 or older']),
                    self::item('sex', 'Sex', [0 => 'Male', 1 => 'Female']),
                    self::check('chf', 'Congestive heart failure or reduced ejection fraction', 1),
                    self::check('htn', 'Hypertension', 1),
                    self::check('diabetes', 'Diabetes', 1),
                    self::check('stroke', 'Previous stroke, TIA or thromboembolism', 2),
                    self::check('vascular', 'Vascular disease (old MI, peripheral artery disease, aortic plaque)', 1),
                ],
                'formula' => [
                    'C 1, H 1, A₂ (age 75+) 2, D 1, S₂ (stroke) 2, V 1, A (age 65 to 74) 1, Sc (female) 1. Total 0 to 9',
                    'Men: 0 low, 1 consider anticoagulation, 2 or more anticoagulation recommended',
                    'Women: 1 low, 2 consider, 3 or more recommended (female sex alone does not add risk)',
                ],
                'why' => 'অ্যাট্রিয়াল ফাইব্রিলেশনে (AF) হৃদপিণ্ডে রক্ত জমাট বেঁধে স্ট্রোক হতে পারে। CHA2DS2-VASc স্কোর দেখে ডাক্তার ঠিক করেন রোগীকে রক্ত পাতলা করার ওষুধ (যেমন warfarin, apixaban) দিতে হবে কি না। এসব ওষুধে রক্তপাতের ঝুঁকি আছে, তাই নার্স হিসেবে রোগীকে মাড়ি বা প্রস্রাবে রক্ত, কালো পায়খানার মতো লক্ষণ চিনতে শেখাও।',
                'source' => 'Lip GY et al. Chest 2010;137:263-72. ESC AF Guidelines.',
            ],
            'curb-65-score' => [
                'fields' => [
                    self::check('confusion', 'New confusion', 1),
                    self::check('urea', 'Urea over 7 mmol/L (BUN over 19 mg/dL)', 1),
                    self::check('rr', 'Respiratory rate 30 per minute or more', 1),
                    self::check('bp', 'Systolic BP under 90 or diastolic 60 mmHg or less', 1),
                    self::check('age', 'Age 65 or older', 1),
                ],
                'formula' => [
                    'One point each for C, U, R, B and 65. Total 0 to 5',
                    '0 to 1 low severity, often treated at home',
                    '2 moderate, consider hospital admission. 3 to 5 severe, admit and consider ICU at 4 to 5',
                ],
                'why' => 'নিউমোনিয়ার রোগীকে বাড়িতে চিকিৎসা দেওয়া যাবে, ওয়ার্ডে ভর্তি করতে হবে নাকি আইসিইউ লাগবে, তা ঠিক করতে CURB-65 ব্যবহার হয়। ইউরিয়ার রিপোর্ট না থাকলে বাকি চারটি দিয়ে CRB-65 হিসাব করা যায়। স্কোর যাই হোক, SpO2 কম বা রোগী খুব অসুস্থ মনে হলে ডাক্তারকে জানাও।',
                'source' => 'Lim WS et al. Thorax 2003;58:377-82.',
            ],
            'creatinine-clearance-calculator' => [
                'fields' => [
                    self::seg('sex', 'Sex', ['male' => 'Male', 'female' => 'Female']),
                    self::num('age', 'Age', 'years', 18, 120),
                    self::num('weight', 'Weight', 'kg', 20, 300),
                    self::num('scr', 'Serum creatinine', '', 0.1, 2000, ['unitSel' => ['k' => 'scr_unit', 'options' => ['mgdl' => 'mg/dL', 'umol' => 'µmol/L']]]),
                ],
                'formula' => [
                    'CrCl (ml/min) = (140 − age) × weight (kg) ÷ (72 × serum creatinine in mg/dL)',
                    'Multiply by 0.85 for women',
                    'Creatinine µmol/L ÷ 88.4 = mg/dL',
                ],
                'why' => 'কিডনি দিয়ে বের হওয়া অনেক ওষুধের (যেমন gentamicin, vancomycin, enoxaparin, metformin) ডোজ কিডনির কার্যক্ষমতা অনুযায়ী কমাতে হয়, আর ওষুধের বইয়ে সেই হিসাব সাধারণত ককক্রফট-গল্ট CrCl দিয়ে দেওয়া থাকে। খুব মোটা বা খুব রোগা রোগীতে এবং দ্রুত বদলানো ক্রিয়েটিনিনে এই মান কম নির্ভরযোগ্য।',
                'source' => 'Cockcroft DW, Gault MH. Nephron 1976;16:31-41.',
            ],
            'egfr-calculator' => [
                'fields' => [
                    self::seg('sex', 'Sex', ['male' => 'Male', 'female' => 'Female']),
                    self::num('age', 'Age', 'years', 18, 120),
                    self::num('scr', 'Serum creatinine', '', 0.1, 2000, ['unitSel' => ['k' => 'scr_unit', 'options' => ['mgdl' => 'mg/dL', 'umol' => 'µmol/L']]]),
                ],
                'formula' => [
                    'eGFR = 142 × min(Scr/κ, 1)^α × max(Scr/κ, 1)^−1.200 × 0.9938^age × 1.012 if female',
                    'Women: κ = 0.7, α = −0.241. Men: κ = 0.9, α = −0.302. Scr in mg/dL',
                    'Stages (ml/min/1.73 m²): G1 90+, G2 60 to 89, G3a 45 to 59, G3b 30 to 44, G4 15 to 29, G5 under 15',
                ],
                'why' => 'ল্যাব রিপোর্টের ক্রিয়েটিনিন একা দেখে কিডনির অবস্থা বোঝা কঠিন, কারণ বয়স ও লিঙ্গ অনুযায়ী মান বদলায়। eGFR দিয়ে ক্রনিক কিডনি ডিজিজের (CKD) ধাপ ঠিক করা হয় এবং ডায়াবেটিস ও উচ্চ রক্তচাপের রোগীদের নিয়মিত ফলো-আপে এটি দেখা হয়। ২০২১ সালের CKD-EPI সূত্রে জাতিভিত্তিক সংশোধন নেই।',
                'source' => 'Inker LA et al. N Engl J Med 2021;385:1737-49. KDIGO CKD staging.',
            ],
            'map-calculator' => [
                'fields' => [
                    self::num('sbp', 'Systolic pressure', 'mmHg', 40, 300),
                    self::num('dbp', 'Diastolic pressure', 'mmHg', 20, 200),
                ],
                'formula' => [
                    'MAP = diastolic + (systolic − diastolic) ÷ 3',
                    'Same as (systolic + 2 × diastolic) ÷ 3',
                    'Usual range 70 to 100 mmHg. Under 65 mmHg organs may not get enough blood',
                ],
                'why' => 'হৃদপিণ্ডের একটি পুরো চক্রে ধমনীতে গড় চাপ হলো MAP, আর অঙ্গগুলো (কিডনি, মস্তিষ্ক) কতটা রক্ত পাচ্ছে তা এটা দিয়ে ভালো বোঝা যায়। শক ও সেপসিসে সাধারণত MAP ৬৫ mmHg বা বেশি রাখার লক্ষ্য থাকে, আর ভ্যাসোপ্রেসর ওষুধের রেট এটা দেখেই ঠিক করা হয়। মনিটর নিজেই MAP দেখায়; হাতে মাপা BP থেকে এখানে হিসাব করো।',
                'source' => 'Surviving Sepsis Campaign 2021.',
            ],
            'anion-gap-calculator' => [
                'fields' => [
                    self::num('na', 'Sodium (Na⁺)', 'mmol/L', 90, 200),
                    self::num('cl', 'Chloride (Cl⁻)', 'mmol/L', 50, 150),
                    self::num('hco3', 'Bicarbonate (HCO₃⁻)', 'mmol/L', 1, 60),
                    self::num('k', 'Potassium (K⁺)', 'mmol/L', 1, 12, ['opt' => true]),
                    self::num('alb', 'Albumin', 'g/dL', 0.5, 70, ['opt' => true, 'hint' => 'g/L values are converted for you']),
                ],
                'formula' => [
                    'Anion gap = Na⁺ − (Cl⁻ + HCO₃⁻). Usual range about 8 to 12 (many labs 4 to 12)',
                    'With potassium: (Na⁺ + K⁺) − (Cl⁻ + HCO₃⁻). Usual range about 12 to 16',
                    'Albumin corrected gap = anion gap + 2.5 × (4.0 − albumin in g/dL)',
                ],
                'why' => 'রক্তে অ্যাসিড জমলে (মেটাবলিক অ্যাসিডোসিস) কারণ খুঁজতে অ্যানায়ন গ্যাপ কাজে আসে। গ্যাপ বেশি হলে ডায়াবেটিক কিটোঅ্যাসিডোসিস, ল্যাকটিক অ্যাসিডোসিস, কিডনি ফেইলিউর বা বিষক্রিয়ার কথা ভাবা হয়; স্বাভাবিক গ্যাপে ডায়রিয়া বা বেশি স্যালাইন। অ্যালবুমিন কম থাকলে গ্যাপ কম দেখায়, তাই সংশোধিত মান দেখো।',
                'source' => 'Figge J et al. Crit Care Med 1998;26:1807-10.',
            ],
            'insulin-dose-calculator' => [
                'fields' => [
                    self::num('weight', 'Body weight', 'kg', 20, 250),
                    self::sel('factor', 'Starting dose', ['0.5' => '0.5 units/kg (usual adult)', '0.4' => '0.4 units/kg', '0.3' => '0.3 units/kg (elderly, kidney disease, thin)', '0.6' => '0.6 units/kg (obese, insulin resistant)']),
                    self::seg('gunit', 'Glucose unit', ['mmol' => 'mmol/L', 'mgdl' => 'mg/dL']),
                    self::num('current', 'Current blood glucose', '', 1, 1000, ['opt' => true]),
                    self::num('target', 'Target blood glucose', '', 1, 400, ['opt' => true, 'placeholder' => '7.8 or 140']),
                ],
                'formula' => [
                    'Total daily dose (TDD) = weight (kg) × units/kg',
                    'Basal (long-acting) = 50% of TDD once daily. Bolus (rapid-acting) = 50% split over three meals',
                    '1800 rule: one unit lowers glucose by 1800 ÷ TDD mg/dL (100 ÷ TDD mmol/L). Use 1500 for regular insulin',
                    '500 rule: one unit covers 500 ÷ TDD grams of carbohydrate',
                    'Correction dose = (current − target) ÷ correction factor',
                ],
                'why' => 'হাসপাতালে ভর্তি ডায়াবেটিস রোগীর জন্য বেসাল-বোলাস ইনসুলিনের শুরুর ডোজ ওজন দেখে হিসাব করা হয়। ১৮০০ নিয়মে বোঝা যায় এক ইউনিট দ্রুত-কার্যকর ইনসুলিনে গ্লুকোজ কতটা কমবে, তা দিয়ে খাবারের আগে বাড়তি সংশোধনী ডোজ ঠিক হয়। ইনসুলিন উচ্চ ঝুঁকির ওষুধ: ইনসুলিন সিরিঞ্জ বা পেন দিয়ে দাও, "U" না লিখে "units" লেখো, আর হাইপোগ্লাইসেমিয়ার লক্ষণ দেখো।',
                'source' => 'Umpierrez GE et al. Diabetes Care 2007;30:2181-6 (RABBIT 2). ADA Standards of Care.',
            ],
            'heparin-dose-calculator' => [
                'fields' => [
                    self::seg('indication', 'Indication', ['vte' => 'DVT or PE', 'acs' => 'ACS or AF']),
                    self::num('weight', 'Body weight', 'kg', 20, 250),
                    self::num('conc', 'Infusion strength', 'units/ml', 1, 1000, ['placeholder' => '100', 'hint' => 'For example 25,000 units in 250 ml = 100 units/ml']),
                ],
                'formula' => [
                    'DVT or PE: bolus 80 units/kg, then 18 units/kg/hr',
                    'ACS: bolus 60 units/kg (max 4,000 units), then 12 units/kg/hr (max 1,000 units/hr)',
                    'ml per hour = units per hour ÷ units per ml',
                ],
                'extra' => 'heparin-aptt',
                'why' => 'অনফ্র্যাকশনেটেড হেপারিন ইনফিউশনের ডোজ রোগীর ওজন ধরে দেওয়া হয় এবং ৬ ঘণ্টা পর পর aPTT দেখে রেট বদলানো হয়। হেপারিন উচ্চ ঝুঁকির ওষুধ: ভায়াল ও ব্যাগের শক্তি দুইজন নার্স মিলিয়ে নাও, পাম্প ছাড়া চালাবে না, আর রক্তপাতের লক্ষণ ও প্লেটিলেট কাউন্ট দেখো। তোমার হাসপাতালের নোমোগ্রাম এর থেকে আলাদা হলে সেটাই মানবে।',
                'source' => 'Raschke RA et al. Ann Intern Med 1993;119:874-81. ACC/AHA ACS guidelines.',
            ],
            'burn-percentage-calculator' => [
                'fields' => array_merge(
                    [self::seg('age', 'Patient', ['adult' => 'Adult', 'child' => 'Child (under 10)'])],
                    self::burnRegions(),
                ),
                'formula' => [
                    'Adult: head 9, each arm 9, front of trunk 18, back of trunk 18, each leg 18, perineum 1',
                    'Child: head 18, each arm 9, front of trunk 18, back of trunk 18, each leg 13.5, perineum 1',
                    'The patient\'s palm with fingers is about 1% for small or scattered burns',
                ],
                'extra' => 'burn-next',
                'why' => 'পোড়া রোগীর শরীরের কত শতাংশ পুড়েছে (TBSA) তা দিয়ে ঠিক হয় ফ্লুইড লাগবে কি না, কত লাগবে এবং বার্ন ইউনিটে রেফার করতে হবে কি না। শুধু লালচে হওয়া উপরিভাগের পোড়া (ফোসকা ছাড়া) গুনবে না। শিশুদের মাথা শরীরের তুলনায় বড় আর পা ছোট, তাই আলাদা হিসাব। প্রাপ্তবয়স্কে ২০% ও শিশুতে ১০% এর বেশি হলে সাধারণত শিরায় ফ্লুইড লাগে।',
                'source' => 'Wallace AB, rule of nines, 1951. Lund and Browder, 1944.',
            ],

            'due-date-calculator' => [
                'fields' => [
                    self::date('lmp', 'First day of last menstrual period (LMP)'),
                    self::num('cycle', 'Usual cycle length', 'days', 20, 45, ['opt' => true, 'placeholder' => '28']),
                ],
                'formula' => [
                    "Naegele's rule: EDD = LMP + 9 months + 7 days (the same as LMP + 280 days)",
                    'For cycles longer or shorter than 28 days, add or subtract the difference',
                    'Only about 1 in 20 babies is born on the due date. Most arrive between 37 and 42 weeks',
                ],
                'why' => 'প্রথম অ্যান্টিনেটাল ভিজিটেই শেষ মাসিকের প্রথম দিন (LMP) জিজ্ঞেস করে প্রসবের সম্ভাব্য তারিখ (EDD) বের করা হয়। এর ওপর ভিত্তি করে ANC ভিজিট, টিকা ও আলট্রাসাউন্ডের সময় ঠিক হয়। মাসিক অনিয়মিত হলে বা LMP মনে না থাকলে প্রথম তিন মাসের আলট্রাসাউন্ডের তারিখই বেশি নির্ভরযোগ্য।',
                'source' => 'Naegele FC, 1812. ACOG Committee Opinion 700, 2017.',
            ],
            'gestational-age-calculator' => [
                'fields' => [
                    self::seg('mode', 'Calculate from', ['lmp' => 'LMP', 'edd' => 'Known EDD']),
                    self::date('lmp', 'First day of LMP', ['when' => 'mode=lmp']),
                    self::date('edd', 'Expected date of delivery', ['when' => 'mode=edd']),
                    self::date('on', 'Gestational age on', ['opt' => true, 'hint' => 'Leave empty for today']),
                ],
                'formula' => [
                    'Gestational age = date − LMP, written as weeks + days',
                    'From a known EDD: LMP = EDD − 280 days',
                    'First trimester to 13+6 weeks, second 14+0 to 27+6, third from 28+0',
                    'Preterm under 37 weeks, term 37+0 to 41+6, post-term 42+0 or more',
                ],
                'why' => 'প্রতিটি ANC ভিজিট, ভর্তির নোট ও রেফারাল কাগজে গর্ভকাল সপ্তাহ ও দিন হিসেবে (যেমন ৩২+৪) লিখতে হয়। ফান্ডাল হাইটের সাথে মেলানো, অ্যান্টিনেটাল স্টেরয়েড দেওয়ার সিদ্ধান্ত বা প্রিটার্ম লেবার চেনায় সঠিক গর্ভকাল জানা জরুরি। আলট্রাসাউন্ড দিয়ে EDD ঠিক করা থাকলে সেই EDD থেকে হিসাব করো।',
                'source' => 'ACOG Committee Opinion 579, Definition of term pregnancy, 2013.',
            ],
            'pregnancy-wheel' => [
                'fields' => [
                    self::date('lmp', 'First day of LMP'),
                ],
                'formula' => [
                    'Week of pregnancy counts from the first day of the LMP. EDD = LMP + 280 days',
                    'Milestone dates are LMP + the week shown × 7 days',
                    'Antenatal contacts follow the WHO 8 contact model: 12, 20, 26, 30, 34, 36, 38 and 40 weeks',
                ],
                'why' => 'কাগজের প্রেগন্যান্সি হুইলের মতোই এটি LMP থেকে আজকের সপ্তাহ, ট্রাইমেস্টার আর সামনের গুরুত্বপূর্ণ তারিখগুলো দেখায়। মাকে পরের ANC ভিজিট, আলট্রাসাউন্ড ও গ্লুকোজ টেস্টের তারিখ বুঝিয়ে দিতে এবং বিপদচিহ্ন (রক্তপাত, খিঁচুনি, প্রচণ্ড মাথাব্যথা, বাচ্চার নড়াচড়া কমে যাওয়া) মনে করিয়ে দিতে ব্যবহার করো।',
                'source' => 'WHO recommendations on antenatal care for a positive pregnancy experience, 2016.',
            ],
            'bishop-score' => [
                'fields' => [
                    self::item('dilation', 'Dilation', [0 => 'Closed', 1 => '1 to 2 cm', 2 => '3 to 4 cm', 3 => '5 cm or more']),
                    self::item('effacement', 'Effacement', [0 => '0 to 30%', 1 => '40 to 50%', 2 => '60 to 70%', 3 => '80% or more']),
                    self::item('station', 'Station', [0 => '-3', 1 => '-2', 2 => '-1 or 0', 3 => '+1 or +2']),
                    self::item('consistency', 'Consistency', [0 => 'Firm', 1 => 'Medium', 2 => 'Soft']),
                    self::item('position', 'Cervical position', [0 => 'Posterior', 1 => 'Mid', 2 => 'Anterior']),
                ],
                'formula' => [
                    'Five items. Total 0 to 13',
                    '8 or more favourable: induction is likely to succeed',
                    '6 to 7 intermediate. 5 or less unfavourable: cervical ripening is usually needed first',
                ],
                'why' => 'লেবার ইনডাকশনের আগে জরায়ুমুখ (সার্ভিক্স) কতটা প্রস্তুত তা বিশপ স্কোর দিয়ে মাপা হয়। স্কোর কম হলে আগে মিসোপ্রোস্টল বা ফলি ক্যাথেটার দিয়ে সার্ভিক্স নরম করা হয়, তারপর অক্সিটোসিন। পার ভ্যাজাইনাল পরীক্ষা জীবাণুমুক্ত পদ্ধতিতে, সম্মতি নিয়ে এবং প্রয়োজন হলেই করবে।',
                'source' => 'Bishop EH. Obstet Gynecol 1964;24:266-8.',
            ],
            default => null,
        };

        return $form ? $form + ['extra' => null, 'source' => null] : [];
    }

    private static function num(string $k, string $label, string $unit, float $min, float $max, array $extra = []): array
    {
        return ['type' => 'num', 'k' => $k, 'label' => $label, 'unit' => $unit, 'min' => $min, 'max' => $max] + $extra;
    }

    private static function seg(string $k, string $label, array $options, array $extra = []): array
    {
        return ['type' => 'seg', 'k' => $k, 'label' => $label, 'options' => $options] + $extra;
    }

    private static function sel(string $k, string $label, array $options, array $extra = []): array
    {
        return ['type' => 'sel', 'k' => $k, 'label' => $label, 'options' => $options] + $extra;
    }

    private static function item(string $k, string $label, array $options, array $extra = []): array
    {
        return ['type' => 'item', 'k' => $k, 'label' => $label, 'options' => $options] + $extra;
    }

    private static function check(string $k, string $label, float $points, array $extra = []): array
    {
        return ['type' => 'check', 'k' => $k, 'label' => $label, 'points' => $points] + $extra;
    }

    private static function date(string $k, string $label, array $extra = []): array
    {
        return ['type' => 'date', 'k' => $k, 'label' => $label] + $extra;
    }

    /** CIWA-Ar items 1-9: descriptors anchor 0, 1, 4 and 7; the levels between are graded by the nurse. */
    private static function ciwa(array $anchors): array
    {
        $options = [];
        foreach (range(0, 7) as $n) {
            $anchor = [0 => $anchors[0], 1 => $anchors[1], 4 => $anchors[2], 7 => $anchors[3]][$n] ?? null;
            $options[$n] = $anchor ?? '';
        }

        return $options;
    }

    private static function nihssMotor(): array
    {
        return [0 => 'No drift', 1 => 'Drift, does not hit the bed', 2 => 'Some effort against gravity', 3 => 'No effort against gravity, limb falls', 4 => 'No movement'];
    }

    private static function burnRegions(): array
    {
        // [key, label, adult %, child %]
        $regions = [
            ['head_f', 'Head and neck, front', 4.5, 9], ['head_b', 'Head and neck, back', 4.5, 9],
            ['trunk_f', 'Chest and abdomen', 18, 18], ['trunk_b', 'Upper and lower back', 18, 18],
            ['arm_lf', 'Left arm, front', 4.5, 4.5], ['arm_lb', 'Left arm, back', 4.5, 4.5],
            ['arm_rf', 'Right arm, front', 4.5, 4.5], ['arm_rb', 'Right arm, back', 4.5, 4.5],
            ['leg_lf', 'Left leg, front', 9, 6.75], ['leg_lb', 'Left leg, back', 9, 6.75],
            ['leg_rf', 'Right leg, front', 9, 6.75], ['leg_rb', 'Right leg, back', 9, 6.75],
            ['perineum', 'Perineum and genitals', 1, 1],
        ];

        return array_map(fn ($r) => self::check('r_'.$r[0], $r[1], $r[2], ['alt' => $r[3], 'region' => true]), $regions);
    }
}
