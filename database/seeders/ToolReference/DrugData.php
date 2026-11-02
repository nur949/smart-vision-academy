<?php

namespace Database\Seeders\ToolReference;

/**
 * Starter drug content. Doses are conservative standard adult doses for study,
 * always to be checked against the prescriber's order and current guideline.
 */
class DrugData
{
    private const VERIFY = ' Verify with prescriber.';

    public static function drugs(): array
    {
        $rows = [
            // [generic, brands, class, uses, adult dose, side effects, nursing considerations]
            ['Paracetamol', 'Napa, Ace', 'Analgesic and antipyretic', 'Fever, mild to moderate pain.', '500 mg to 1 g by mouth every 4 to 6 hours; no more than 4 g in 24 hours (less in liver disease or low body weight).', 'Rare at normal doses. Overdose causes liver damage that may show only after 1 to 3 days.', "Check all other medicines for hidden paracetamol before giving.\nRecord the time of each dose so the 24-hour maximum is not crossed.\nReport any suspected overdose at once, even if the patient looks well."],
            ['Diclofenac', 'Clofenac', 'NSAID (non-steroidal anti-inflammatory)', 'Pain and inflammation: arthritis, sprains, after surgery, renal colic.', '50 mg by mouth two or three times daily after food; no more than 150 mg a day.', 'Heartburn, gastric ulcer and bleeding, kidney injury, raised blood pressure.', "Give after food.\nAsk about peptic ulcer, asthma, kidney disease and pregnancy before giving.\nWatch urine output and blood pressure in older patients."],
            ['Aspirin (low dose)', 'Ecosprin, Disprin', 'Antiplatelet', 'Prevention of heart attack and stroke in people at risk.', '75 mg by mouth once daily after food.', 'Indigestion, gastric bleeding, bruising.', "Give after food.\nWatch for black stools, vomiting blood and unusual bruising.\nNot for children under 16 years except on specialist advice."],
            ['Clopidogrel', null, 'Antiplatelet', 'After heart attack, stent or stroke; often with aspirin.', '75 mg by mouth once daily.', 'Bleeding, bruising, indigestion.', "Do not stop without the prescriber's advice, especially after a stent.\nAsk the prescriber about holding it before surgery.\nWatch for signs of bleeding."],
            ['Warfarin', null, 'Oral anticoagulant', 'Prevention and treatment of clots: atrial fibrillation, DVT, heart valves.', null, 'Bleeding: gums, nose, urine, black stools, heavy periods.', "Dose is set by INR; check the latest INR before each dose.\nGive at the same time each day.\nTeach the patient to keep a steady diet of green leafy vegetables and to report bleeding.\nMany drugs change its effect; check interactions every time a drug is added."],
            ['Omeprazole', 'Seclo', 'Proton pump inhibitor', 'Peptic ulcer, reflux, protection of the stomach with NSAIDs.', '20 mg by mouth once daily, 30 to 60 minutes before breakfast.', 'Headache, diarrhoea; with long use low magnesium and vitamin B12.', "Give before breakfast for best effect.\nSwallow capsules whole.\nReduces the effect of clopidogrel; tell the prescriber if both are ordered."],
            ['Esomeprazole', 'Maxpro, Sergel', 'Proton pump inhibitor', 'Peptic ulcer, reflux, Helicobacter pylori treatment with antibiotics.', '20 to 40 mg by mouth once daily before breakfast.', 'Headache, diarrhoea, abdominal pain.', "Give before breakfast.\nSwallow whole; do not crush.\nReview the need for long-term use."],
            ['Aluminium and magnesium hydroxide (antacid)', null, 'Antacid', 'Heartburn and acid indigestion.', '10 to 20 mL or 1 to 2 tablets chewed, between meals and at bedtime.', 'Constipation (aluminium) or diarrhoea (magnesium).', "Give at least 2 hours apart from ciprofloxacin, iron, levothyroxine and many other drugs.\nUse with care in kidney failure."],
            ['Metformin', 'Comet', 'Biguanide (oral antidiabetic)', 'Type 2 diabetes.', '500 mg by mouth once or twice daily with meals, increased slowly; usual maximum 2 g a day.', 'Nausea, diarrhoea, metallic taste; rarely lactic acidosis.', "Give with or after meals.\nUsually withheld before iodine contrast and major surgery; check the order.\nAsk the prescriber if kidney function is poor."],
            ['Gliclazide', 'Comprid', 'Sulfonylurea (oral antidiabetic)', 'Type 2 diabetes.', '40 to 80 mg by mouth once daily with breakfast; the prescriber adjusts the dose.', 'Hypoglycaemia, weight gain.', "Give with breakfast; do not give if the patient is not eating.\nKnow the signs of low sugar: sweating, shaking, confusion.\nCheck blood sugar if the patient feels unwell."],
            ['Insulin (soluble, regular)', 'Actrapid', 'Short-acting insulin', 'Diabetes; hyperglycaemic emergencies by IV infusion.', null, 'Hypoglycaemia, injection site lumps.', "Two nurses check the dose against the order.\nUse an insulin syringe or pen, never an ordinary syringe.\nGive 30 minutes before a meal and make sure food is available.\nRotate injection sites."],
            ['Amlodipine', 'Camlodin', 'Calcium channel blocker', 'High blood pressure, angina.', '5 mg by mouth once daily; up to 10 mg.', 'Ankle swelling, flushing, headache.', "Check blood pressure before giving.\nAnkle swelling is common; report it but do not stop the drug without advice."],
            ['Losartan', 'Angilock, Osartil', 'Angiotensin receptor blocker (ARB)', 'High blood pressure, diabetic kidney disease, heart failure.', '50 mg by mouth once daily; up to 100 mg.', 'Dizziness, high potassium, kidney function changes.', "Check blood pressure and potassium.\nNot for use in pregnancy.\nAvoid potassium supplements unless ordered."],
            ['Ramipril', null, 'ACE inhibitor', 'High blood pressure, heart failure, after heart attack.', '2.5 mg by mouth once daily at the start; the prescriber increases it, usually up to 10 mg.', 'Dry cough, dizziness, high potassium; rarely swelling of lips and tongue (angioedema).', "Watch the first dose for low blood pressure.\nReport facial or tongue swelling at once.\nNot for use in pregnancy.\nCheck potassium and creatinine."],
            ['Atenolol', null, 'Beta blocker', 'High blood pressure, angina, some arrhythmias.', '25 to 50 mg by mouth once daily.', 'Slow pulse, tiredness, cold hands; can worsen asthma.', "Check pulse and blood pressure before giving; hold and report if pulse is below 60 unless ordered otherwise.\nAvoid in asthma.\nCan hide the warning signs of low sugar in diabetics."],
            ['Furosemide', 'Lasix', 'Loop diuretic', 'Oedema in heart, kidney and liver disease; acute pulmonary oedema.', '20 to 40 mg by mouth in the morning; IV doses only as ordered.', 'Low potassium, dehydration, low blood pressure; ringing in the ears with fast IV doses.', "Give in the morning so the patient is not up at night.\nRecord intake, output and daily weight.\nCheck potassium."],
            ['Spironolactone', 'Aldactone', 'Potassium-sparing diuretic', 'Heart failure, ascites in liver disease, high blood pressure.', '25 to 100 mg by mouth daily.', 'High potassium, breast tenderness or enlargement.', "Check potassium regularly.\nAvoid potassium supplements unless ordered.\nTake care with ACE inhibitors and ARBs."],
            ['Potassium chloride', null, 'Electrolyte replacement', 'Low potassium.', null, 'Stomach irritation (oral); high potassium; IV pain and dangerous rhythms if given too fast.', "Never give IV potassium as a bolus or push.\nUse premixed bags where possible and a pump for infusion.\nCheck the latest potassium and urine output before giving."],
            ['Digoxin', 'Lanoxin', 'Cardiac glycoside', 'Atrial fibrillation rate control, heart failure.', null, 'Toxicity: nausea, vomiting, poor appetite, yellow or blurred vision, slow or irregular pulse.', "Count the apical pulse for a full minute before each dose; hold and report if below 60.\nLow potassium increases toxicity.\nReport nausea and vision changes."],
            ['Atorvastatin', 'Atova', 'Statin (lipid lowering)', 'High cholesterol; prevention of heart attack and stroke.', '10 to 20 mg by mouth once daily; the prescriber may increase it up to 80 mg.', 'Muscle pain, raised liver enzymes.', "Report unexplained muscle pain or weakness.\nNot for use in pregnancy."],
            ['Ciprofloxacin', 'Ciprocin', 'Fluoroquinolone antibiotic', 'Urinary tract infection, typhoid, some gut and bone infections.', '250 to 500 mg by mouth twice daily, as ordered.', 'Nausea, diarrhoea, tendon pain or rupture, dizziness, low or high blood sugar.', "Give 2 hours before or 6 hours after antacids, calcium, iron or milk.\nEncourage plenty of fluid.\nReport tendon pain at once."],
            ['Azithromycin', 'Zimax, Azithrocin', 'Macrolide antibiotic', 'Chest infections, typhoid, some sexually transmitted infections, trachoma.', '500 mg by mouth once daily for 3 days, or as ordered.', 'Diarrhoea, abdominal pain; rarely heart rhythm changes (long QT).', "Complete the full course.\nTake care in patients with heart rhythm problems."],
            ['Metronidazole', 'Amodis, Flagyl', 'Nitroimidazole antibiotic', 'Amoebic dysentery, giardiasis, anaerobic and some vaginal infections.', '400 mg by mouth three times daily, usually for 5 to 7 days.', 'Metallic taste, nausea, dark urine.', "Give with or after food.\nNo alcohol during treatment and for 48 hours after.\nGreatly increases the effect of warfarin."],
            ['Calcium carbonate', 'Calbo', 'Calcium supplement', 'Calcium deficiency, osteoporosis (often with vitamin D), pregnancy supplement.', 'Usually 500 mg to 1 g of elemental calcium a day in divided doses with food.', 'Constipation, bloating.', "Give 4 hours apart from levothyroxine and 2 to 6 hours apart from ciprofloxacin.\nSeparate from iron tablets."],
            ['Levothyroxine', 'Thyrox', 'Thyroid hormone', 'Hypothyroidism.', 'Often started at 25 to 50 micrograms by mouth once daily; adjusted by TSH.', 'Too much causes palpitations, weight loss, tremor and sleep problems.', "Give on an empty stomach 30 to 60 minutes before breakfast.\nKeep 4 hours apart from calcium, iron and antacids.\nMay increase the effect of warfarin."],
        ];

        return array_map(fn ($r) => [
            'generic_name' => $r[0], 'brand_examples' => $r[1], 'drug_class' => $r[2], 'uses' => $r[3],
            'adult_dose' => $r[4] ? $r[4].self::VERIFY : null,
            'side_effects' => $r[5], 'nursing_considerations' => $r[6],
        ], $rows);
    }

    public static function interactions(): array
    {
        return [
            // [drug A, drug B, severity, what happens, nursing action]
            ['Warfarin', 'Aspirin (low dose)', 'major', 'Both thin the blood in different ways. The risk of serious bleeding, including in the gut and brain, rises sharply.', 'Confirm the combination is intended. Watch for bleeding, black stools and bruising, check INR as ordered and report any bleeding at once.'],
            ['Warfarin', 'Clopidogrel', 'major', 'Combined anticoagulant and antiplatelet effect greatly increases bleeding risk.', 'Confirm with the prescriber. Monitor INR and look for bleeding signs every shift.'],
            ['Warfarin', 'Diclofenac', 'major', 'NSAIDs irritate the stomach and stop platelets working, adding to warfarin bleeding risk.', 'Ask the prescriber for paracetamol instead where possible. Watch for gut bleeding.'],
            ['Warfarin', 'Ciprofloxacin', 'major', 'Ciprofloxacin can raise the INR and the risk of bleeding.', 'Ask for an INR check 3 to 5 days after starting. Watch for bleeding.'],
            ['Warfarin', 'Metronidazole', 'major', 'Metronidazole slows the breakdown of warfarin and can raise the INR sharply.', 'Tell the prescriber; a warfarin dose reduction and close INR checks are usually needed.'],
            ['Warfarin', 'Levothyroxine', 'moderate', 'As thyroid levels rise, warfarin works more strongly and the INR goes up.', 'Check INR when levothyroxine is started or the dose changes.'],
            ['Warfarin', 'Paracetamol', 'minor', 'Regular use above about 2 g a day for several days can raise the INR.', 'Occasional doses are fine. Tell the prescriber if regular high doses are given.'],
            ['Warfarin', 'Omeprazole', 'minor', 'May raise the INR slightly in some patients.', 'Check INR after starting.'],
            ['Warfarin', 'Atorvastatin', 'minor', 'Small rise in INR is possible when the statin is started.', 'Check INR after starting.'],
            ['Aspirin (low dose)', 'Clopidogrel', 'moderate', 'Often given together on purpose after a heart attack or stent, but bleeding risk is higher.', 'Check the order is intended and its duration. Watch for bleeding; a stomach-protecting drug is often added.'],
            ['Aspirin (low dose)', 'Diclofenac', 'moderate', 'Higher risk of stomach ulcer and bleeding; NSAIDs may also weaken the heart protection from aspirin.', 'Give after food. Ask the prescriber about stomach protection. Report indigestion or black stools.'],
            ['Clopidogrel', 'Omeprazole', 'moderate', 'Omeprazole reduces the activation of clopidogrel, so it may protect the heart less.', 'Tell the prescriber; a different stomach drug such as pantoprazole is often preferred.'],
            ['Clopidogrel', 'Esomeprazole', 'moderate', 'Esomeprazole also reduces the activation of clopidogrel.', 'Tell the prescriber; pantoprazole is often preferred.'],
            ['Ciprofloxacin', 'Aluminium and magnesium hydroxide (antacid)', 'moderate', 'The antacid binds ciprofloxacin in the gut so much less is absorbed and the infection may not clear.', 'Give ciprofloxacin 2 hours before or 6 hours after the antacid.'],
            ['Ciprofloxacin', 'Calcium carbonate', 'moderate', 'Calcium binds ciprofloxacin and reduces absorption.', 'Give ciprofloxacin 2 hours before or 6 hours after calcium.'],
            ['Ciprofloxacin', 'Gliclazide', 'moderate', 'Ciprofloxacin can cause low blood sugar, especially with sulfonylureas in older patients.', 'Check blood sugar more often and teach the signs of hypoglycaemia.'],
            ['Levothyroxine', 'Calcium carbonate', 'moderate', 'Calcium reduces levothyroxine absorption.', 'Keep doses at least 4 hours apart.'],
            ['Levothyroxine', 'Aluminium and magnesium hydroxide (antacid)', 'moderate', 'Antacids reduce levothyroxine absorption.', 'Keep doses at least 4 hours apart.'],
            ['Ramipril', 'Potassium chloride', 'major', 'ACE inhibitors keep potassium in the body. Adding potassium can cause dangerous hyperkalaemia and cardiac arrest.', 'Do not give potassium supplements unless clearly ordered with a recent potassium result. Report potassium above 5.0 mmol/L.'],
            ['Ramipril', 'Spironolactone', 'major', 'Both raise potassium; severe hyperkalaemia is possible, especially in kidney disease.', 'Check potassium and creatinine as ordered. Report weakness, slow pulse or potassium above 5.0 mmol/L.'],
            ['Losartan', 'Potassium chloride', 'major', 'ARBs keep potassium in the body; added potassium can cause dangerous hyperkalaemia.', 'Give potassium only with a clear order and a recent potassium result.'],
            ['Losartan', 'Spironolactone', 'major', 'Both raise potassium; risk of severe hyperkalaemia.', 'Monitor potassium and kidney function closely.'],
            ['Spironolactone', 'Potassium chloride', 'major', 'A potassium-sparing diuretic plus potassium can cause life-threatening hyperkalaemia.', 'Question the order. Give only with a recent potassium result and the prescriber\'s confirmation.'],
            ['Ramipril', 'Diclofenac', 'moderate', 'NSAIDs reduce the blood pressure effect and, with a diuretic as well, can cause acute kidney injury.', 'Watch blood pressure and urine output. Ask for an alternative painkiller in kidney disease or dehydration.'],
            ['Losartan', 'Diclofenac', 'moderate', 'NSAIDs reduce the blood pressure effect and can harm the kidneys.', 'Watch blood pressure and urine output.'],
            ['Furosemide', 'Diclofenac', 'moderate', 'NSAIDs weaken the diuretic effect and add to kidney risk.', 'Record intake, output and weight. Report falling urine output.'],
            ['Furosemide', 'Digoxin', 'moderate', 'Furosemide lowers potassium, and low potassium makes digoxin toxicity more likely.', 'Check potassium. Count the apical pulse before digoxin and report nausea or vision changes.'],
            ['Digoxin', 'Spironolactone', 'moderate', 'Spironolactone can raise digoxin levels.', 'Watch for signs of digoxin toxicity and check levels if ordered.'],
            ['Digoxin', 'Azithromycin', 'moderate', 'Macrolide antibiotics can raise digoxin levels.', 'Watch pulse and for nausea or vision changes during the course.'],
            ['Insulin (soluble, regular)', 'Atenolol', 'moderate', 'Beta blockers can hide the shaking and fast pulse of hypoglycaemia and slow recovery from it.', 'Check blood sugar regularly; sweating may be the only warning sign.'],
            ['Gliclazide', 'Atenolol', 'moderate', 'Beta blockers can mask the warning signs of low blood sugar.', 'Check blood sugar if the patient is sweaty, confused or unwell.'],
            ['Atenolol', 'Amlodipine', 'minor', 'Often used together on purpose; blood pressure and pulse can drop more than expected.', 'Check blood pressure and pulse before giving. Warn the patient to stand up slowly.'],
            ['Atorvastatin', 'Amlodipine', 'minor', 'Amlodipine slightly raises statin levels.', 'Report muscle pain.'],
            ['Atorvastatin', 'Azithromycin', 'minor', 'Small risk of higher statin levels and muscle pain.', 'Report muscle pain or dark urine.'],
        ];
    }

    public static function antibiotics(): array
    {
        $rows = [
            // [name, class, common uses, main side effects, nursing points, nursing points Bangla]
            ['Amoxicillin', 'Penicillin', 'Chest, ear, throat and urinary infections; H. pylori with other drugs.', 'Rash, diarrhoea; allergy.', 'Ask about penicillin allergy before the first dose.', 'প্রথম ডোজের আগে পেনিসিলিন অ্যালার্জি জিজ্ঞেস করুন।'],
            ['Amoxicillin and clavulanic acid', 'Penicillin with beta-lactamase inhibitor', 'Bites, sinus, chest and skin infections.', 'Diarrhoea, rash; rarely jaundice.', 'Give at the start of a meal. Ask about penicillin allergy.', 'খাবারের শুরুতে দিন; পেনিসিলিন অ্যালার্জি জিজ্ঞেস করুন।'],
            ['Flucloxacillin', 'Penicillin (anti-staphylococcal)', 'Skin and soft tissue infections, cellulitis, wound infection.', 'Diarrhoea; rarely liver problems.', 'Give on an empty stomach, 1 hour before food. Ask about penicillin allergy.', 'খালি পেটে দিন; পেনিসিলিন অ্যালার্জি জিজ্ঞেস করুন।'],
            ['Benzylpenicillin', 'Penicillin', 'Meningitis, pneumonia, syphilis, neonatal sepsis with gentamicin.', 'Allergy including anaphylaxis.', 'Keep adrenaline ready for the first dose. Observe for 30 minutes after.', 'প্রথম ডোজে অ্যাড্রেনালিন প্রস্তুত রাখুন; ৩০ মিনিট পর্যবেক্ষণ করুন।'],
            ['Cefixime', 'Third-generation cephalosporin (oral)', 'Typhoid, urinary tract infection, gonorrhoea.', 'Diarrhoea, abdominal pain.', 'Complete the full course. Take care with penicillin allergy history.', 'পুরো কোর্স শেষ করতে বলুন।'],
            ['Cefuroxime', 'Second-generation cephalosporin', 'Chest and urinary infections, surgical prophylaxis.', 'Diarrhoea, rash.', 'Give oral tablets after food.', 'ট্যাবলেট খাবারের পরে দিন।'],
            ['Ceftriaxone', 'Third-generation cephalosporin (injection)', 'Meningitis, severe pneumonia, typhoid, sepsis, gonorrhoea.', 'Diarrhoea, pain at injection site; gallbladder sludge.', "Never mix or run with calcium-containing fluids such as Ringer's lactate. Flush the line with saline before and after.", 'রিঙ্গার্স ল্যাকটেট বা ক্যালসিয়ামযুক্ত তরলের সঙ্গে কখনো মেশাবেন না।'],
            ['Ceftazidime', 'Third-generation cephalosporin (anti-pseudomonal)', 'Hospital infections including Pseudomonas.', 'Diarrhoea, rash, phlebitis.', 'Reduce dose in kidney failure as ordered.', 'কিডনি বিকলে ডোজ কমানো হয়।'],
            ['Meropenem', 'Carbapenem', 'Severe hospital-acquired and resistant infections.', 'Diarrhoea, headache; seizures at high doses.', 'Reserve antibiotic. Give on time to keep levels steady. Report seizures.', 'সময়মতো দিন; খিঁচুনি হলে জানান।'],
            ['Azithromycin', 'Macrolide', 'Chest infection, typhoid, trachoma, chlamydia.', 'Diarrhoea, nausea; long QT.', 'Take care with heart rhythm problems and other QT-prolonging drugs.', 'হৃৎছন্দের সমস্যা থাকলে সতর্ক থাকুন।'],
            ['Clarithromycin', 'Macrolide', 'Chest infections, H. pylori eradication.', 'Taste change, nausea; many drug interactions.', 'Check interactions, especially with statins and warfarin.', 'স্ট্যাটিন ও ওয়ারফারিনের সঙ্গে মিথস্ক্রিয়া দেখুন।'],
            ['Doxycycline', 'Tetracycline', 'Chest infections, leptospirosis, scrub typhus, acne, cholera.', 'Heartburn, sun sensitivity; stains growing teeth.', 'Give upright with a full glass of water. Not in pregnancy or children under 8 years. Keep apart from antacids, iron and milk.', 'সোজা হয়ে পুরো গ্লাস পানি দিয়ে খাওয়ান; গর্ভাবস্থায় নয়।'],
            ['Ciprofloxacin', 'Fluoroquinolone', 'Urinary tract infection, typhoid, gut infections.', 'Nausea, tendon damage, dizziness.', 'Separate from antacids, calcium and iron. Report tendon pain.', 'অ্যান্টাসিড ও ক্যালসিয়াম থেকে আলাদা সময়ে দিন।'],
            ['Levofloxacin', 'Fluoroquinolone', 'Pneumonia, urinary infections, some TB regimens.', 'Nausea, tendon damage, long QT, blood sugar changes.', 'Separate from antacids. Check blood sugar in diabetics.', 'ডায়াবেটিস রোগীর শর্করা দেখুন।'],
            ['Metronidazole', 'Nitroimidazole', 'Amoebiasis, giardiasis, anaerobic and pelvic infections.', 'Metallic taste, nausea, dark urine.', 'No alcohol during and for 48 hours after. Raises warfarin effect.', 'চিকিৎসা চলাকালে ও পরের ৪৮ ঘণ্টা মদ্যপান নিষেধ।'],
            ['Gentamicin', 'Aminoglycoside', 'Serious gram-negative infections, neonatal sepsis with penicillin.', 'Kidney damage, hearing and balance loss.', 'Give exactly on time. Monitor urine output, creatinine and blood levels as ordered.', 'ঠিক সময়ে দিন; প্রস্রাবের পরিমাণ ও ক্রিয়েটিনিন দেখুন।'],
            ['Amikacin', 'Aminoglycoside', 'Resistant gram-negative infections, some TB regimens.', 'Kidney damage, hearing loss.', 'Monitor kidney function and hearing.', 'কিডনি ও শ্রবণশক্তি পর্যবেক্ষণ করুন।'],
            ['Vancomycin', 'Glycopeptide', 'MRSA and serious gram-positive infections.', 'Red man syndrome with fast infusion, kidney damage.', 'Infuse slowly over at least 60 minutes. Check trough levels as ordered.', 'কমপক্ষে ৬০ মিনিট ধরে ধীরে দিন।'],
            ['Co-trimoxazole', 'Sulfonamide combination', 'Urinary tract infection, Pneumocystis prevention in HIV.', 'Rash (rarely severe), low blood counts, high potassium.', 'Encourage fluids. Stop and report any rash or mouth ulcers.', 'বেশি পানি খেতে বলুন; র‍্যাশ হলে জানান।'],
            ['Nitrofurantoin', 'Nitrofuran', 'Uncomplicated lower urinary tract infection.', 'Nausea, brown urine; lung and nerve problems with long use.', 'Give with food. Not for kidney infection or poor kidney function.', 'খাবারের সঙ্গে দিন।'],
        ];

        return array_map(fn ($r) => [
            'title' => $r[0], 'group' => $r[1], 'value' => $r[2], 'detail' => $r[3], 'note' => $r[4], 'detail_bn' => $r[5],
        ], $rows);
    }

    public static function ivCompatibility(): array
    {
        $rows = [
            // [drug, with, status, note, Bangla note]
            ['Ceftriaxone', "Ringer's lactate (Hartmann's)", 'incompatible', 'Calcium in the fluid forms a precipitate with ceftriaxone. Never mix or run together; this is fatal in newborns.', 'ক্যালসিয়ামের সঙ্গে তলানি তৈরি করে; একসঙ্গে কখনো নয়।'],
            ['Ceftriaxone', '0.9% sodium chloride', 'compatible', 'Usual diluent for infusion.', 'সাধারণ দ্রবণ হিসেবে ব্যবহার করা যায়।'],
            ['Ceftriaxone', '5% dextrose', 'compatible', 'May be used for infusion.', 'ইনফিউশনে ব্যবহার করা যায়।'],
            ['Phenytoin', '5% dextrose', 'incompatible', 'Phenytoin crystallises in dextrose. Use 0.9% sodium chloride only.', 'ডেক্সট্রোজে দানা বাঁধে; শুধু নরমাল স্যালাইন।'],
            ['Phenytoin', '0.9% sodium chloride', 'compatible', 'Give within 1 hour of mixing through an in-line filter; flush the line before and after.', 'মেশানোর ১ ঘণ্টার মধ্যে দিন; আগে ও পরে লাইন ফ্লাশ করুন।'],
            ['Diazepam', 'IV fluids (diluted)', 'caution', 'Precipitates when diluted. Usually given undiluted by slow IV injection into a large vein.', 'পাতলা করলে তলানি পড়ে; সাধারণত ধীরে সরাসরি শিরায়।'],
            ['Blood and red cells', '5% dextrose', 'incompatible', 'Dextrose makes red cells clump and break down.', 'লোহিত কণিকা ভেঙে যায়।'],
            ['Blood and red cells', "Ringer's lactate (Hartmann's)", 'incompatible', 'Calcium can start clotting in the giving set.', 'ক্যালসিয়াম জমাট বাঁধাতে পারে।'],
            ['Blood and red cells', '0.9% sodium chloride', 'compatible', 'The only fluid to run with blood in the same line.', 'রক্তের সঙ্গে একমাত্র এই তরল চলবে।'],
            ['Potassium chloride', '0.9% sodium chloride', 'compatible', 'Use premixed bags where possible, mix added potassium well, and always run on a pump. Never as a bolus.', 'পাম্পে দিন; কখনো একবারে পুশ নয়।'],
            ['Sodium bicarbonate', 'Calcium gluconate', 'incompatible', 'Forms insoluble calcium carbonate. Flush the line well between the two.', 'একসঙ্গে দিলে তলানি পড়ে; মাঝে ফ্লাশ করুন।'],
            ['Insulin (soluble)', '0.9% sodium chloride', 'compatible', 'Standard fluid for insulin infusion. Some insulin sticks to the tubing at first; prime the line as per policy.', 'ইনসুলিন ইনফিউশনের মানক তরল।'],
            ['Oxytocin', "0.9% sodium chloride or Ringer's lactate", 'compatible', 'Use a pump or count drops carefully; label the bag clearly.', 'পাম্পে বা ফোঁটা গুনে দিন; ব্যাগে লেবেল দিন।'],
            ['Furosemide', '5% dextrose', 'caution', 'Furosemide is unstable in acidic dextrose solutions. Dilute in 0.9% sodium chloride for infusion.', 'ডেক্সট্রোজে অস্থির; নরমাল স্যালাইনে মেশান।'],
            ['Amiodarone', '0.9% sodium chloride', 'caution', 'The manufacturer advises dilution in 5% dextrose only. Give through a central line where possible.', 'শুধু ৫% ডেক্সট্রোজে মেশান।'],
        ];

        return array_map(fn ($r) => [
            'title' => $r[0], 'value' => $r[1], 'group' => $r[2], 'detail' => $r[3], 'detail_bn' => $r[4],
        ], $rows);
    }
}
