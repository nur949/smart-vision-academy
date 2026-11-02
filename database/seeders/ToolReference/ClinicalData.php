<?php

namespace Database\Seeders\ToolReference;

/**
 * Diagnosis library, OSCE checklists and Bangla leaflets. The diagnoses are
 * written in the Academy's own words for teaching; they are not a copy of any
 * published taxonomy.
 */
class ClinicalData
{
    public static function diagnoses(): array
    {
        $rows = [
            ['Ineffective airway clearance', 'শ্বাসনালি পরিষ্কার রাখতে অক্ষমতা', 'Breathing', 'Thick secretions, weak cough, pneumonia, after surgery, reduced consciousness.', "Noisy or wet breathing\nWeak or ineffective cough\nCrackles or wheeze on listening\nRestlessness, rising breathing rate", 'Airway stays clear: breath sounds clear and SpO2 at or above 94% (or the target set) within the shift.', [
                ['Position the patient upright or semi-upright (Fowler position).', 'Lets the diaphragm move down and helps the patient cough.'],
                ['Encourage deep breathing and coughing every 2 hours; give fluids if not restricted.', 'Moves secretions up and keeps them thin.'],
                ['Suction gently when the patient cannot clear secretions, as per policy.', 'Removes secretions the patient cannot remove alone.'],
            ], 'কফ বা নিঃসরণ জমে শ্বাসনালি বন্ধ হওয়ার ঝুঁকি।'],
            ['Impaired gas exchange', 'গ্যাস বিনিময়ে সমস্যা', 'Breathing', 'Pneumonia, COPD, pulmonary oedema, heart failure.', "SpO2 below the target\nCyanosis of lips or nails\nConfusion or drowsiness\nAbnormal blood gas results", 'SpO2 stays in the target range and the patient is alert and oriented.', [
                ['Give oxygen as prescribed and check SpO2 regularly.', 'Raises the oxygen available to the tissues.'],
                ['Keep the patient upright and rest between activities.', 'Improves lung expansion and lowers oxygen demand.'],
                ['Report rising breathing rate, falling SpO2 or new confusion at once.', 'These are early signs of respiratory failure.'],
            ], 'ফুসফুসে অক্সিজেন ও কার্বন ডাই-অক্সাইড বিনিময় ঠিকমতো না হওয়া।'],
            ['Ineffective breathing pattern', 'অকার্যকর শ্বাসের ধরন', 'Breathing', 'Pain, anxiety, chest injury, opioid medicines, obesity.', "Fast, shallow or slow breathing\nUse of neck and shoulder muscles to breathe\nShortness of breath", 'Breathing rate 12 to 20 per minute with even, comfortable breaths.', [
                ['Count breathing rate and depth every 4 hours or more often if unstable.', 'Finds changes early.'],
                ['Treat pain before deep breathing exercises.', 'Pain stops the patient breathing deeply.'],
                ['Teach pursed-lip and slow breathing.', 'Slows breathing and reduces air trapping.'],
            ], 'শ্বাস খুব দ্রুত, অগভীর বা ধীর হওয়া।'],
            ['Reduced cardiac output', 'হৃৎপিণ্ডের রক্ত পাম্প কমে যাওয়া', 'Circulation', 'Heart failure, heart attack, arrhythmia, severe bleeding.', "Low blood pressure, fast or irregular pulse\nCold, clammy skin\nUrine output below 0.5 mL/kg/hour\nTiredness, breathlessness", 'Blood pressure and pulse within the ordered range and urine output adequate.', [
                ['Check pulse, blood pressure and urine output as ordered.', 'Shows how well organs are being supplied with blood.'],
                ['Keep the patient at rest with the head raised.', 'Reduces the work of the heart and eases breathing.'],
                ['Give cardiac drugs on time and check pulse first.', 'Some drugs must be held if the pulse is too slow.'],
            ], 'হৃৎপিণ্ড শরীরে যথেষ্ট রক্ত পাঠাতে না পারা।'],
            ['Risk of bleeding', 'রক্তক্ষরণের ঝুঁকি', 'Circulation', 'Anticoagulants, low platelets (for example dengue), liver disease, after delivery or surgery.', "No signs yet; this is a risk diagnosis\nLook for bruising, gum bleeding, black stools, blood in urine", 'No bleeding during the stay; any bleeding found and reported early.', [
                ['Check for bleeding from gums, nose, urine, stool and injection sites each shift.', 'Bleeding is often slow and first seen in these places.'],
                ['Use a soft toothbrush and avoid IM injections where possible.', 'Reduces small injuries that bleed.'],
                ['Follow platelet count, INR and haemoglobin results.', 'Shows when the risk is rising.'],
            ], 'রক্ত পাতলা থাকায় বা প্লাটিলেট কম থাকায় রক্তক্ষরণের সম্ভাবনা।'],
            ['Fluid volume deficit', 'শরীরে তরলের ঘাটতি', 'Fluids', 'Diarrhoea, vomiting, fever, bleeding, poor intake.', "Thirst, dry mouth\nSunken eyes, skin goes back slowly when pinched\nLow urine output, dark urine\nFast pulse, low blood pressure", 'Moist mouth, urine output at least 0.5 mL/kg/hour and stable pulse within 24 hours.', [
                ['Give ORS or IV fluids as prescribed.', 'Replaces lost water and salts.'],
                ['Keep an intake and output chart.', 'Shows whether replacement is keeping up with losses.'],
                ['Weigh daily at the same time.', 'Weight change is a good measure of fluid change.'],
            ], 'ডায়রিয়া, বমি বা রক্তক্ষরণে শরীরে পানি কমে যাওয়া।'],
            ['Fluid volume excess', 'শরীরে অতিরিক্ত তরল', 'Fluids', 'Heart failure, kidney failure, liver disease, too much IV fluid.', "Swelling of legs or body\nWeight gain over a short time\nBreathlessness, crackles in lungs\nRaised neck veins", 'Weight falls toward the target and breathing is comfortable.', [
                ['Restrict fluid and salt as prescribed.', 'Stops further fluid build-up.'],
                ['Give diuretics on time and record output.', 'Removes excess fluid through the kidneys.'],
                ['Raise swollen legs and turn the patient often.', 'Helps fluid return and protects swollen skin.'],
            ], 'হৃদরোগ বা কিডনি রোগে শরীরে পানি জমে যাওয়া।'],
            ['Acute pain', 'তীব্র ব্যথা', 'Comfort', 'Surgery, injury, labour, inflammation, procedures.', "Patient reports pain (score it 0 to 10)\nGuarding, grimacing, restlessness\nRaised pulse and blood pressure", 'Pain score at or below 3 (or the level the patient accepts) within an hour of treatment.', [
                ['Ask about pain and score it regularly, including after each dose.', 'Shows whether treatment is working.'],
                ['Give analgesics as prescribed before pain becomes severe.', 'Pain is easier to control early.'],
                ['Use positioning, support pillows and calm explanation.', 'Non-drug measures add to the effect of medicines.'],
            ], 'হঠাৎ শুরু হওয়া ব্যথা, যেমন অপারেশন বা আঘাতের পর।'],
            ['Chronic pain', 'দীর্ঘমেয়াদি ব্যথা', 'Comfort', 'Arthritis, back problems, cancer, nerve damage.', "Pain lasting more than 3 months\nPoor sleep, low mood\nLess activity than before", 'Patient describes a manageable pain level and keeps up daily activities.', [
                ['Help the patient keep a pain diary.', 'Shows patterns and triggers.'],
                ['Give regular analgesia as prescribed rather than only when needed.', 'Keeps pain at a steady low level.'],
                ['Encourage gentle activity and sleep routines.', 'Activity and sleep reduce how pain is felt.'],
            ], 'তিন মাসের বেশি সময় ধরে থাকা ব্যথা।'],
            ['Raised body temperature (hyperthermia)', 'শরীরের তাপমাত্রা বেড়ে যাওয়া', 'Comfort', 'Infection, dengue, heat exposure, dehydration.', "Temperature above 37.5 °C\nHot, flushed skin\nFast pulse and breathing", 'Temperature returns to 36.5 to 37.5 °C.', [
                ['Check temperature every 4 hours, or more often if very high.', 'Shows the fever pattern and response to treatment.'],
                ['Give antipyretics as prescribed and encourage fluids.', 'Lowers temperature and replaces fluid lost in sweat.'],
                ['Use light clothes and tepid sponging; avoid cold water.', 'Helps heat loss without shivering.'],
            ], 'জ্বর বা গরমে শরীরের তাপমাত্রা বেড়ে যাওয়া।'],
            ['Risk of infection', 'সংক্রমণের ঝুঁকি', 'Safety', 'Wounds, IV lines, catheters, diabetes, malnutrition, low white cells.', "No signs yet; this is a risk diagnosis\nWatch for fever, redness, pus, foul smell", 'No signs of infection at wound, line or catheter sites during the stay.', [
                ['Wash hands before and after every contact.', 'The single most effective way to stop spread of germs.'],
                ['Use aseptic technique for dressings, lines and catheters.', 'Keeps germs out of the body.'],
                ['Check line and wound sites every shift and record.', 'Finds infection early.'],
            ], 'ক্ষত, স্যালাইন লাইন বা ক্যাথেটারের কারণে সংক্রমণের সম্ভাবনা।'],
            ['Risk of falls', 'পড়ে যাওয়ার ঝুঁকি', 'Safety', 'Old age, weakness, sedatives, low blood pressure, confusion, wet floors.', "No fall yet; this is a risk diagnosis\nPrevious falls, unsteady walking, need to go to the toilet often", 'No falls during the stay.', [
                ['Keep the bed low, brakes on and call bell within reach.', 'Reduces injury and lets the patient call for help.'],
                ['Help the patient to the toilet at regular times.', 'Many falls happen on the way to the toilet.'],
                ['Keep the floor dry and the area well lit.', 'Removes common causes of slipping.'],
            ], 'দুর্বলতা বা ওষুধের কারণে পড়ে যাওয়ার সম্ভাবনা।'],
            ['Impaired skin integrity', 'চামড়ার ক্ষতি', 'Skin', 'Pressure, moisture, surgery, burns, poor nutrition.', "Broken skin, wound or ulcer\nRedness that does not fade when pressed", 'Wound shows healing signs: less size, healthy pink tissue, no infection.', [
                ['Assess and measure the wound at each dressing.', 'Shows whether it is healing.'],
                ['Keep the wound clean and dress it as ordered.', 'Moist, clean wounds heal faster.'],
                ['Encourage protein-rich food.', 'Protein is needed to build new tissue.'],
            ], 'চামড়ায় ক্ষত বা ঘা।'],
            ['Risk of pressure injury', 'বেডসোরের ঝুঁকি', 'Skin', 'Long bed rest, paralysis, incontinence, poor nutrition, old age.', "No sore yet; this is a risk diagnosis\nRed areas over bony points", 'Skin over bony areas stays intact.', [
                ['Turn the patient at least every 2 hours and record it.', 'Relieves pressure so blood can reach the skin.'],
                ['Keep skin clean and dry, especially after incontinence.', 'Moist skin breaks down faster.'],
                ['Check heels, sacrum, hips and elbows each shift.', 'These are the most common sites.'],
            ], 'দীর্ঘ সময় শুয়ে থাকায় বেডসোর হওয়ার সম্ভাবনা।'],
            ['Nutrition below body needs', 'শরীরের প্রয়োজনের চেয়ে কম পুষ্টি', 'Nutrition', 'Poor appetite, nausea, difficulty swallowing, poverty, illness.', "Weight loss\nEating less than half of meals\nLow albumin, weakness, poor wound healing", 'Eats at least three quarters of meals and weight stays stable or rises.', [
                ['Weigh weekly and record food eaten.', 'Shows whether intake is enough.'],
                ['Offer small, frequent meals the patient likes.', 'Easier to eat when appetite is poor.'],
                ['Refer to the dietitian as needed.', 'Gives a plan suited to the illness.'],
            ], 'প্রয়োজনের চেয়ে কম খাবার গ্রহণ।'],
            ['Risk of unstable blood sugar', 'রক্তে শর্করা ওঠানামার ঝুঁকি', 'Nutrition', 'Diabetes, missed meals, infection, steroids, insulin errors.', "No episode yet; this is a risk diagnosis\nWatch for sweating, shaking, confusion, or thirst and frequent urine", 'Blood sugar stays in the range set by the prescriber.', [
                ['Check blood sugar as ordered, before meals and at bedtime.', 'Guides insulin and food.'],
                ['Make sure meals are given on time with insulin.', 'Insulin without food causes hypoglycaemia.'],
                ['Keep glucose or sugar within reach and know the hypoglycaemia protocol.', 'Allows quick treatment.'],
            ], 'রক্তে শর্করা খুব বেশি বা খুব কম হয়ে যাওয়ার সম্ভাবনা।'],
            ['Constipation', 'কোষ্ঠকাঠিন্য', 'Elimination', 'Bed rest, low fibre or fluid, opioids, iron tablets, pregnancy.', "Hard stools, straining\nNo stool for 3 days or more\nAbdominal fullness", 'Passes soft stool at least every 2 to 3 days.', [
                ['Encourage fluids and fibre: vegetables, fruit, whole grains.', 'Softens stool.'],
                ['Encourage walking if allowed.', 'Movement helps the bowel work.'],
                ['Give laxatives as prescribed and record bowel actions.', 'Treats and tracks the problem.'],
            ], 'শক্ত মল ও কম পায়খানা।'],
            ['Diarrhoea', 'ডায়রিয়া', 'Elimination', 'Infection, antibiotics, tube feeds, food intolerance.', "Three or more loose stools a day\nCramping, urgency", 'Stools become formed and no signs of dehydration.', [
                ['Record the number and type of stools.', 'Shows severity and response.'],
                ['Give ORS after each loose stool, as advised.', 'Replaces water and salts.'],
                ['Clean and protect the skin around the anus.', 'Prevents skin breakdown.'],
            ], 'দিনে তিন বা বেশিবার পাতলা পায়খানা।'],
            ['Problem with passing urine', 'প্রস্রাবে সমস্যা', 'Elimination', 'Urinary infection, enlarged prostate, after surgery or delivery, nerve problems.', "Passing urine often or with pain\nUnable to pass urine, full bladder\nLeaking urine", 'Passes urine comfortably with no retention.', [
                ['Record intake and output and feel for a full bladder.', 'Finds retention early.'],
                ['Give privacy and help the patient to a normal position to pass urine.', 'Helps natural voiding.'],
                ['Catheterise only as ordered, with aseptic technique.', 'Reduces infection risk.'],
            ], 'প্রস্রাব করতে কষ্ট বা ধরে রাখতে না পারা।'],
            ['Reduced physical mobility', 'চলাফেরায় সীমাবদ্ধতা', 'Activity', 'Fracture, stroke, pain, weakness, surgery.', "Cannot move a limb or walk without help\nStiff joints, slow movement", 'Moves within limits safely and with less help each day.', [
                ['Do passive or active range of motion exercises as allowed.', 'Prevents stiffness and muscle loss.'],
                ['Help the patient sit out and walk with aids as able.', 'Builds strength and prevents complications.'],
                ['Work with the physiotherapist plan.', 'Keeps care consistent.'],
            ], 'নিজে নড়াচড়া বা হাঁটতে না পারা।'],
            ['Self-care deficit: bathing and hygiene', 'নিজের পরিচ্ছন্নতায় অক্ষমতা', 'Activity', 'Weakness, pain, stroke, confusion, IV lines.', "Cannot wash body or brush teeth alone\nBody odour, unclean skin", 'Patient is clean and comfortable and does as much as possible alone.', [
                ['Help with washing daily and mouth care twice a day.', 'Keeps skin and mouth healthy.'],
                ['Let the patient do what they can and help with the rest.', 'Supports independence and dignity.'],
                ['Keep items within reach.', 'Makes self-care easier.'],
            ], 'নিজে গোসল বা দাঁত ব্রাশ করতে না পারা।'],
            ['Anxiety', 'উদ্বেগ', 'Mind and coping', 'New diagnosis, surgery, hospital setting, pain, money worries.', "Says they feel worried or scared\nRestless, poor sleep\nFast pulse, sweating", 'Patient says they feel calmer and can describe what will happen next.', [
                ['Spend time listening and answer questions simply.', 'Clear information lowers fear of the unknown.'],
                ['Explain procedures before doing them.', 'Gives a sense of control.'],
                ['Allow a family member to stay where possible.', 'Familiar support is calming.'],
            ], 'অসুস্থতা বা চিকিৎসা নিয়ে দুশ্চিন্তা ও ভয়।'],
            ['Knowledge gap about illness and treatment', 'রোগ ও চিকিৎসা সম্পর্কে জ্ঞানের ঘাটতি', 'Mind and coping', 'New diagnosis, new medicines, low literacy, language.', "Asks many questions or none\nMakes mistakes with medicines or diet\nSays they do not understand", 'Patient or family explains the condition, medicines and warning signs in their own words.', [
                ['Find out what the patient already knows.', 'Teaching starts from their level.'],
                ['Teach in short sessions in Bangla, using leaflets and pictures.', 'Small amounts are easier to remember.'],
                ['Use teach-back: ask them to explain it to you.', 'Shows whether the teaching was understood.'],
            ], 'রোগ ও ওষুধ সম্পর্কে রোগী বা পরিবারের যথেষ্ট ধারণা না থাকা।'],
            ['Disturbed sleep', 'ঘুমের সমস্যা', 'Rest', 'Noise, light, pain, anxiety, night-time care.', "Difficulty falling or staying asleep\nTired during the day, irritable", 'Sleeps at least 5 to 6 hours with fewer interruptions.', [
                ['Group night-time care to reduce waking.', 'Gives longer periods of sleep.'],
                ['Reduce noise and dim lights at night.', 'Supports the natural sleep cycle.'],
                ['Treat pain before sleep.', 'Pain is a common cause of waking.'],
            ], 'হাসপাতালে ঘুম না আসা বা বারবার ভেঙে যাওয়া।'],
            ['Difficult breastfeeding', 'বুকের দুধ খাওয়াতে সমস্যা', 'Maternal and newborn', 'Poor attachment, sore nipples, low confidence, separation from baby.', "Baby not attaching well or feeding less than 8 times a day\nSore or cracked nipples\nBaby not gaining weight", 'Baby attaches well, feeds 8 to 12 times a day and passes urine 6 or more times a day.', [
                ['Watch a feed and help with position and attachment.', 'Good attachment gives more milk and less nipple pain.'],
                ['Encourage skin-to-skin contact and feeding on demand.', 'Increases milk supply.'],
                ['Praise and support the mother.', 'Confidence helps breastfeeding continue.'],
            ], 'শিশুকে ঠিকমতো বুকের দুধ খাওয়াতে না পারা।'],
            ['Risk of bleeding after birth', 'প্রসবের পর রক্তক্ষরণের ঝুঁকি', 'Maternal and newborn', 'Long labour, large baby, twins, previous PPH, anaemia, retained placenta.', "No heavy bleeding yet; this is a risk diagnosis\nSoft uterus, pads soaking quickly", 'Uterus stays firm and blood loss stays within normal limits.', [
                ['Check that the uterus is firm and pad loss every 15 minutes in the first hour, then as per policy.', 'Most PPH happens in the first hours.'],
                ['Give the uterotonic as ordered right after birth.', 'Active management lowers PPH risk.'],
                ['Teach the mother to rub the uterus and call if bleeding increases.', 'The mother can detect bleeding early.'],
            ], 'প্রসবের পর অতিরিক্ত রক্তক্ষরণের সম্ভাবনা।'],
            ['Risk of low body temperature in the newborn', 'নবজাতকের শরীর ঠান্ডা হয়ে যাওয়ার ঝুঁকি', 'Maternal and newborn', 'Low birth weight, preterm birth, bathing too early, cold room.', "No signs yet; this is a risk diagnosis\nCold feet, temperature below 36.5 °C", 'Baby temperature stays between 36.5 and 37.5 °C.', [
                ['Dry the baby at birth and keep skin to skin with the mother.', "The mother's body keeps the baby warm."],
                ['Delay the first bath for at least 24 hours.', 'Bathing causes rapid heat loss.'],
                ['Cover the head and keep the room warm.', 'Babies lose much heat from the head.'],
            ], 'নবজাতকের তাপমাত্রা কমে যাওয়ার সম্ভাবনা।'],
            ['Newborn jaundice', 'নবজাতকের জন্ডিস', 'Maternal and newborn', 'Normal breakdown of red cells, preterm birth, poor feeding, blood group mismatch.', "Yellow skin starting on the face\nSleepy, poor feeding\nRising bilirubin result", 'Bilirubin falls and the baby feeds well.', [
                ['Check the colour in daylight and report yellow palms or soles.', 'Shows a high level that needs treatment.'],
                ['Encourage frequent breastfeeds.', 'Feeding helps bilirubin leave the body in stool.'],
                ['Give phototherapy care as ordered: eyes covered, turn the baby, check temperature.', 'Makes treatment safe and effective.'],
            ], 'নবজাতকের চামড়া ও চোখ হলুদ হওয়া।'],
            ['Acute confusion', 'হঠাৎ বিভ্রান্তি', 'Mind and coping', 'Infection, low oxygen, low sugar, drugs, dehydration, old age.', "Sudden change in attention or awareness\nMixed-up speech, does not know where they are\nCondition varies during the day", 'Patient returns to their usual level of awareness and stays safe.', [
                ['Report sudden confusion and check oxygen, sugar and temperature.', 'Finds treatable causes quickly.'],
                ['Reorient the patient calmly; keep a clock and family nearby.', 'Familiar cues reduce confusion.'],
                ['Keep the patient safe without restraints where possible.', 'Restraints increase agitation and injury.'],
            ], 'হঠাৎ করে বিভ্রান্ত হয়ে পড়া।'],
            ['Caregiver strain', 'পরিচর্যাকারীর চাপ', 'Mind and coping', 'Long illness, disability, poverty, little support.', "Carer says they are tired or cannot cope\nCarer misses own meals or sleep\nTension in the family", 'Carer names support available and a plan to share care.', [
                ['Ask the carer how they are coping.', 'Carers often do not mention their own needs.'],
                ['Teach the care tasks needed at home.', 'Skill reduces stress.'],
                ['Link the family to social work or community support.', 'Shares the load.'],
            ], 'রোগীর সেবা করতে গিয়ে পরিবারের সদস্যের ক্লান্তি ও চাপ।'],
        ];

        return array_map(fn ($r) => [
            'title' => $r[0], 'title_bn' => $r[1], 'group' => $r[2], 'value' => $r[3], 'detail' => $r[4], 'note' => $r[5],
            'extra' => array_map(fn ($p) => ['label' => $p[0], 'value' => $p[1]], $r[6]),
            'detail_bn' => $r[7],
        ], $rows);
    }

    public static function osce(): array
    {
        return [
            ['title' => 'Hand washing with soap and water', 'category' => 'Infection control', 'description' => 'The full hand wash, 40 to 60 seconds, as checked in most OSCE stations.', 'steps' => [
                'Remove watch and rings; roll sleeves above the elbows.',
                'Wet hands with clean running water.',
                'Apply enough soap to cover all hand surfaces.',
                'Rub palm to palm.',
                'Right palm over left back of hand with fingers interlaced, and the other way round.',
                'Palm to palm with fingers interlaced.',
                'Backs of fingers to opposite palms with fingers interlocked.',
                'Rotational rubbing of each thumb in the opposite palm.',
                'Rotational rubbing of fingertips in the opposite palm.',
                'Rinse hands with water.',
                'Dry thoroughly with a single-use towel.',
                'Use the towel to turn off the tap.',
            ]],
            ['title' => 'Measuring blood pressure manually', 'category' => 'Vital signs', 'description' => 'Sphygmomanometer and stethoscope, upper arm.', 'steps' => [
                'Introduce yourself, confirm the patient identity and explain the procedure.',
                'Wash hands.',
                'Let the patient rest seated for 5 minutes with the arm supported at heart level.',
                'Choose the right cuff size and place it 2 to 3 cm above the elbow crease.',
                'Feel the brachial pulse and inflate until it disappears; note this estimate.',
                'Deflate, then place the stethoscope over the brachial artery.',
                'Inflate to 20 to 30 mmHg above the estimate.',
                'Deflate slowly at 2 to 3 mmHg per second.',
                'Note the first sound (systolic) and when sounds disappear (diastolic).',
                'Deflate fully and remove the cuff.',
                'Tell the patient the result and record it with date, time and arm used.',
                'Wash hands and report abnormal values.',
            ]],
            ['title' => 'Giving an intramuscular injection', 'category' => 'Medication', 'description' => 'Deltoid or ventrogluteal site, with the rights of medication checked.', 'steps' => [
                'Check the prescription: right patient, drug, dose, route, time; check allergies.',
                'Check the drug name, strength and expiry date.',
                'Wash hands and prepare the drug with aseptic technique.',
                'Identify the patient and explain the procedure.',
                'Provide privacy and position the patient.',
                'Choose and locate the site using landmarks.',
                'Clean the skin as per policy and let it dry.',
                'Stretch the skin and insert the needle at 90 degrees.',
                'Inject slowly.',
                'Withdraw the needle and apply gentle pressure; do not massage.',
                'Discard the sharp into the sharps box immediately without recapping.',
                'Observe the patient for reaction and record the injection.',
            ]],
            ['title' => 'Simple wound dressing', 'category' => 'Wound care', 'description' => 'Clean surgical wound using aseptic non-touch technique.', 'steps' => [
                'Check the order and explain the procedure to the patient.',
                'Give pain relief beforehand if needed.',
                'Wash hands and prepare a clean trolley with a sterile dressing pack.',
                'Position the patient and expose only the wound area.',
                'Wear clean gloves and remove the old dressing; discard it with the gloves.',
                'Wash hands and open the sterile pack without touching the inside.',
                'Wear sterile gloves.',
                'Look at the wound: size, colour, discharge, smell, signs of infection.',
                'Clean the wound from the cleanest area outward, one swab per stroke.',
                'Apply the new dressing and secure it.',
                'Leave the patient comfortable and dispose of waste correctly.',
                'Wash hands and record the wound condition.',
            ]],
        ];
    }

    public static function leaflets(): array
    {
        return [
            ['title' => 'সঠিকভাবে হাত ধোয়ার নিয়ম', 'title_en' => 'Hand washing', 'summary' => 'সাবান ও পানি দিয়ে সঠিকভাবে হাত ধুলে ডায়রিয়া, নিউমোনিয়া ও অনেক সংক্রমণ থেকে বাঁচা যায়।', 'body' => '<h2>কখন হাত ধোবেন</h2><ul><li>খাবার তৈরি ও খাওয়ার আগে</li><li>শিশুকে খাওয়ানোর আগে</li><li>টয়লেট ব্যবহারের পর</li><li>শিশুর পায়খানা পরিষ্কারের পর</li><li>রোগীর সেবা করার আগে ও পরে</li><li>হাঁচি-কাশির পর</li></ul><h2>কীভাবে হাত ধোবেন</h2><ol><li>পরিষ্কার পানিতে হাত ভেজান।</li><li>সাবান লাগান।</li><li>দুই হাতের তালু ঘষুন।</li><li>এক হাতের তালু দিয়ে অন্য হাতের পিঠ ঘষুন।</li><li>আঙুলের ফাঁকগুলো ঘষুন।</li><li>বুড়ো আঙুল ও নখের নিচে ঘষুন।</li><li>কমপক্ষে ২০ সেকেন্ড ঘষার পর পানি দিয়ে ধুয়ে ফেলুন।</li><li>পরিষ্কার কাপড়ে মুছে নিন বা বাতাসে শুকান।</li></ol><p>সাবান না থাকলে ছাই ব্যবহার করবেন না। হাসপাতালে অ্যালকোহলযুক্ত হ্যান্ড রাব ব্যবহার করা যায়।</p>'],
            ['title' => 'ডায়াবেটিস রোগীর খাবার', 'title_en' => 'Diabetes diet', 'summary' => 'ডায়াবেটিস নিয়ন্ত্রণে কী খাবেন, কী কম খাবেন এবং কখন খাবেন।', 'body' => '<h2>যা বেশি খাবেন</h2><ul><li>শাকসবজি: লাউ, পেঁপে, করলা, ঢেঁড়স, পালং শাক</li><li>ডাল, মাছ, ডিমের সাদা অংশ, চামড়া ছাড়া মুরগি</li><li>লাল আটার রুটি ও লাল চাল, পরিমাণমতো</li><li>টক ফল: পেয়ারা, আমড়া, জাম্বুরা, আপেল</li></ul><h2>যা কম খাবেন বা বাদ দেবেন</h2><ul><li>চিনি, মিষ্টি, গুড়, মধু, কোমল পানীয়</li><li>অতিরিক্ত ভাত, আলু, সাদা রুটি</li><li>ভাজাপোড়া, ঘি, ডালডা</li><li>পাকা আম, কাঁঠাল, কলা বেশি পরিমাণে</li></ul><h2>খাওয়ার নিয়ম</h2><ul><li>প্রতিদিন একই সময়ে খান; কোনো বেলা বাদ দেবেন না।</li><li>অল্প করে বারবার খান।</li><li>প্লেটের অর্ধেক সবজি, এক-চতুর্থাংশ ভাত বা রুটি, এক-চতুর্থাংশ মাছ বা ডাল রাখুন।</li><li>প্রতিদিন কমপক্ষে ৩০ মিনিট হাঁটুন।</li></ul><p>ইনসুলিন বা ওষুধ নিলে খাবার বাদ দিলে রক্তে শর্করা কমে যেতে পারে। ঘাম, কাঁপুনি বা মাথা ঘুরলে সঙ্গে সঙ্গে চিনি বা গ্লুকোজ খান এবং ডাক্তারকে জানান।</p>'],
            ['title' => 'উচ্চ রক্তচাপ নিয়ন্ত্রণে করণীয়', 'title_en' => 'Hypertension', 'summary' => 'উচ্চ রক্তচাপ স্ট্রোক ও হার্ট অ্যাটাকের বড় কারণ। নিয়ম মেনে চললে এটি নিয়ন্ত্রণে রাখা যায়।', 'body' => '<h2>উচ্চ রক্তচাপ কী</h2><p>রক্তচাপ বারবার ১৪০/৯০ বা তার বেশি থাকলে তাকে উচ্চ রক্তচাপ বলে। অনেক সময় কোনো উপসর্গ থাকে না, তাই নিয়মিত মাপা জরুরি।</p><h2>যা করবেন</h2><ul><li>প্রতিদিন একই সময়ে ওষুধ খান। ভালো লাগলেও নিজে থেকে ওষুধ বন্ধ করবেন না।</li><li>লবণ কম খান। পাতে আলাদা লবণ নেবেন না।</li><li>আচার, চানাচুর, চিপস, প্রক্রিয়াজাত খাবার কম খান।</li><li>প্রতিদিন ৩০ মিনিট হাঁটুন।</li><li>ওজন নিয়ন্ত্রণে রাখুন।</li><li>ধূমপান ও জর্দা-তামাক ছেড়ে দিন।</li><li>মাসে অন্তত একবার রক্তচাপ মাপুন।</li></ul><h2>দ্রুত হাসপাতালে যাবেন যদি</h2><ul><li>প্রচণ্ড মাথাব্যথা বা চোখে ঝাপসা দেখেন</li><li>বুকে ব্যথা বা শ্বাসকষ্ট হয়</li><li>মুখ বেঁকে যায়, হাত-পা অবশ হয় বা কথা জড়িয়ে যায়</li></ul>'],
            ['title' => 'মায়ের বুকের দুধ খাওয়ানো', 'title_en' => 'Breastfeeding', 'summary' => 'জন্মের পর প্রথম ছয় মাস শুধু বুকের দুধই শিশুর সবচেয়ে ভালো খাবার।', 'body' => '<h2>কেন বুকের দুধ</h2><ul><li>শিশুর প্রয়োজনীয় সব পুষ্টি ও পানি থাকে।</li><li>ডায়রিয়া ও নিউমোনিয়া থেকে রক্ষা করে।</li><li>মা ও শিশুর বন্ধন দৃঢ় করে।</li></ul><h2>নিয়ম</h2><ul><li>জন্মের এক ঘণ্টার মধ্যে বুকের দুধ দিন। প্রথম হলুদ দুধ (শালদুধ) অবশ্যই খাওয়াবেন।</li><li>প্রথম ছয় মাস শুধু বুকের দুধ দিন; পানি, মধু বা অন্য খাবার নয়।</li><li>দিনে-রাতে শিশু যতবার চায় ততবার খাওয়ান, সাধারণত ৮ থেকে ১২ বার।</li><li>এক স্তন খালি হলে অন্যটি দিন।</li><li>ছয় মাস পর বুকের দুধের পাশাপাশি ঘরে তৈরি নরম খাবার শুরু করুন এবং দুই বছর পর্যন্ত বুকের দুধ চালিয়ে যান।</li></ul><h2>সঠিকভাবে মুখে নেওয়া</h2><ul><li>শিশুর মুখ বড় করে খোলা থাকবে।</li><li>বোঁটার চারপাশের কালো অংশের বেশিরভাগ শিশুর মুখে থাকবে।</li><li>শিশুর থুতনি স্তন ছুঁয়ে থাকবে।</li></ul><p>স্তনে ব্যথা, ফাটল বা শিশু ঠিকমতো না খেলে স্বাস্থ্যকর্মীর পরামর্শ নিন।</p>'],
            ['title' => 'খাবার স্যালাইন (ওআরএস) বানানো ও খাওয়ানো', 'title_en' => 'ORS use', 'summary' => 'ডায়রিয়া হলে পানিশূন্যতা ঠেকাতে সঠিক নিয়মে ওআরএস বানান ও খাওয়ান।', 'body' => '<h2>কীভাবে বানাবেন</h2><ol><li>হাত সাবান দিয়ে ধুয়ে নিন।</li><li>পরিষ্কার পাত্রে আধা লিটার (৫০০ মিলি) বিশুদ্ধ খাবার পানি নিন।</li><li>এক প্যাকেট ওআরএস পুরোটা পানিতে ঢালুন।</li><li>ভালো করে নেড়ে মিশিয়ে নিন।</li></ol><p>প্যাকেটের গায়ে লেখা পানির পরিমাণই মেনে চলুন। কম পানিতে বানাবেন না। বানানো স্যালাইন ১২ ঘণ্টা পর ফেলে দিন।</p><h2>কতটুকু খাওয়াবেন</h2><ul><li>প্রতিবার পাতলা পায়খানার পর: ২ বছরের কম বয়সী শিশুকে ৫০ থেকে ১০০ মিলি</li><li>২ থেকে ১০ বছরের শিশুকে ১০০ থেকে ২০০ মিলি</li><li>বড়রা যতটুকু খেতে পারে</li></ul><p>চামচ দিয়ে ধীরে ধীরে খাওয়ান। বমি হলে ১০ মিনিট অপেক্ষা করে আবার ধীরে খাওয়ান। বুকের দুধ ও স্বাভাবিক খাবার চালিয়ে যান। শিশুকে ডাক্তারের পরামর্শমতো জিংক ট্যাবলেট দিন।</p><h2>দ্রুত হাসপাতালে নিন যদি</h2><ul><li>শিশু খুব নিস্তেজ বা অজ্ঞান হয়ে যায়</li><li>কিছুই খেতে পারে না বা বারবার বমি করে</li><li>পায়খানার সঙ্গে রক্ত যায়</li><li>চোখ বসে যায় বা প্রস্রাব কমে যায়</li></ul>'],
            ['title' => 'ক্ষতের যত্ন', 'title_en' => 'Wound care', 'summary' => 'বাড়িতে ক্ষত পরিষ্কার ও শুকনো রাখার সহজ নিয়ম এবং কখন ডাক্তারের কাছে যাবেন।', 'body' => '<h2>প্রতিদিনের যত্ন</h2><ul><li>ক্ষত ধরার আগে ও পরে সাবান দিয়ে হাত ধুয়ে নিন।</li><li>ক্ষত পরিষ্কার ও শুকনো রাখুন।</li><li>ড্রেসিং ভিজে বা নোংরা হলে পরামর্শ অনুযায়ী বদলে দিন।</li><li>ক্ষতে ঘরোয়া জিনিস যেমন হলুদ, চুন, গোবর বা টুথপেস্ট লাগাবেন না।</li><li>সেলাই থাকলে নির্ধারিত দিনে কাটাতে আসুন।</li></ul><h2>ভালো খাবার</h2><p>ক্ষত দ্রুত শুকাতে মাছ, ডিম, ডাল, দুধ, শাকসবজি ও ফল খান এবং পর্যাপ্ত পানি পান করুন। ডায়াবেটিস থাকলে শর্করা নিয়ন্ত্রণে রাখুন।</p><h2>দ্রুত ডাক্তারকে জানান যদি</h2><ul><li>ক্ষত বেশি লাল, গরম বা ফুলে যায়</li><li>পুঁজ বা দুর্গন্ধ বের হয়</li><li>জ্বর আসে</li><li>ব্যথা দিন দিন বাড়ে</li><li>সেলাই খুলে যায়</li></ul>'],
        ];
    }
}
