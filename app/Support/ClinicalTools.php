<?php

namespace App\Support;

/**
 * Registry of the public clinical calculators. The hub, the show route and the
 * sitemap all read from here, so a tool exists once it is listed in TOOLS and
 * has a form in ClinicalToolForms plus a calculator in mod-tools.js.
 */
class ClinicalTools
{
    /** Bump when formulas or copy change so the sitemap lastmod moves with them. */
    public const UPDATED = '2026-11-02';

    public const GROUPS = [
        'daily' => 'Daily calculations',
        'scores' => 'Assessment scores',
        'specialty' => 'Specialty calculators',
        'obstetric' => 'Obstetrics and midwifery',
    ];

    public const START = ['drug-dosage-calculator', 'iv-drip-rate-calculator', 'bmi-calculator', 'pediatric-dose-calculator', 'apgar-score'];

    // slug => [group, icon, name, summary, SEO title, SEO description, keywords]
    private const TOOLS = [
        'drug-dosage-calculator' => ['daily', 'pill', 'Drug Dosage', 'Tablets or ml to give from the ordered dose and the stock strength.', 'Drug Dosage Calculator for Nurses', 'Work out the dose per administration, weight-based mg/kg doses and how many tablets or ml to give from the stock strength.', 'drug dosage calculator bangla, nursing dose calculation, mg/kg dose, ঔষধের ডোজ ক্যালকুলেটর'],
        'iv-drip-rate-calculator' => ['daily', 'droplet', 'IV Drip Rate', 'Drops per minute and ml per hour for any drip set.', 'IV Drip Rate Calculator (drops/min and ml/hr)', 'Calculate IV drip rate in drops per minute and ml per hour from volume, time and drop factor 10, 15, 20 or 60.', 'iv drip rate calculator bangla, drops per minute, ml per hour, স্যালাইনের ফোঁটা হিসাব'],
        'bmi-calculator' => ['daily', 'ruler', 'BMI', 'Body mass index with Asian cut-offs and a healthy weight range.', 'BMI Calculator with Asian Cut-offs', 'Body mass index calculator with WHO and Asian cut-offs, a healthy weight range for the height and a plain Bangla interpretation.', 'bmi calculator bangla, asian bmi cut off, বিএমআই ক্যালকুলেটর'],
        'bsa-calculator' => ['daily', 'layers', 'Body Surface Area', 'BSA in square metres by the Mosteller formula.', 'Body Surface Area (BSA) Calculator, Mosteller', 'Calculate body surface area in m² with the Mosteller formula from height and weight, used for chemotherapy and some paediatric doses.', 'bsa calculator, mosteller formula, body surface area bangla'],
        'ideal-body-weight-calculator' => ['daily', 'user-check', 'Ideal Body Weight', 'Ideal and adjusted body weight by the Devine formula.', 'Ideal Body Weight Calculator (Devine)', 'Ideal body weight by the Devine formula, with adjusted body weight for patients well above their ideal weight.', 'ideal body weight calculator, devine formula, adjusted body weight'],
        'pediatric-dose-calculator' => ['daily', 'heart', 'Pediatric Dose', "Child dose from the adult dose by Fried's, Clark's or Young's rule.", "Pediatric Dose Calculator (Fried's, Clark's, Young's Rule)", "Estimate a child's dose from the adult dose using Fried's rule for infants, Clark's rule by weight and Young's rule by age.", "pediatric dose calculator bangla, clark's rule, young's rule, fried's rule, শিশুর ওষুধের ডোজ"],
        'fluid-requirement-calculator' => ['daily', 'cycle', 'Fluid Requirement', 'Maintenance fluid by Holliday-Segar and burn fluid by Parkland.', 'Fluid Requirement Calculator (Holliday-Segar and Parkland)', 'Daily and hourly maintenance fluid by the Holliday-Segar 4-2-1 rule, and burn resuscitation volume by the Parkland formula.', 'maintenance fluid calculator, holliday segar, parkland formula, burn fluid calculation bangla'],
        'oxygen-fio2-calculator' => ['daily', 'cloud', 'Oxygen Flow and FiO2', 'Estimated FiO2 for nasal cannula, face mask, non-rebreather and Venturi.', 'Oxygen Flow Rate and FiO2 Estimate by Device', 'Estimate the inspired oxygen (FiO2) for a nasal cannula, simple face mask, non-rebreather mask or Venturi mask at a given flow.', 'fio2 calculator, oxygen flow rate nasal cannula, venturi mask fio2, অক্সিজেন ফ্লো'],
        'unit-converter' => ['daily', 'refresh', 'Unit Converter', 'Pounds and kilograms, °F and °C, inches and cm, g, mg and mcg.', 'Medical Unit Converter (lb/kg, °F/°C, inch/cm, mg/mcg)', 'Convert weight, temperature, length and small masses used on wards: lb to kg, Fahrenheit to Celsius, inch to cm and mg to mcg.', 'lb to kg, fahrenheit to celsius, mg to mcg converter, ইউনিট কনভার্টার'],
        'meq-mmol-converter' => ['daily', 'microscope', 'mEq and mmol Converter', 'Convert mEq, mmol and mg for common electrolytes.', 'mEq to mmol Converter for Electrolytes', 'Convert between mEq, mmol and mg for sodium, potassium, chloride, calcium, magnesium, bicarbonate and common salts, with valence.', 'meq to mmol converter, kcl mmol, electrolyte conversion'],

        'apgar-score' => ['scores', 'star', 'APGAR Score', 'Newborn condition at 1 and 5 minutes after birth.', 'APGAR Score Calculator for Newborns', 'Score a newborn at 1 and 5 minutes on appearance, pulse, grimace, activity and respiration, with the meaning of each total.', 'apgar score calculator bangla, newborn apgar, এপগার স্কোর'],
        'glasgow-coma-scale' => ['scores', 'eye', 'Glasgow Coma Scale', 'Level of consciousness from eye, verbal and motor response.', 'Glasgow Coma Scale (GCS) Calculator', 'Calculate the Glasgow Coma Scale from eye opening, verbal and motor response, with mild, moderate and severe bands.', 'gcs calculator, glasgow coma scale bangla, জিসিএস'],
        'braden-scale' => ['scores', 'shield', 'Braden Scale', 'Pressure ulcer risk from six bedside checks.', 'Braden Scale for Pressure Ulcer Risk', 'Score pressure injury risk with the Braden scale: sensory perception, moisture, activity, mobility, nutrition and friction.', 'braden scale calculator, pressure ulcer risk, বেডসোর ঝুঁকি'],
        'morse-fall-scale' => ['scores', 'alert', 'Morse Fall Scale', 'Fall risk for admitted patients.', 'Morse Fall Scale Calculator', 'Assess fall risk in hospital patients with the Morse Fall Scale and see the risk level for the total score.', 'morse fall scale, fall risk assessment nursing, পড়ে যাওয়ার ঝুঁকি'],
        'wong-baker-pain-scale' => ['scores', 'pulse', 'Wong-Baker Pain Scale', 'Faces pain rating from 0 to 10 for children and adults.', 'Wong-Baker FACES Pain Rating Scale', 'Rate pain from 0 to 10 with the Wong-Baker FACES scale and see whether it is mild, moderate or severe.', 'wong baker pain scale, faces pain scale, ব্যথার স্কেল'],
        'rass-sedation-scale' => ['scores', 'moon', 'RASS', 'Richmond agitation and sedation level in ICU patients.', 'Richmond Agitation-Sedation Scale (RASS)', 'Pick the RASS level from +4 combative to -5 unarousable and see what it means for sedation targets.', 'rass score, richmond agitation sedation scale, icu sedation'],
        'ciwa-ar-calculator' => ['scores', 'clipboard-check', 'CIWA-Ar', 'Alcohol withdrawal severity from ten items.', 'CIWA-Ar Alcohol Withdrawal Score', 'Score alcohol withdrawal with the ten-item CIWA-Ar scale and see minimal, mild to moderate or severe withdrawal.', 'ciwa ar calculator, alcohol withdrawal scale'],
        'qsofa-score' => ['scores', 'target', 'qSOFA', 'Quick bedside sepsis risk check outside the ICU.', 'qSOFA Score Calculator for Sepsis', 'Quick SOFA: respiratory rate, mental status and systolic blood pressure to flag adults with suspected infection at higher risk.', 'qsofa calculator, sepsis screening, সেপসিস'],
        'news2-score' => ['scores', 'bar-chart', 'NEWS2', 'National Early Warning Score from routine vital signs.', 'NEWS2 Score Calculator (National Early Warning Score)', 'Calculate NEWS2 from respiration rate, SpO2, oxygen, blood pressure, pulse, consciousness and temperature, with the clinical response.', 'news2 calculator, early warning score, vital signs score bangla'],
        'shock-index-calculator' => ['scores', 'zap', 'Shock Index', 'Heart rate divided by systolic blood pressure.', 'Shock Index Calculator', 'Shock index from heart rate and systolic blood pressure, an early sign of hidden blood loss or sepsis.', 'shock index calculator, postpartum haemorrhage shock index'],
        'nihss-stroke-scale' => ['scores', 'sliders', 'NIH Stroke Scale', 'Stroke severity from fifteen neurological checks.', 'NIH Stroke Scale (NIHSS) Calculator', 'Score stroke severity with all fifteen NIHSS items and see minor, moderate or severe stroke.', 'nihss calculator, stroke scale, স্ট্রোক স্কেল'],

        'wells-dvt-score' => ['specialty', 'route', 'Wells Score for DVT', 'Pre-test probability of deep vein thrombosis.', 'Wells Score for DVT Calculator', 'Wells criteria for deep vein thrombosis: DVT likely or unlikely, and low, moderate or high probability.', 'wells score dvt, deep vein thrombosis risk'],
        'wells-pe-score' => ['specialty', 'compass', 'Wells Score for PE', 'Pre-test probability of pulmonary embolism.', 'Wells Score for Pulmonary Embolism', 'Wells criteria for pulmonary embolism: PE likely or unlikely, and low, moderate or high probability.', 'wells score pe, pulmonary embolism risk'],
        'cha2ds2-vasc-score' => ['specialty', 'heart-pulse', 'CHA2DS2-VASc', 'Stroke risk in atrial fibrillation.', 'CHA2DS2-VASc Score Calculator', 'Stroke risk in atrial fibrillation with CHA2DS2-VASc, and when anticoagulation is usually considered for men and women.', 'cha2ds2 vasc calculator, atrial fibrillation stroke risk'],
        'curb-65-score' => ['specialty', 'stethoscope', 'CURB-65', 'Pneumonia severity and where to treat.', 'CURB-65 Pneumonia Severity Score', 'CURB-65 for community-acquired pneumonia: confusion, urea, respiratory rate, blood pressure and age 65 or over.', 'curb 65 calculator, pneumonia severity'],
        'creatinine-clearance-calculator' => ['specialty', 'filter', 'Creatinine Clearance', 'Kidney function for drug dosing by Cockcroft-Gault.', 'Creatinine Clearance Calculator (Cockcroft-Gault)', 'Estimate creatinine clearance in ml/min with the Cockcroft-Gault equation, in mg/dL or µmol/L.', 'creatinine clearance calculator, cockcroft gault, crcl'],
        'egfr-calculator' => ['specialty', 'chart', 'eGFR', 'Estimated GFR by CKD-EPI 2021 with CKD stage.', 'eGFR Calculator (CKD-EPI 2021)', 'Estimated glomerular filtration rate by the race-free CKD-EPI 2021 creatinine equation, with the CKD G stage.', 'egfr calculator, ckd epi 2021, kidney function bangla'],
        'map-calculator' => ['specialty', 'heart', 'Mean Arterial Pressure', 'MAP from systolic and diastolic pressure.', 'Mean Arterial Pressure (MAP) Calculator', 'Mean arterial pressure from systolic and diastolic blood pressure, with the 65 mmHg perfusion target.', 'map calculator, mean arterial pressure formula'],
        'anion-gap-calculator' => ['specialty', 'grid', 'Anion Gap', 'Anion gap with optional potassium and albumin correction.', 'Anion Gap Calculator with Albumin Correction', 'Calculate the serum anion gap from sodium, chloride and bicarbonate, with potassium and albumin-corrected values.', 'anion gap calculator, albumin corrected anion gap'],
        'insulin-dose-calculator' => ['specialty', 'pen', 'Insulin Dose', 'Weight-based daily dose, basal and bolus split, correction factor.', 'Insulin Dose Calculator (TDD, Basal-Bolus, 1800 Rule)', 'Weight-based total daily insulin dose split into basal and bolus, with the 1800 rule correction factor and a correction dose.', 'insulin dose calculator, basal bolus, 1800 rule, ইনসুলিন ডোজ'],
        'heparin-dose-calculator' => ['specialty', 'shield-check', 'Heparin Dose', 'Weight-based bolus and infusion with ml per hour.', 'Weight-Based Heparin Dose Calculator', 'Weight-based unfractionated heparin bolus and infusion rate for VTE and ACS, converted to ml per hour.', 'heparin dose calculator, weight based heparin nomogram'],
        'burn-percentage-calculator' => ['specialty', 'sun', 'Burn Area (Rule of Nines)', 'Total body surface area burned for adults and children.', 'Burn Percentage Calculator, Rule of Nines', 'Tick the burned body regions to get the % total body surface area by the rule of nines for adults and children.', 'rule of nines calculator, burn percentage, tbsa burn bangla, পোড়ার শতাংশ'],

        'due-date-calculator' => ['obstetric', 'calendar', 'Due Date (EDD)', "Expected date of delivery by Naegele's rule.", "Due Date Calculator (EDD by Naegele's Rule)", "Expected date of delivery from the last menstrual period by Naegele's rule, adjusted for cycle length.", 'edd calculator bangla, due date calculator, naegele rule, প্রসবের সম্ভাব্য তারিখ'],
        'gestational-age-calculator' => ['obstetric', 'clock', 'Gestational Age', 'Weeks and days of pregnancy from the LMP or the EDD.', 'Gestational Age Calculator (from LMP or EDD)', 'Find the gestational age in weeks and days on any date from the last menstrual period or the expected date of delivery.', 'gestational age calculator, pregnancy weeks calculator bangla, গর্ভকাল'],
        'pregnancy-wheel' => ['obstetric', 'target', 'Pregnancy Wheel', 'Week, trimester and key antenatal milestones from the LMP.', 'Pregnancy Wheel: Week, Trimester and Milestones', 'Pick the LMP to see the current week, trimester, due date and dates for scans, screening and antenatal contacts.', 'pregnancy wheel online, antenatal schedule, pregnancy week calculator'],
        'bishop-score' => ['obstetric', 'clipboard', 'Bishop Score', 'Cervical readiness before induction of labour.', 'Bishop Score Calculator for Induction of Labour', 'Score the cervix on dilation, effacement, station, consistency and position before induction of labour.', 'bishop score calculator, induction of labour, cervical ripening'],
    ];

    public static function all(): array
    {
        $tools = [];
        foreach (self::TOOLS as $slug => [$group, $icon, $name, $summary, $title, $description, $keywords]) {
            $tools[$slug] = compact('slug', 'group', 'icon', 'name', 'summary', 'title', 'description', 'keywords');
        }

        return $tools;
    }

    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    public static function slugs(): array
    {
        return array_keys(self::TOOLS);
    }

    public static function grouped(): array
    {
        $grouped = array_fill_keys(array_keys(self::GROUPS), []);
        foreach (self::all() as $slug => $tool) {
            $grouped[$tool['group']][$slug] = $tool;
        }

        return $grouped;
    }

    public static function startHere(): array
    {
        return array_map(fn (string $slug) => self::find($slug), self::START);
    }

    /** [url, lastmod] pairs for the sitemap: the hub first, then every tool. */
    public static function sitemap(): array
    {
        return [
            [route('tools.index'), self::UPDATED],
            ...array_map(fn (string $slug) => [route('tools.show', $slug), self::UPDATED], self::slugs()),
        ];
    }
}
