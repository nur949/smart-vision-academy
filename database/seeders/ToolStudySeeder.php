<?php

namespace Database\Seeders;

use App\Models\FlashcardCard;
use App\Models\FlashcardDeck;
use App\Models\Mnemonic;
use App\Models\StudyNote;
use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Starter content for the study tools. Idempotent: run again any time,
 * rows are matched on deck slug + card front, mnemonic, and note kind + title.
 * php artisan db:seed --class=ToolStudySeeder
 */
class ToolStudySeeder extends Seeder
{
    public function run(): void
    {
        $subjects = Subject::pluck('id', 'name');
        $subject = fn (string $name) => $subjects[$name] ?? null;

        DB::transaction(function () use ($subject) {
            foreach ($this->decks() as $d => [$slug, $title, $titleBn, $subjectName, $description, $cards]) {
                $deck = FlashcardDeck::updateOrCreate(['slug' => $slug], [
                    'title' => $title, 'title_bn' => $titleBn, 'subject_id' => $subject($subjectName),
                    'description' => $description, 'is_active' => true, 'sort_order' => $d,
                ]);
                foreach ($cards as $i => [$front, $back]) {
                    FlashcardCard::updateOrCreate(['deck_id' => $deck->id, 'front' => $front], ['back' => $back, 'sort_order' => $i, 'is_active' => true]);
                }
            }

            foreach ($this->mnemonics() as $i => [$mnemonic, $title, $subjectName, $tags, $lines]) {
                Mnemonic::updateOrCreate(['mnemonic' => $mnemonic, 'title' => $title], [
                    'expansion' => implode("\n", $lines), 'subject_id' => $subject($subjectName),
                    'tags' => $tags, 'is_active' => true, 'sort_order' => $i,
                ]);
            }

            foreach (['pharmacology' => $this->pharmacology(), 'microbiology' => $this->microbiology(), 'pathophysiology' => $this->pathophysiology()] as $kind => $notes) {
                foreach ($notes as $i => $note) {
                    StudyNote::updateOrCreate(['kind' => $kind, 'title' => $note['title']], [
                        'title_bn' => $note['title_bn'] ?? null,
                        'category' => $note['category'],
                        'summary' => $note['summary'] ?? null,
                        'body' => collect($note['body'] ?? [])->map(fn ($v, $k) => ['label' => $k, 'value' => $v])->values()->all(),
                        'steps' => $note['steps'] ?? null,
                        'subject_id' => $subject($note['subject']),
                        'is_active' => true,
                        'sort_order' => $i,
                    ]);
                }
            }
        });
    }

    private function decks(): array
    {
        return [
            ['anatomy-terms', 'Anatomy terms', 'অ্যানাটমির পরিভাষা', 'Anatomy and Physiology', 'Directions, planes, body movements and the facts that come up in every admission test.', [
                ['Anterior (ventral)', 'Towards the front of the body.'],
                ['Posterior (dorsal)', 'Towards the back of the body.'],
                ['Superior (cranial)', 'Towards the head or the upper part of a structure.'],
                ['Inferior (caudal)', 'Away from the head, towards the lower part of a structure.'],
                ['Medial', 'Towards the midline of the body.'],
                ['Lateral', 'Away from the midline of the body.'],
                ['Proximal', 'Closer to where a limb joins the trunk. The elbow is proximal to the wrist.'],
                ['Distal', 'Farther from where a limb joins the trunk. The fingers are distal to the wrist.'],
                ['Superficial', 'Towards the body surface.'],
                ['Deep', 'Away from the body surface.'],
                ['Ipsilateral', 'On the same side of the body.'],
                ['Contralateral', 'On the opposite side of the body. A stroke in the left brain weakens the right side.'],
                ['Sagittal plane', 'A vertical plane that divides the body into right and left parts. The midsagittal plane makes equal halves.'],
                ['Coronal (frontal) plane', 'A vertical plane that divides the body into front and back parts.'],
                ['Transverse (horizontal) plane', 'Divides the body into upper and lower parts. CT scans show this view.'],
                ['Anatomical position', 'Standing upright, facing forward, arms at the sides with palms facing forward, feet together.'],
                ['Supine', 'Lying on the back, face up.'],
                ['Prone', 'Lying on the front, face down.'],
                ['Flexion', 'Bending a joint so the angle between the bones gets smaller.'],
                ['Extension', 'Straightening a joint so the angle between the bones gets larger.'],
                ['Abduction', 'Moving a limb away from the midline.'],
                ['Adduction', 'Moving a limb towards the midline.'],
                ['Pronation', 'Turning the forearm so the palm faces down or backwards.'],
                ['Supination', 'Turning the forearm so the palm faces up or forwards.'],
                ['Dorsiflexion', 'Bending the foot up towards the shin.'],
                ['Plantar flexion', 'Pointing the foot down, as when standing on tiptoe.'],
                ['Inversion', 'Turning the sole of the foot inwards.'],
                ['Eversion', 'Turning the sole of the foot outwards.'],
                ['Rotation', 'Turning a bone around its own long axis, as when shaking the head.'],
                ['Circumduction', 'A circular movement that combines flexion, extension, abduction and adduction, as at the shoulder.'],
                ['Largest bone in the body', 'Femur (thigh bone).'],
                ['Smallest bone in the body', 'Stapes, in the middle ear.'],
                ['Number of bones in the adult skeleton', '206.'],
                ['Number of vertebrae', '33: 7 cervical, 12 thoracic, 5 lumbar, 5 fused sacral and 4 fused coccygeal.'],
                ['Largest organ of the body', 'Skin.'],
                ['Largest gland of the body', 'Liver.'],
                ['Natural pacemaker of the heart', 'Sinoatrial (SA) node, in the wall of the right atrium.'],
                ['Functional unit of the kidney', 'Nephron. Each kidney has about one million.'],
                ['Site of gas exchange in the lung', 'Alveoli.'],
                ['Longest cranial nerve', 'Vagus nerve (cranial nerve X).'],
            ]],
            ['drug-names-and-classes', 'Common drug names and classes', 'ওষুধের নাম ও শ্রেণি', 'Pharmacology', 'Forty drugs you will give on the ward, with the class and the one point to remember.', [
                ['Paracetamol', 'Analgesic and antipyretic. Usual adult maximum is 4 g in 24 hours; overdose damages the liver.'],
                ['Ibuprofen', 'NSAID for pain, fever and inflammation. Give with food.'],
                ['Diclofenac', 'NSAID. Watch for gastric pain and black stool.'],
                ['Aspirin', 'Antiplatelet in low dose (75 to 150 mg) and NSAID in higher dose. Avoid in children under 16.'],
                ['Morphine', 'Opioid analgesic. Check respiratory rate before giving; antidote is naloxone.'],
                ['Tramadol', 'Weak opioid analgesic. Can cause nausea and dizziness.'],
                ['Amoxicillin', 'Penicillin antibiotic. Ask about penicillin allergy first.'],
                ['Ceftriaxone', 'Third-generation cephalosporin antibiotic, given IV or IM.'],
                ['Azithromycin', 'Macrolide antibiotic. Usually once daily.'],
                ['Ciprofloxacin', 'Fluoroquinolone antibiotic. Do not give with antacids or milk at the same time.'],
                ['Metronidazole', 'Nitroimidazole for anaerobic bacteria and protozoa. No alcohol during the course.'],
                ['Gentamicin', 'Aminoglycoside antibiotic. Toxic to kidneys and ears; monitor levels and urine output.'],
                ['Doxycycline', 'Tetracycline antibiotic. Avoid in pregnancy and children under 8; take upright with water.'],
                ['Furosemide', 'Loop diuretic. Watch potassium, weight and urine output.'],
                ['Hydrochlorothiazide', 'Thiazide diuretic for hypertension. Can lower potassium.'],
                ['Spironolactone', 'Potassium-sparing diuretic (aldosterone antagonist). Can raise potassium.'],
                ['Amlodipine', 'Calcium channel blocker for hypertension and angina. Can cause ankle swelling.'],
                ['Atenolol', 'Cardioselective beta blocker. Hold if pulse below 60 and inform.'],
                ['Propranolol', 'Non-selective beta blocker. Avoid in asthma.'],
                ['Enalapril', 'ACE inhibitor. Common side effect is a dry cough.'],
                ['Losartan', 'Angiotensin II receptor blocker (ARB). Used when ACE inhibitor cough is a problem.'],
                ['Atorvastatin', 'Statin (HMG-CoA reductase inhibitor) to lower cholesterol. Report muscle pain.'],
                ['Digoxin', 'Cardiac glycoside. Count the apical pulse for a full minute; hold if below 60.'],
                ['Heparin', 'Injectable anticoagulant. Monitor aPTT; antidote is protamine sulfate.'],
                ['Warfarin', 'Oral anticoagulant (vitamin K antagonist). Monitor INR; antidote is vitamin K.'],
                ['Clopidogrel', 'Antiplatelet (P2Y12 inhibitor). Increases bleeding risk.'],
                ['Glyceryl trinitrate (GTN)', 'Nitrate vasodilator for angina, given under the tongue. Can cause headache and low BP.'],
                ['Metformin', 'Biguanide oral antidiabetic. Give with meals; rarely causes lactic acidosis.'],
                ['Gliclazide', 'Sulfonylurea oral antidiabetic. Risk of hypoglycaemia.'],
                ['Regular (soluble) insulin', 'Short-acting insulin. The only insulin that can be given IV.'],
                ['Omeprazole', 'Proton pump inhibitor. Give 30 to 60 minutes before breakfast.'],
                ['Famotidine', 'H2 receptor antagonist that reduces stomach acid.'],
                ['Ondansetron', '5-HT3 antagonist antiemetic.'],
                ['Metoclopramide', 'Dopamine antagonist antiemetic and prokinetic. Can cause dystonic reactions in young people.'],
                ['Salbutamol', 'Short-acting beta-2 agonist bronchodilator. Can cause tremor and tachycardia.'],
                ['Hydrocortisone', 'Corticosteroid. Used IV in anaphylaxis, acute asthma and adrenal crisis.'],
                ['Diazepam', 'Benzodiazepine for anxiety and seizures. Antidote is flumazenil.'],
                ['Phenytoin', 'Anticonvulsant. Causes gum overgrowth; narrow therapeutic range.'],
                ['Oxytocin', 'Uterotonic hormone for induction and augmentation of labour and to prevent and treat PPH.'],
                ['Magnesium sulfate', 'Drug of choice to prevent and treat eclamptic fits. Antidote is calcium gluconate.'],
            ]],
            ['medical-abbreviations', 'Medical abbreviations', 'মেডিকেল সংক্ষেপ', 'Fundamentals of Nursing', 'Abbreviations you will read in prescriptions, charts and handovers.', [
                ['NPO', 'Nil per os: nothing by mouth.'],
                ['PRN', 'Pro re nata: when needed.'],
                ['STAT', 'Immediately.'],
                ['BD (BID)', 'Twice a day.'],
                ['TDS (TID)', 'Three times a day.'],
                ['QID', 'Four times a day.'],
                ['OD', 'Once a day.'],
                ['HS', 'Hora somni: at bedtime.'],
                ['AC', 'Ante cibum: before meals.'],
                ['PC', 'Post cibum: after meals.'],
                ['IM', 'Intramuscular.'],
                ['IV', 'Intravenous.'],
                ['SC', 'Subcutaneous.'],
                ['SL', 'Sublingual: under the tongue.'],
                ['PO', 'Per os: by mouth.'],
                ['I/O', 'Intake and output.'],
                ['CBC', 'Complete blood count.'],
                ['ECG', 'Electrocardiogram.'],
                ['ABG', 'Arterial blood gas.'],
                ['RBS', 'Random blood sugar.'],
                ['FBS', 'Fasting blood sugar.'],
                ['LMP', 'Last menstrual period.'],
                ['EDD', 'Expected date of delivery.'],
                ['FHR', 'Fetal heart rate. Normal is 110 to 160 beats per minute.'],
                ['PPH', 'Postpartum haemorrhage.'],
                ['CPR', 'Cardiopulmonary resuscitation.'],
                ['COPD', 'Chronic obstructive pulmonary disease.'],
                ['MI', 'Myocardial infarction.'],
                ['CVA', 'Cerebrovascular accident (stroke).'],
                ['GCS', 'Glasgow Coma Scale. Scores range from 3 to 15.'],
            ]],
            ['microbiology-basics', 'Microbiology basics', 'মাইক্রোবায়োলজির মূল বিষয়', 'Microbiology', 'Stains, shapes, sterilisation and the organisms behind common diseases.', [
                ['Colour of Gram-positive bacteria', 'Purple. The thick peptidoglycan wall keeps the crystal violet stain.'],
                ['Colour of Gram-negative bacteria', 'Pink or red. The thin wall loses crystal violet and takes up safranin.'],
                ['Cocci in clusters', 'Staphylococcus.'],
                ['Cocci in chains', 'Streptococcus.'],
                ['Acid-fast bacillus', 'Mycobacterium tuberculosis, seen with the Ziehl-Neelsen stain.'],
                ['Organism that causes typhoid fever', 'Salmonella Typhi.'],
                ['Organism that causes cholera', 'Vibrio cholerae.'],
                ['Organism that causes tetanus', 'Clostridium tetani.'],
                ['Organism and vector of malaria', 'Plasmodium, spread by the female Anopheles mosquito.'],
                ['Vector of dengue', 'Aedes aegypti mosquito, which bites in the daytime.'],
                ['Sterilisation', 'Killing all microorganisms, including spores.'],
                ['Disinfection', 'Destroying most disease-causing organisms on objects, but not all spores.'],
                ['Antisepsis', 'Reducing microorganisms on living tissue such as skin.'],
                ['Standard autoclave cycle', '121 degrees C at 15 psi for 15 minutes.'],
                ['Hot air oven', '160 degrees C for 2 hours. Used for glassware and powders.'],
                ['Exotoxin and endotoxin', 'Exotoxin: protein secreted by the bacterium. Endotoxin: lipopolysaccharide in the Gram-negative outer wall.'],
                ['Pathogen', 'A microorganism that can cause disease.'],
                ['Hospital-acquired (nosocomial) infection', 'An infection that appears 48 hours or more after admission and was not incubating on arrival.'],
                ['Incubation period', 'Time from entry of the organism to the first symptom.'],
                ['Commonest cause of urinary tract infection', 'Escherichia coli.'],
                ['Organism that causes syphilis', 'Treponema pallidum.'],
                ['HIV', 'Human immunodeficiency virus, a retrovirus that destroys CD4 T cells.'],
                ['Hepatitis viruses spread by blood and body fluids', 'Hepatitis B, C and D. Hepatitis A and E spread by the faecal-oral route.'],
                ['Fungus that causes oral thrush', 'Candida albicans.'],
                ['Single most effective way to prevent cross-infection', 'Hand hygiene.'],
            ]],
        ];
    }

    private function mnemonics(): array
    {
        $fon = 'Fundamentals of Nursing';
        $msn = 'Medical-Surgical Nursing';

        return [
            ['ABCDE', 'Primary assessment of an ill patient', $msn, 'emergency, assessment', ['A - Airway', 'B - Breathing', 'C - Circulation', 'D - Disability (consciousness, pupils, glucose)', 'E - Exposure (full look at the body, temperature)']],
            ['AVPU', 'Quick level of consciousness', $msn, 'consciousness, neuro', ['A - Alert', 'V - Responds to Voice', 'P - Responds to Pain', 'U - Unresponsive']],
            ['4-5-6', 'Glasgow Coma Scale maximum scores', $msn, 'GCS, neuro, head injury', ['4 - Eye opening', '5 - Verbal response', '6 - Motor response', 'Total 3 to 15; 8 or less means protect the airway']],
            ['FAST', 'Recognising a stroke', $msn, 'stroke, neuro, emergency', ['F - Face drooping', 'A - Arm weakness', 'S - Speech difficulty', 'T - Time to get help and note the time of onset']],
            ['TIRED', 'Signs of hypoglycaemia', $msn, 'diabetes, hypoglycaemia, insulin', ['T - Tachycardia', 'I - Irritability', 'R - Restlessness', 'E - Excessive hunger', 'D - Diaphoresis (sweating)']],
            ['3 P', 'Classic signs of diabetes mellitus', $msn, 'diabetes, hyperglycaemia', ['P - Polyuria (passing a lot of urine)', 'P - Polydipsia (excessive thirst)', 'P - Polyphagia (excessive hunger)']],
            ['5 R', 'Rights of medication administration', $fon, 'medication, drug safety', ['R - Right patient', 'R - Right drug', 'R - Right dose', 'R - Right route', 'R - Right time']],
            ['OPQRST', 'Pain assessment', $fon, 'pain, assessment', ['O - Onset', 'P - Provoking and relieving factors', 'Q - Quality (sharp, dull, burning)', 'R - Region and radiation', 'S - Severity (0 to 10)', 'T - Time and duration']],
            ['RACE', 'What to do in a fire', $fon, 'fire, safety', ['R - Rescue anyone in danger', 'A - Alarm: raise it', 'C - Contain: close doors and windows', 'E - Extinguish or evacuate']],
            ['PASS', 'Using a fire extinguisher', $fon, 'fire, safety', ['P - Pull the pin', 'A - Aim at the base of the fire', 'S - Squeeze the handle', 'S - Sweep from side to side']],
            ['MONA', 'Early treatment of myocardial infarction', $msn, 'MI, cardiac, chest pain', ['M - Morphine for pain', 'O - Oxygen only if SpO2 is below 90%', 'N - Nitrates (GTN)', 'A - Aspirin']],
            ['UNLOAD FAST', 'Acute heart failure and pulmonary oedema', $msn, 'heart failure, cardiac', ['U - Upright position', 'N - Nitrates', 'L - Lasix (furosemide)', 'O - Oxygen', 'A - ACE inhibitor', 'D - Digoxin', 'F - Fluid restriction', 'A - Afterload reduction', 'S - Sodium restriction', 'T - Test: daily weight, electrolytes']],
            ['APE To Man', 'Heart sound listening points', 'Anatomy and Physiology', 'cardiac, auscultation', ['A - Aortic: 2nd intercostal space, right sternal border', 'P - Pulmonic: 2nd intercostal space, left sternal border', 'E - Erb\'s point: 3rd intercostal space, left sternal border', 'T - Tricuspid: 4th intercostal space, left lower sternal border', 'M - Mitral: 5th intercostal space, midclavicular line']],
            ['Try Pulling My Aorta', 'Order of the heart valves along blood flow', 'Anatomy and Physiology', 'cardiac, valves', ['T - Tricuspid', 'P - Pulmonary', 'M - Mitral', 'A - Aortic']],
            ['OOOTTAFVGVAH', 'Names of the 12 cranial nerves (Oh Oh Oh To Touch And Feel Very Good Velvet, Ah Heaven)', 'Anatomy and Physiology', 'cranial nerves, neuro', ['O - I Olfactory', 'O - II Optic', 'O - III Oculomotor', 'T - IV Trochlear', 'T - V Trigeminal', 'A - VI Abducens', 'F - VII Facial', 'V - VIII Vestibulocochlear', 'G - IX Glossopharyngeal', 'V - X Vagus', 'A - XI Accessory', 'H - XII Hypoglossal']],
            ['SSMMBMBSBBMM', 'Cranial nerves: sensory, motor or both (Some Say Marry Money But My Brother Says Big Brains Matter More)', 'Anatomy and Physiology', 'cranial nerves, neuro', ['S - I Sensory', 'S - II Sensory', 'M - III Motor', 'M - IV Motor', 'B - V Both', 'M - VI Motor', 'B - VII Both', 'S - VIII Sensory', 'B - IX Both', 'B - X Both', 'M - XI Motor', 'M - XII Motor']],
            ['APGAR', 'Newborn assessment at 1 and 5 minutes', 'Midwifery', 'newborn, neonatal, assessment', ['A - Appearance (colour)', 'P - Pulse (heart rate)', 'G - Grimace (reflex irritability)', 'A - Activity (muscle tone)', 'R - Respiration', 'Each scored 0 to 2; 7 to 10 is normal']],
            ['BUBBLE-HE', 'Postnatal assessment of the mother', 'Midwifery', 'postnatal, postpartum, assessment', ['B - Breasts', 'U - Uterus (fundal height and tone)', 'B - Bladder', 'B - Bowel', 'L - Lochia', 'E - Episiotomy and perineum', 'H - Homan\'s sign (calf pain, DVT)', 'E - Emotional state']],
            ['RSA', 'Order of lochia after birth', 'Midwifery', 'postnatal, lochia', ['R - Rubra: red, days 1 to 3', 'S - Serosa: pinkish brown, days 4 to 10', 'A - Alba: yellowish white, day 10 to about 6 weeks']],
            ['HELLP', 'Severe form of pre-eclampsia', 'Midwifery', 'pre-eclampsia, pregnancy, obstetric', ['H - Haemolysis', 'EL - Elevated Liver enzymes', 'LP - Low Platelets']],
            ['VEAL CHOP', 'Fetal heart rate patterns and their causes', 'Midwifery', 'CTG, fetal monitoring, labour', ['V - Variable deceleration : C - Cord compression', 'E - Early deceleration : H - Head compression', 'A - Acceleration : O - OK, well oxygenated', 'L - Late deceleration : P - Placental insufficiency']],
            ['PROVe', 'Defects in tetralogy of Fallot', 'Paediatric Nursing', 'congenital heart disease, paediatric', ['P - Pulmonary stenosis', 'R - Right ventricular hypertrophy', 'O - Overriding aorta', 'V - Ventricular septal defect']],
            ['MURDER', 'Signs of hyperkalaemia', $msn, 'potassium, electrolytes', ['M - Muscle weakness', 'U - Urine: oliguria or anuria', 'R - Respiratory distress', 'D - Decreased cardiac contractility', 'E - ECG changes: tall peaked T waves', 'R - Reflexes: hyperreflexia, later absent']],
            ['CATS', 'Signs of hypocalcaemia', $msn, 'calcium, electrolytes', ['C - Convulsions', 'A - Arrhythmias', 'T - Tetany (Trousseau and Chvostek signs)', 'S - Spasms and stridor']],
            ['ROME', 'Reading an arterial blood gas', $msn, 'ABG, acid-base', ['R - Respiratory', 'O - Opposite: pH and PaCO2 move in opposite directions', 'M - Metabolic', 'E - Equal: pH and bicarbonate move in the same direction']],
            ['SLUDGE', 'Cholinergic (organophosphate) poisoning', $msn, 'poisoning, organophosphate, toxicology', ['S - Salivation', 'L - Lacrimation', 'U - Urination', 'D - Defecation', 'G - GI cramps', 'E - Emesis', 'Antidote: atropine']],
            ['Hot, Blind, Dry, Red, Mad', 'Anticholinergic (atropine) toxicity', 'Pharmacology', 'poisoning, atropine, toxicology', ['Hot - Fever', 'Blind - Dilated pupils, blurred vision', 'Dry - Dry mouth and skin, urinary retention', 'Red - Flushed skin', 'Mad - Confusion, agitation']],
            ['CUSHINGOID', 'Side effects of long-term steroids', 'Pharmacology', 'steroids, corticosteroids', ['C - Cataracts', 'U - Ulcers (peptic)', 'S - Striae and thin skin', 'H - Hypertension and hirsutism', 'I - Infections', 'N - Necrosis of the femoral head', 'G - Glucose high', 'O - Osteoporosis and obesity', 'I - Immunosuppression', 'D - Delayed wound healing']],
            ['I GET SMASHED', 'Causes of acute pancreatitis', $msn, 'pancreatitis, abdomen', ['I - Idiopathic', 'G - Gallstones', 'E - Ethanol (alcohol)', 'T - Trauma', 'S - Steroids', 'M - Mumps', 'A - Autoimmune', 'S - Scorpion sting', 'H - Hypercalcaemia and hypertriglyceridaemia', 'E - ERCP', 'D - Drugs']],
            ['MTV', 'Diseases needing airborne precautions', 'Microbiology', 'infection control, isolation', ['M - Measles', 'T - Tuberculosis', 'V - Varicella (chickenpox) and disseminated herpes zoster']],
        ];
    }

    private function pharmacology(): array
    {
        $s = 'Pharmacology';

        return [
            ['title' => 'Beta blockers', 'category' => 'Cardiovascular', 'subject' => $s, 'summary' => 'Slow the heart and lower blood pressure.', 'body' => [
                'Mechanism' => 'Block beta-adrenergic receptors, reducing heart rate, contractility and renin release.',
                'Examples' => 'Atenolol, metoprolol, bisoprolol (cardioselective); propranolol (non-selective).',
                'Side effects' => 'Bradycardia, hypotension, fatigue, cold hands, bronchospasm with non-selective drugs, masked signs of hypoglycaemia.',
                'Nursing points' => 'Check apical pulse and BP first; hold and inform if pulse is below 60 or systolic BP below 90. Do not stop suddenly. Use with care in asthma and diabetes.',
            ]],
            ['title' => 'ACE inhibitors', 'category' => 'Cardiovascular', 'subject' => $s, 'summary' => 'First-line for hypertension, heart failure and diabetic kidney disease.', 'body' => [
                'Mechanism' => 'Block angiotensin-converting enzyme, so less angiotensin II: vessels relax and aldosterone falls.',
                'Examples' => 'Enalapril, captopril, lisinopril, ramipril.',
                'Side effects' => 'Dry cough, high potassium, low BP after the first dose, angioedema, rise in creatinine.',
                'Nursing points' => 'Give the first dose at bedtime. Monitor BP, potassium and creatinine. Report swelling of lips or face at once. Not for use in pregnancy.',
            ]],
            ['title' => 'Calcium channel blockers', 'category' => 'Cardiovascular', 'subject' => $s, 'summary' => 'Relax arteries; some also slow the heart.', 'body' => [
                'Mechanism' => 'Block calcium entry into vascular smooth muscle and heart cells.',
                'Examples' => 'Amlodipine, nifedipine (mainly vessels); verapamil, diltiazem (also slow the heart).',
                'Side effects' => 'Headache, flushing, ankle oedema, dizziness; constipation and bradycardia with verapamil.',
                'Nursing points' => 'Monitor BP and pulse. Ask the patient to get up slowly. Avoid grapefruit juice.',
            ]],
            ['title' => 'Loop diuretics', 'category' => 'Renal', 'subject' => $s, 'summary' => 'Strong, fast diuresis for fluid overload.', 'body' => [
                'Mechanism' => 'Block the Na-K-2Cl transporter in the thick ascending loop of Henle.',
                'Examples' => 'Furosemide, bumetanide, torsemide.',
                'Side effects' => 'Low potassium, sodium and magnesium, dehydration, low BP, hearing damage with fast IV doses.',
                'Nursing points' => 'Give in the morning. Daily weight and intake-output chart. Check potassium. Give IV furosemide slowly.',
            ]],
            ['title' => 'Anticoagulants', 'category' => 'Blood', 'subject' => $s, 'summary' => 'Prevent new clots and stop existing clots from growing.', 'body' => [
                'Mechanism' => 'Heparin boosts antithrombin. Warfarin blocks vitamin K dependent factors II, VII, IX and X. DOACs block factor Xa or thrombin directly.',
                'Examples' => 'Heparin, enoxaparin, warfarin, rivaroxaban, apixaban.',
                'Side effects' => 'Bleeding, bruising, low platelets with heparin (HIT).',
                'Nursing points' => 'Monitor aPTT for heparin and INR for warfarin (usual target 2 to 3). Antidotes: protamine for heparin, vitamin K for warfarin. Soft toothbrush, look for blood in urine or stool. Do not rub the injection site.',
            ]],
            ['title' => 'Penicillins', 'category' => 'Anti-infective', 'subject' => $s, 'summary' => 'Beta-lactam antibiotics; allergy is the main danger.', 'body' => [
                'Mechanism' => 'Block bacterial cell wall synthesis, so the bacterium bursts.',
                'Examples' => 'Amoxicillin, ampicillin, flucloxacillin, benzylpenicillin, benzathine penicillin.',
                'Side effects' => 'Allergic rash, anaphylaxis, diarrhoea.',
                'Nursing points' => 'Ask about allergy before the first dose. Keep adrenaline ready and observe for 30 minutes after an injection. Complete the full course.',
            ]],
            ['title' => 'Aminoglycosides', 'category' => 'Anti-infective', 'subject' => $s, 'summary' => 'Powerful against Gram-negative bacteria, with narrow safety margins.', 'body' => [
                'Mechanism' => 'Bind the 30S ribosomal subunit and stop bacterial protein synthesis.',
                'Examples' => 'Gentamicin, amikacin, streptomycin.',
                'Side effects' => 'Kidney damage, hearing loss and balance problems, neuromuscular blockade.',
                'Nursing points' => 'Monitor creatinine, urine output and hearing. Take blood levels when ordered. Keep the patient well hydrated.',
            ]],
            ['title' => 'NSAIDs', 'category' => 'Pain and inflammation', 'subject' => $s, 'summary' => 'Relieve pain, fever and inflammation.', 'body' => [
                'Mechanism' => 'Inhibit cyclo-oxygenase (COX) enzymes, so fewer prostaglandins are made.',
                'Examples' => 'Ibuprofen, diclofenac, naproxen, aspirin, ketorolac.',
                'Side effects' => 'Gastric ulcer and bleeding, kidney injury, fluid retention, worsening of asthma.',
                'Nursing points' => 'Give with food. Avoid in peptic ulcer, kidney disease and the third trimester. Ask the patient to report black stool.',
            ]],
            ['title' => 'Opioid analgesics', 'category' => 'Pain and inflammation', 'subject' => $s, 'summary' => 'For moderate to severe pain.', 'body' => [
                'Mechanism' => 'Stimulate mu opioid receptors in the brain and spinal cord.',
                'Examples' => 'Morphine, pethidine, fentanyl, tramadol.',
                'Side effects' => 'Respiratory depression, drowsiness, constipation, nausea, urinary retention, pinpoint pupils.',
                'Nursing points' => 'Check respiratory rate and sedation first; hold and report if the rate is below 12. Naloxone is the antidote. Prevent constipation. Record in the controlled drug register.',
            ]],
            ['title' => 'Insulins', 'category' => 'Endocrine', 'subject' => $s, 'summary' => 'Lower blood glucose in type 1 and many type 2 patients.', 'body' => [
                'Mechanism' => 'Replace the body\'s insulin and move glucose into cells.',
                'Examples' => 'Rapid: aspart, lispro. Short: regular (soluble). Intermediate: NPH. Long: glargine, detemir.',
                'Side effects' => 'Hypoglycaemia, fat lumps at injection sites, weight gain, low potassium with IV insulin.',
                'Nursing points' => 'Check blood glucose before each dose. Rotate sites. Only regular insulin goes IV. Make sure the meal arrives on time. Store unopened vials in the fridge; an opened vial lasts about 28 days at room temperature.',
            ]],
            ['title' => 'Proton pump inhibitors', 'category' => 'Gastrointestinal', 'subject' => $s, 'summary' => 'The strongest acid reducers.', 'body' => [
                'Mechanism' => 'Block the H+/K+ ATPase pump in the stomach\'s parietal cells.',
                'Examples' => 'Omeprazole, esomeprazole, pantoprazole, rabeprazole.',
                'Side effects' => 'Headache, diarrhoea; with long use low magnesium and B12, fractures, C. difficile infection.',
                'Nursing points' => 'Give 30 to 60 minutes before breakfast. Capsules are swallowed whole.',
            ]],
            ['title' => 'Corticosteroids', 'category' => 'Endocrine', 'subject' => $s, 'summary' => 'Calm inflammation and the immune system.', 'body' => [
                'Mechanism' => 'Act on glucocorticoid receptors to switch off inflammatory genes.',
                'Examples' => 'Hydrocortisone, prednisolone, dexamethasone, methylprednisolone.',
                'Side effects' => 'High blood glucose, infections, peptic ulcer, osteoporosis, moon face, mood change, adrenal suppression.',
                'Nursing points' => 'Give in the morning with food. Never stop suddenly after long use; taper as ordered. Monitor glucose and BP. Watch for signs of infection.',
            ]],
        ];
    }

    private function microbiology(): array
    {
        $s = 'Microbiology';
        $gp = 'Gram-positive';
        $gn = 'Gram-negative';

        return [
            ['title' => 'Staphylococcus aureus', 'category' => $gp, 'subject' => $s, 'summary' => 'The usual cause of boils and wound infection.', 'body' => [
                'Gram stain and shape' => 'Gram-positive cocci in clusters; coagulase positive.',
                'Diseases' => 'Boils, abscesses, wound and surgical site infection, osteomyelitis, food poisoning, toxic shock syndrome.',
                'Drug of choice' => 'Flucloxacillin or cloxacillin. MRSA: vancomycin.',
                'Spread and notes' => 'Carried in the nose and on skin; spread by hands. Hand hygiene prevents most cross-infection.',
            ]],
            ['title' => 'Streptococcus pyogenes (Group A)', 'category' => $gp, 'subject' => $s, 'summary' => 'Sore throat and skin infection with serious after-effects.', 'body' => [
                'Gram stain and shape' => 'Gram-positive cocci in chains; beta-haemolytic.',
                'Diseases' => 'Pharyngitis, cellulitis, impetigo, scarlet fever; later rheumatic fever and post-streptococcal glomerulonephritis.',
                'Drug of choice' => 'Penicillin (phenoxymethylpenicillin or benzathine penicillin). Erythromycin if allergic.',
                'Spread and notes' => 'Droplets and direct contact.',
            ]],
            ['title' => 'Streptococcus pneumoniae', 'category' => $gp, 'subject' => $s, 'summary' => 'Commonest cause of community-acquired pneumonia.', 'body' => [
                'Gram stain and shape' => 'Gram-positive lancet-shaped diplococci.',
                'Diseases' => 'Pneumonia, otitis media, sinusitis, meningitis.',
                'Drug of choice' => 'Amoxicillin or penicillin; ceftriaxone for meningitis.',
                'Spread and notes' => 'Droplets. Pneumococcal vaccine (PCV) is in the national schedule.',
            ]],
            ['title' => 'Clostridium tetani', 'category' => $gp, 'subject' => $s, 'summary' => 'Spores in soil enter through wounds and the umbilical stump.', 'body' => [
                'Gram stain and shape' => 'Gram-positive rod with a terminal spore (drumstick shape); anaerobic.',
                'Diseases' => 'Tetanus, including neonatal tetanus: lockjaw, muscle spasm, opisthotonus.',
                'Drug of choice' => 'Metronidazole plus human tetanus immunoglobulin; wound cleaning.',
                'Spread and notes' => 'Not spread person to person. Prevented by TT/Td vaccine and clean cord care.',
            ]],
            ['title' => 'Corynebacterium diphtheriae', 'category' => $gp, 'subject' => $s, 'summary' => 'Toxin forms a grey membrane in the throat.', 'body' => [
                'Gram stain and shape' => 'Gram-positive club-shaped rods in "Chinese letter" groups.',
                'Diseases' => 'Diphtheria: pseudomembrane, bull neck, myocarditis.',
                'Drug of choice' => 'Diphtheria antitoxin plus penicillin or erythromycin.',
                'Spread and notes' => 'Droplets. Prevented by DPT/pentavalent vaccine.',
            ]],
            ['title' => 'Escherichia coli', 'category' => $gn, 'subject' => $s, 'summary' => 'Normal gut organism and the top cause of UTI.', 'body' => [
                'Gram stain and shape' => 'Gram-negative rod; lactose fermenter.',
                'Diseases' => 'Urinary tract infection, traveller\'s diarrhoea, neonatal meningitis, sepsis.',
                'Drug of choice' => 'Follow culture. Simple cystitis: nitrofurantoin. Severe infection: ceftriaxone; carbapenem for ESBL strains.',
                'Spread and notes' => 'Faecal-oral and from the patient\'s own gut flora; catheter care matters.',
            ]],
            ['title' => 'Salmonella Typhi', 'category' => $gn, 'subject' => $s, 'summary' => 'Causes typhoid (enteric) fever.', 'body' => [
                'Gram stain and shape' => 'Gram-negative motile rod.',
                'Diseases' => 'Typhoid fever: step-ladder fever, relative bradycardia, rose spots, intestinal perforation.',
                'Drug of choice' => 'Azithromycin or ceftriaxone; resistance to older drugs is common in Bangladesh.',
                'Spread and notes' => 'Faecal-oral through food and water. Blood culture in week 1, Widal test is unreliable.',
            ]],
            ['title' => 'Vibrio cholerae', 'category' => $gn, 'subject' => $s, 'summary' => 'Profuse rice-water diarrhoea and fast dehydration.', 'body' => [
                'Gram stain and shape' => 'Gram-negative comma-shaped rod, darting motility.',
                'Diseases' => 'Cholera.',
                'Drug of choice' => 'Rehydration first (ORS, IV Ringer\'s lactate). Single-dose doxycycline or azithromycin shortens illness.',
                'Spread and notes' => 'Contaminated water. Oral cholera vaccine available.',
            ]],
            ['title' => 'Shigella', 'category' => $gn, 'subject' => $s, 'summary' => 'Bloody dysentery from a very small dose.', 'body' => [
                'Gram stain and shape' => 'Gram-negative non-motile rod.',
                'Diseases' => 'Bacillary dysentery: blood and mucus in stool, tenesmus, fever.',
                'Drug of choice' => 'Azithromycin or ciprofloxacin according to local sensitivity.',
                'Spread and notes' => 'Faecal-oral; spreads easily in families and hostels.',
            ]],
            ['title' => 'Pseudomonas aeruginosa', 'category' => $gn, 'subject' => $s, 'summary' => 'Hospital organism that loves moist places.', 'body' => [
                'Gram stain and shape' => 'Gram-negative rod; blue-green pigment, grape-like smell.',
                'Diseases' => 'Burn and wound infection, ventilator-associated pneumonia, catheter UTI, otitis externa.',
                'Drug of choice' => 'Piperacillin-tazobactam, ceftazidime or meropenem according to culture.',
                'Spread and notes' => 'Sinks, humidifiers, equipment, hands.',
            ]],
            ['title' => 'Klebsiella pneumoniae', 'category' => $gn, 'subject' => $s, 'summary' => 'Encapsulated; often multi-drug resistant in hospitals.', 'body' => [
                'Gram stain and shape' => 'Gram-negative encapsulated rod, mucoid colonies.',
                'Diseases' => 'Pneumonia with currant-jelly sputum, UTI, neonatal sepsis, hospital infection.',
                'Drug of choice' => 'Follow culture; carbapenem for ESBL strains.',
                'Spread and notes' => 'Hands of staff and equipment in ICUs and nurseries.',
            ]],
            ['title' => 'Neisseria meningitidis', 'category' => $gn, 'subject' => $s, 'summary' => 'Meningitis with a rash that does not fade.', 'body' => [
                'Gram stain and shape' => 'Gram-negative kidney-shaped diplococci.',
                'Diseases' => 'Meningococcal meningitis and septicaemia with purpuric rash.',
                'Drug of choice' => 'Ceftriaxone or benzylpenicillin, given immediately.',
                'Spread and notes' => 'Droplets. Close contacts need prophylaxis.',
            ]],
            ['title' => 'Neisseria gonorrhoeae', 'category' => $gn, 'subject' => $s, 'summary' => 'Sexually transmitted; can blind newborns.', 'body' => [
                'Gram stain and shape' => 'Gram-negative diplococci inside pus cells.',
                'Diseases' => 'Gonorrhoea, pelvic inflammatory disease, ophthalmia neonatorum.',
                'Drug of choice' => 'Ceftriaxone.',
                'Spread and notes' => 'Sexual contact; mother to baby during birth.',
            ]],
            ['title' => 'Helicobacter pylori', 'category' => $gn, 'subject' => $s, 'summary' => 'Lives in the stomach lining and causes ulcers.', 'body' => [
                'Gram stain and shape' => 'Gram-negative curved or spiral rod; urease positive.',
                'Diseases' => 'Gastritis, peptic ulcer, raised risk of gastric cancer and MALT lymphoma.',
                'Drug of choice' => 'Triple therapy for 14 days: PPI plus clarithromycin plus amoxicillin or metronidazole.',
                'Spread and notes' => 'Faecal-oral and oral-oral; urea breath test or stool antigen to diagnose.',
            ]],
            ['title' => 'Mycobacterium tuberculosis', 'category' => 'Acid-fast', 'subject' => $s, 'summary' => 'Slow-growing; treatment lasts at least six months.', 'body' => [
                'Gram stain and shape' => 'Acid-fast rod (Ziehl-Neelsen stain).',
                'Diseases' => 'Pulmonary TB, TB lymphadenitis, spinal TB (Pott\'s disease), TB meningitis.',
                'Drug of choice' => 'HRZE (isoniazid, rifampicin, pyrazinamide, ethambutol) for 2 months, then HR for 4 months, under DOTS.',
                'Spread and notes' => 'Airborne. Cough etiquette, ventilation and N95 masks for staff. Rifampicin turns urine orange.',
            ]],
            ['title' => 'Mycobacterium leprae', 'category' => 'Acid-fast', 'subject' => $s, 'summary' => 'Damages skin and nerves; curable with MDT.', 'body' => [
                'Gram stain and shape' => 'Acid-fast rod; cannot be grown in culture.',
                'Diseases' => 'Leprosy: pale numb skin patches, thickened nerves, deformity.',
                'Drug of choice' => 'Multidrug therapy (MDT): rifampicin, dapsone, clofazimine.',
                'Spread and notes' => 'Long close contact with untreated cases; long incubation.',
            ]],
            ['title' => 'Treponema pallidum', 'category' => 'Spirochaete', 'subject' => $s, 'summary' => 'Causes syphilis; screened in antenatal care.', 'body' => [
                'Gram stain and shape' => 'Thin spirochaete, not seen on Gram stain; dark-ground microscopy.',
                'Diseases' => 'Syphilis (primary chancre, secondary rash, tertiary), congenital syphilis.',
                'Drug of choice' => 'Benzathine penicillin.',
                'Spread and notes' => 'Sexual contact, mother to fetus. VDRL/RPR screening in pregnancy.',
            ]],
            ['title' => 'Hepatitis B virus', 'category' => 'Virus', 'subject' => $s, 'summary' => 'Blood-borne liver virus that can become chronic.', 'body' => [
                'Gram stain and shape' => 'DNA virus (hepadnavirus).',
                'Diseases' => 'Acute hepatitis, chronic hepatitis, cirrhosis, liver cancer.',
                'Drug of choice' => 'Chronic infection: tenofovir or entecavir. Newborns of positive mothers: vaccine plus immunoglobulin.',
                'Spread and notes' => 'Blood, sexual contact, mother to baby, needle-stick injury. Every health worker should be vaccinated.',
            ]],
            ['title' => 'Candida albicans', 'category' => 'Fungus', 'subject' => $s, 'summary' => 'Yeast that overgrows when immunity or normal flora drop.', 'body' => [
                'Gram stain and shape' => 'Yeast; Gram-positive budding cells and pseudohyphae.',
                'Diseases' => 'Oral thrush, vaginal candidiasis, nappy rash, candidaemia in ICU patients.',
                'Drug of choice' => 'Nystatin or clotrimazole for local infection; fluconazole for systemic.',
                'Spread and notes' => 'Usually from the patient\'s own flora after antibiotics, steroids or diabetes.',
            ]],
            ['title' => 'Plasmodium falciparum', 'category' => 'Parasite', 'subject' => $s, 'summary' => 'The malaria parasite that kills.', 'body' => [
                'Gram stain and shape' => 'Protozoan; ring forms and banana-shaped gametocytes on blood film.',
                'Diseases' => 'Severe malaria: cerebral malaria, severe anaemia, kidney failure, hypoglycaemia.',
                'Drug of choice' => 'Uncomplicated: artemether-lumefantrine. Severe: IV artesunate.',
                'Spread and notes' => 'Bite of the female Anopheles mosquito; hill districts of Bangladesh carry most cases. Bed nets prevent it.',
            ]],
        ];
    }

    private function pathophysiology(): array
    {
        $msn = 'Medical-Surgical Nursing';

        return [
            ['title' => 'Hypovolaemic shock', 'title_bn' => 'হাইপোভোলেমিক শক', 'category' => 'Cardiovascular', 'subject' => $msn, 'summary' => 'Too little circulating volume to perfuse the tissues.', 'steps' => [
                'Loss of circulating volume: bleeding, severe diarrhoea or vomiting, burns',
                'Less blood returns to the heart, so preload and stroke volume fall',
                'Cardiac output and blood pressure drop',
                'Baroreceptors trigger the sympathetic response: fast pulse and vasoconstriction',
                'Blood is shunted to the brain and heart: cold pale skin, falling urine output',
                'Renin-angiotensin-aldosterone and ADH hold back salt and water',
                'If loss continues, cells switch to anaerobic metabolism and lactic acid builds up',
                'Cell damage spreads to multi-organ failure; shock becomes irreversible',
            ], 'body' => [
                'Key signs' => 'Tachycardia, low BP, cold clammy skin, capillary refill over 2 seconds, urine below 0.5 ml/kg/hour, restlessness then confusion.',
                'Nursing priorities' => 'Stop the bleeding, two large-bore IV lines, warmed fluids or blood as ordered, oxygen, legs raised, hourly vitals and urine output.',
            ]],
            ['title' => 'Diabetic ketoacidosis (DKA)', 'title_bn' => 'ডায়াবেটিক কিটোঅ্যাসিডোসিস', 'category' => 'Endocrine', 'subject' => $msn, 'summary' => 'No insulin: high sugar, ketones and acidosis.', 'steps' => [
                'Severe lack of insulin: missed doses, new type 1 diabetes, infection',
                'Glucose cannot enter cells, so blood glucose rises, often above 250 mg/dL (14 mmol/L)',
                'Glucose spills into urine and pulls water with it: polyuria and dehydration',
                'Starving cells break down fat into free fatty acids',
                'The liver turns fatty acids into ketones',
                'Ketones build up: metabolic acidosis with pH below 7.3',
                'Deep, rapid Kussmaul breathing blows off CO2; breath smells fruity',
                'Potassium moves out of cells and is lost in urine, so total body potassium falls',
                'Without treatment: shock, coma and death',
            ], 'body' => [
                'Nursing priorities' => '0.9% saline first, then insulin infusion as ordered. Check potassium before and during insulin. Hourly glucose and fluid balance. Watch for hypoglycaemia, and for cerebral oedema in children.',
            ]],
            ['title' => 'Myocardial infarction', 'title_bn' => 'মায়োকার্ডিয়াল ইনফার্কশন', 'category' => 'Cardiovascular', 'subject' => $msn, 'summary' => 'A blocked coronary artery kills heart muscle.', 'steps' => [
                'Atherosclerotic plaque forms in a coronary artery',
                'The plaque ruptures and platelets stick to it',
                'A thrombus blocks the artery',
                'Heart muscle beyond the block becomes ischaemic: crushing central chest pain',
                'Cells switch to anaerobic metabolism and lactic acid builds up',
                'After about 20 to 30 minutes, muscle cells begin to die',
                'Troponin leaks into the blood; ECG shows ST elevation or other changes',
                'Dead muscle pumps poorly: arrhythmia, heart failure or cardiogenic shock',
            ], 'body' => [
                'Nursing priorities' => '12-lead ECG within 10 minutes, aspirin as ordered, oxygen only if SpO2 is below 90%, GTN and morphine for pain, continuous cardiac monitoring, prepare for reperfusion.',
            ]],
            ['title' => 'Heart failure', 'title_bn' => 'হার্ট ফেইলিউর', 'category' => 'Cardiovascular', 'subject' => $msn, 'summary' => 'The heart cannot pump enough to meet the body\'s needs.', 'steps' => [
                'The heart is damaged or overloaded: MI, hypertension, valve disease, cardiomyopathy',
                'The left ventricle pumps less blood forward; cardiac output falls',
                'Kidneys sense low flow and switch on the renin-angiotensin-aldosterone system',
                'Salt and water retention and vasoconstriction add preload and afterload',
                'Sympathetic drive raises heart rate and oxygen demand',
                'Blood backs up into the lungs: breathlessness, crackles, orthopnoea',
                'The right ventricle fails next: raised JVP, enlarged liver, ankle oedema',
                'The heart remodels and weakens further in a vicious cycle',
            ], 'body' => [
                'Nursing priorities' => 'Sit upright, oxygen, diuretics as ordered, daily weight, fluid and salt restriction, strict intake-output.',
            ]],
            ['title' => 'Sepsis and septic shock', 'title_bn' => 'সেপসিস ও সেপটিক শক', 'category' => 'Infection', 'subject' => $msn, 'summary' => 'The body\'s response to infection injures its own organs.', 'steps' => [
                'Infection: pneumonia, urinary tract, wound, abdomen or newborn',
                'Organisms and their toxins trigger an uncontrolled immune response',
                'Large amounts of cytokines are released',
                'Vessels dilate and capillaries leak: low BP and fluid shifts into tissues',
                'Clotting is activated and micro-clots form, which can progress to DIC',
                'Tissues get too little oxygen; lactate rises above 2 mmol/L',
                'Organs fail: confusion, low urine output, low platelets, jaundice',
                'Septic shock: vasopressors are needed to keep MAP at 65 mmHg or above despite fluids',
            ], 'body' => [
                'Nursing priorities' => 'Sepsis Six within the first hour: oxygen, blood cultures, IV antibiotics, IV fluids, lactate, hourly urine output.',
            ]],
            ['title' => 'Acute asthma', 'title_bn' => 'অ্যাকিউট অ্যাজমা', 'category' => 'Respiratory', 'subject' => $msn, 'summary' => 'Inflamed, narrowed airways trap air.', 'steps' => [
                'Trigger: dust, smoke, pollen, cold air, viral infection, exercise',
                'Mast cells release histamine and leukotrienes',
                'Bronchial smooth muscle contracts (bronchospasm)',
                'The airway lining swells and makes thick mucus',
                'Airways narrow: wheeze, cough, chest tightness',
                'Air is trapped in the lungs and the work of breathing rises',
                'Poorly ventilated areas cause low oxygen levels',
                'The patient tires: silent chest, rising CO2, respiratory failure',
            ], 'body' => [
                'Nursing priorities' => 'Sit upright, oxygen to keep SpO2 94 to 98%, nebulised salbutamol, steroid as ordered, monitor peak flow and SpO2. A silent chest is an emergency.',
            ]],
            ['title' => 'Pre-eclampsia', 'title_bn' => 'প্রি-এক্লাম্পসিয়া', 'category' => 'Obstetric', 'subject' => 'Midwifery', 'summary' => 'A placental disorder that damages the mother\'s blood vessels.', 'steps' => [
                'The placenta implants poorly: spiral arteries do not widen',
                'The placenta receives too little blood and becomes ischaemic',
                'It releases anti-angiogenic factors into the mother\'s blood',
                'The lining of the mother\'s blood vessels is damaged everywhere',
                'Vessels constrict: BP 140/90 mmHg or higher after 20 weeks',
                'Leaky kidney filters cause proteinuria; leaky capillaries cause oedema',
                'Organs suffer: headache, blurred vision, epigastric pain, low platelets, HELLP',
                'An irritable brain can fit: eclampsia',
            ], 'body' => [
                'Nursing priorities' => 'Monitor BP, urine protein and reflexes. Magnesium sulfate as ordered: check respiratory rate, urine output and knee jerk, keep calcium gluconate ready. Fetal monitoring. Delivery of the placenta is the cure.',
            ]],
            ['title' => 'Ischaemic stroke', 'title_bn' => 'ইস্কেমিক স্ট্রোক', 'category' => 'Neurological', 'subject' => $msn, 'summary' => 'A blocked brain artery starves brain tissue.', 'steps' => [
                'Risk factors: hypertension, atherosclerosis, atrial fibrillation, diabetes',
                'A thrombus or embolus blocks a cerebral artery',
                'Brain tissue downstream loses oxygen and glucose within minutes',
                'The core dies; the surrounding penumbra is at risk but can be saved',
                'Cells swell and intracranial pressure can rise',
                'Sudden deficit: face droop, arm weakness, slurred speech',
                'Without reperfusion the penumbra dies and the deficit becomes permanent',
            ], 'body' => [
                'Nursing priorities' => 'Note the time of onset, check blood glucose, urgent CT before any thrombolysis, nil by mouth until a swallow screen, position to prevent aspiration, neuro observations.',
            ]],
        ];
    }
}
