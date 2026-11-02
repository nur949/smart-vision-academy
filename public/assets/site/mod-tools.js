/*
 * Study Tools: clinical calculators. Everything runs in the browser; nothing is sent anywhere.
 * Forms are rendered server-side (ClinicalToolForms.php); each [data-k] input feeds the
 * calculator registered under the page's data-tool slug in CALC below.
 * Alpine CSP build: templates only read properties, so all logic lives here.
 */
(function () {
  'use strict';

  var BN = (document.documentElement.lang || '').indexOf('bn') === 0;
  var DAY = 864e5;

  function t(en, bn) { return BN ? bn : en; }
  function f(x, d) {
    return Number(x).toLocaleString(BN ? 'bn-BD' : 'en-US', { maximumFractionDigits: d === undefined ? 1 : d, minimumFractionDigits: 0 });
  }
  function ascii(s) {
    return String(s).replace(/[০-৯]/g, function (c) { return '০১২৩৪৫৬৭৮৯'.indexOf(c); }).replace(/,/g, '').trim();
  }
  function today() { var n = new Date(); return Math.floor(Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()) / DAY); }
  function day(n) {
    return new Date(n * DAY).toLocaleDateString(BN ? 'bn-BD' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric', weekday: 'short', timeZone: 'UTC' });
  }
  function weeks(d) { return t(f(Math.floor(d / 7), 0) + ' weeks ' + f(d % 7, 0) + ' days', f(Math.floor(d / 7), 0) + ' সপ্তাহ ' + f(d % 7, 0) + ' দিন'); }
  function trimester(d) {
    if (d < 98) return t('First trimester', 'প্রথম ট্রাইমেস্টার');
    if (d < 196) return t('Second trimester', 'দ্বিতীয় ট্রাইমেস্টার');
    return t('Third trimester', 'তৃতীয় ট্রাইমেস্টার');
  }
  function mass(mg) {
    if (mg >= 1000) return f(mg / 1000, 3) + ' g';
    if (mg < 1) return f(mg * 1000, 2) + ' mcg';
    return f(mg, 2) + ' mg';
  }
  function R(value, unit, label, band, lines) {
    return { value: value, unit: unit || '', label: label || '', band: band || 'info', lines: lines || [] };
  }
  function L(text, cls) { return { t: text, c: cls || '' }; }

  var MASS = { g: 1000, mg: 1, mcg: 0.001 };
  var SALTS = {
    k: [39.10, 1], na: [22.99, 1], cl: [35.45, 1], ca: [40.08, 2], mg: [24.31, 2], hco3: [61.02, 1],
    kcl: [74.55, 1], nacl: [58.44, 1], nahco3: [84.01, 1]
  };

  var CALC = {
    'drug-dosage-calculator': function (v) {
      var doseMg, perDay = null, lines = [];
      if (v.mode === 'weight') {
        var weightDose = v.weight * v.perkg * MASS[v.perkg_unit];
        lines.push(L(t('Weight-based dose: ', 'ওজন অনুযায়ী ডোজ: ') + f(v.weight, 2) + ' kg × ' + f(v.perkg, 3) + ' ' + v.perkg_unit + '/kg = ' + mass(weightDose)));
        if (v.basis === 'day') {
          perDay = weightDose;
          doseMg = weightDose / Number(v.freq);
          lines.push(L(t('Daily total ', 'দৈনিক মোট ') + mass(perDay) + t(', divided into ', ', ভাগ ') + f(v.freq, 0) + t(' doses', ' ডোজে')));
        } else {
          doseMg = weightDose;
        }
      } else {
        doseMg = v.ordered * MASS[v.ordered_unit];
      }
      var stockMg = v.strength * MASS[v.strength_unit];
      lines.unshift(L(t('Dose per administration: ', 'প্রতিবার দেওয়ার ডোজ: ') + mass(doseMg), 'strong'));
      if (v.form === 'liquid') {
        var ml = doseMg / stockMg * v.per_ml;
        lines.push(L('(' + mass(doseMg) + ' ÷ ' + mass(stockMg) + ') × ' + f(v.per_ml, 2) + ' ml = ' + f(ml, 2) + ' ml'));
        var mlBand = ml > 20 ? 'warn' : 'ok';
        if (ml > 20) lines.push(L(t('That is a large volume for one dose. Recheck the order and the stock strength.', 'এক ডোজে এত বেশি পরিমাণ অস্বাভাবিক। অর্ডার ও স্টকের শক্তি আবার মিলিয়ে নাও।'), 'warn'));
        return R(f(ml, 2), 'ml', t('Volume to give each time', 'প্রতিবার যতটুকু দেবে'), mlBand, lines);
      }
      var tabs = doseMg / stockMg;
      lines.push(L(mass(doseMg) + ' ÷ ' + mass(stockMg) + ' = ' + f(tabs, 2) + t(' tablet(s)', ' ট্যাবলেট')));
      var bandT = 'ok';
      if (Math.abs(tabs * 2 - Math.round(tabs * 2)) > 0.02) {
        bandT = 'warn';
        lines.push(L(t('Not a whole or half tablet. Ask the prescriber or pharmacist about another strength or a liquid form.', 'পুরো বা অর্ধেক ট্যাবলেট হচ্ছে না। অন্য শক্তির ট্যাবলেট বা সিরাপের জন্য ডাক্তার বা ফার্মাসিস্টকে জিজ্ঞেস করো।'), 'warn'));
      }
      if (tabs > 4) {
        bandT = 'warn';
        lines.push(L(t('More than 4 tablets for one dose is unusual. Recheck the order and the units.', 'এক ডোজে ৪টির বেশি ট্যাবলেট অস্বাভাবিক। অর্ডার ও ইউনিট আবার মিলিয়ে নাও।'), 'warn'));
      }
      return R(f(tabs, 2), t('tablet(s)', 'ট্যাবলেট'), t('Tablets to give each time', 'প্রতিবার যত ট্যাবলেট দেবে'), bandT, lines);
    },

    'iv-drip-rate-calculator': function (v) {
      var minutes = v.hours * 60 + (v.minutes || 0);
      if (minutes <= 0) return { error: t('Time must be more than zero.', 'সময় শূন্যের বেশি হতে হবে।') };
      var df = Number(v.df), gtt = v.volume * df / minutes, mlhr = v.volume / (minutes / 60);
      var lines = [
        L(t('Pump rate: ', 'পাম্পের রেট: ') + f(mlhr, 1) + ' ml/hr', 'strong'),
        L(t('About ', 'প্রতি ১৫ সেকেন্ডে প্রায় ') + f(gtt / 4, 0) + t(' drops in 15 seconds', ' ফোঁটা')),
        L(t('One drop every ', 'প্রতি ') + f(60 / gtt, 1) + t(' seconds', ' সেকেন্ডে একটি ফোঁটা')),
        L('(' + f(v.volume, 0) + ' ml × ' + f(df, 0) + ') ÷ ' + f(minutes, 0) + ' min = ' + f(gtt, 1))
      ];
      var b = 'ok';
      if (gtt > 120) {
        b = 'warn';
        lines.push(L(t('Too fast to count by eye. Use an infusion pump or a larger drop factor set.', 'চোখে গোনার জন্য খুব দ্রুত। ইনফিউশন পাম্প ব্যবহার করো।'), 'warn'));
      }
      return R(f(Math.round(gtt), 0), t('drops/min', 'ফোঁটা/মিনিট'), t('Drip rate', 'ড্রিপ রেট'), b, lines);
    },

    'bmi-calculator': function (v) {
      var cm = v.hunit === 'cm' ? v.height : (v.ft * 12 + (v.inch || 0)) * 2.54;
      if (cm < 50 || cm > 250) return { error: t('That height looks wrong. Check feet and inches.', 'উচ্চতা ঠিক মনে হচ্ছে না। ফুট ও ইঞ্চি আবার দেখো।') };
      var m2 = Math.pow(cm / 100, 2), bmi = v.weight / m2, label, b, note;
      if (bmi < 18.5) { label = t('Underweight', 'ওজন কম'); b = 'warn'; note = t('Weight is low for this height. Look at diet, illness and recent weight loss.', 'উচ্চতার তুলনায় ওজন কম। খাদ্যাভ্যাস, অসুখ ও সাম্প্রতিক ওজন কমা দেখো।'); }
      else if (bmi < 23) { label = t('Normal weight (Asian cut-off)', 'স্বাভাবিক ওজন (এশিয়ান মানদণ্ড)'); b = 'ok'; note = t('Healthy range. Keep the current weight.', 'ওজন সুস্থ সীমায় আছে। এই ওজন ধরে রাখো।'); }
      else if (bmi < 25) { label = t('Overweight, at risk (Asian cut-off)', 'অতিরিক্ত ওজন, ঝুঁকিতে (এশিয়ান মানদণ্ড)'); b = 'warn'; note = t('Higher risk of diabetes and high blood pressure for South Asians. Advise diet and activity.', 'দক্ষিণ এশীয়দের এই সীমায় ডায়াবেটিস ও উচ্চ রক্তচাপের ঝুঁকি বেশি। খাবার ও ব্যায়ামের পরামর্শ দাও।'); }
      else if (bmi < 30) { label = t('Obese class I (Asian cut-off)', 'স্থূলতা, প্রথম স্তর (এশিয়ান মানদণ্ড)'); b = 'bad'; note = t('Obese by Asian cut-offs. Screen blood pressure, blood sugar and lipids.', 'এশিয়ান মানদণ্ডে স্থূলতা। রক্তচাপ, ব্লাড সুগার ও লিপিড পরীক্ষা করো।'); }
      else { label = t('Obese class II (Asian cut-off)', 'স্থূলতা, দ্বিতীয় স্তর (এশিয়ান মানদণ্ড)'); b = 'bad'; note = t('High health risk. Refer for weight management.', 'স্বাস্থ্যঝুঁকি বেশি। ওজন নিয়ন্ত্রণের জন্য রেফার করো।'); }
      var who = bmi < 18.5 ? t('Underweight', 'ওজন কম') : bmi < 25 ? t('Normal', 'স্বাভাবিক') : bmi < 30 ? t('Overweight', 'অতিরিক্ত ওজন') : t('Obese', 'স্থূলতা');
      return R(f(bmi, 1), 'kg/m²', label, b, [
        L(note, 'strong'),
        L(t('WHO international class: ', 'WHO আন্তর্জাতিক শ্রেণি: ') + who),
        L(t('Healthy weight for ', 'উচ্চতা ') + f(cm, 1) + t(' cm (BMI 18.5 to 22.9): ', ' সেমি হলে সুস্থ ওজন (BMI ১৮.৫ থেকে ২২.৯): ') + f(18.5 * m2, 1) + t(' to ', ' থেকে ') + f(22.9 * m2, 1) + ' kg'),
        L(t('Not for children, pregnant women or patients with oedema.', 'শিশু, গর্ভবতী বা ইডিমা আছে এমন রোগীর জন্য প্রযোজ্য নয়।'))
      ]);
    },

    'bsa-calculator': function (v) {
      var bsa = Math.sqrt(v.height * v.weight / 3600);
      return R(f(bsa, 2), 'm²', t('Body surface area (Mosteller)', 'বডি সারফেস এরিয়া (মস্টেলার)'), 'info', [
        L('√(' + f(v.height, 1) + ' × ' + f(v.weight, 1) + ' ÷ 3600) = ' + f(bsa, 2) + ' m²'),
        L(t('An average adult is about 1.7 m², a newborn about 0.25 m².', 'গড় প্রাপ্তবয়স্কের প্রায় ১.৭ m², নবজাতকের প্রায় ০.২৫ m²।'))
      ]);
    },

    'ideal-body-weight-calculator': function (v) {
      var inches = v.height / 2.54, base = v.sex === 'female' ? 45.5 : 50, ibw = base + 2.3 * (inches - 60);
      if (ibw <= 0) return { error: t('Height is too short for the Devine formula.', 'ডেভাইন সূত্রের জন্য উচ্চতা খুব কম।') };
      var lines = [L(f(base, 1) + ' + 2.3 × (' + f(inches, 1) + ' in − 60) = ' + f(ibw, 1) + ' kg')], b = 'info';
      if (inches < 60) { b = 'warn'; lines.push(L(t('The formula is not validated below 152 cm (5 feet). Use with care.', '১৫২ সেমি (৫ ফুট) এর কম উচ্চতায় সূত্রটি যাচাই করা নয়। সাবধানে ব্যবহার করো।'), 'warn')); }
      if (v.actual) {
        var pct = v.actual / ibw * 100;
        lines.push(L(t('Actual weight is ', 'আসল ওজন আদর্শ ওজনের ') + f(pct, 0) + t('% of ideal', '%')));
        if (pct > 120) {
          var adj = ibw + 0.4 * (v.actual - ibw);
          lines.push(L(t('Adjusted body weight: ', 'অ্যাডজাস্টেড ওজন: ') + f(adj, 1) + ' kg', 'strong'));
        } else if (v.actual < ibw) {
          lines.push(L(t('Actual weight is below ideal. Most protocols then use the actual weight.', 'আসল ওজন আদর্শের কম। তখন বেশিরভাগ প্রোটোকলে আসল ওজনই ব্যবহার হয়।')));
        }
      }
      return R(f(ibw, 1), 'kg', t('Ideal body weight (Devine)', 'আদর্শ ওজন (ডেভাইন)'), b, lines);
    },

    'pediatric-dose-calculator': function (v) {
      var dose, line;
      if (v.method === 'clark') {
        var lb = v.weight * 2.2046;
        dose = lb / 150 * v.adult;
        line = '(' + f(lb, 1) + ' lb ÷ 150) × ' + f(v.adult, 2) + ' mg';
      } else if (v.method === 'young') {
        dose = v.age_y / (v.age_y + 12) * v.adult;
        line = '(' + f(v.age_y, 1) + ' ÷ (' + f(v.age_y, 1) + ' + 12)) × ' + f(v.adult, 2) + ' mg';
      } else {
        dose = v.age_m / 150 * v.adult;
        line = '(' + f(v.age_m, 1) + ' ÷ 150) × ' + f(v.adult, 2) + ' mg';
      }
      return R(f(dose, 2), 'mg', t('Estimated child dose', 'শিশুর আনুমানিক ডোজ'), 'info', [
        L(line + ' = ' + f(dose, 2) + ' mg'),
        L(t('These rules only estimate. If the drug has a mg/kg dose, use that instead.', 'এই নিয়মগুলো শুধু আনুমানিক। ওষুধের mg/kg ডোজ জানা থাকলে সেটাই ব্যবহার করো।'), 'warn')
      ]);
    },

    'fluid-requirement-calculator': function (v) {
      var w = v.weight;
      if (v.mode === 'parkland') {
        var total = 4 * w * v.tbsa, half = total / 2;
        var lines = [
          L(t('First 8 hours: ', 'প্রথম ৮ ঘণ্টা: ') + f(half, 0) + ' ml = ' + f(half / 8, 0) + ' ml/hr', 'strong'),
          L(t('Next 16 hours: ', 'পরের ১৬ ঘণ্টা: ') + f(half, 0) + ' ml = ' + f(half / 16, 0) + ' ml/hr', 'strong'),
          L('4 × ' + f(w, 1) + ' kg × ' + f(v.tbsa, 0) + '% = ' + f(total, 0) + ' ml'),
          L(t('Count the 8 hours from the time of the burn. Adjust to urine output.', 'পোড়ার সময় থেকে ৮ ঘণ্টা গুনবে। প্রস্রাবের পরিমাণ দেখে রেট ঠিক করা হয়।'))
        ];
        if (v.tbsa < 10) lines.push(L(t('Formal fluid resuscitation is usually for 20% or more in adults and 10% or more in children.', 'সাধারণত প্রাপ্তবয়স্কে ২০% বা বেশি এবং শিশুতে ১০% বা বেশি পুড়লে এই ফ্লুইড লাগে।'), 'warn'));
        return R(f(total, 0), t('ml in 24 hours', 'ml, ২৪ ঘণ্টায়'), t("Ringer's lactate, Parkland formula", 'রিঙ্গার্স ল্যাকটেট, পার্কল্যান্ড সূত্র'), v.tbsa >= 20 ? 'bad' : 'warn', lines);
      }
      var daily = w <= 10 ? 100 * w : w <= 20 ? 1000 + 50 * (w - 10) : 1500 + 20 * (w - 20);
      var hourly = w <= 10 ? 4 * w : w <= 20 ? 40 + 2 * (w - 10) : 60 + (w - 20);
      var out = [
        L(t('Hourly rate (4-2-1 rule): ', 'ঘণ্টায় (৪-২-১ নিয়ম): ') + f(hourly, 0) + ' ml/hr', 'strong'),
        L(t('Daily ÷ 24 = ', 'দৈনিক ÷ ২৪ = ') + f(daily / 24, 1) + ' ml/hr')
      ];
      if (w > 40) out.push(L(t('For adults NICE suggests 25 to 30 ml/kg/day: ', 'প্রাপ্তবয়স্কে NICE অনুযায়ী ২৫ থেকে ৩০ ml/kg/দিন: ') + f(25 * w, 0) + t(' to ', ' থেকে ') + f(30 * w, 0) + ' ml'));
      out.push(L(t('Reduce in heart failure, kidney failure and raised intracranial pressure.', 'হার্ট ফেইলিউর, কিডনি ফেইলিউর ও মস্তিষ্কে চাপ বাড়লে কম দিতে হয়।')));
      return R(f(daily, 0), t('ml per day', 'ml, প্রতিদিন'), t('Maintenance fluid (Holliday-Segar)', 'মেইনটেন্যান্স ফ্লুইড (হলিডে-সেগার)'), 'info', out);
    },

    'oxygen-fio2-calculator': function (v) {
      var target = L(t('Usual SpO2 target 94 to 98%, or 88 to 92% if at risk of CO2 retention.', 'সাধারণ SpO2 লক্ষ্য ৯৪ থেকে ৯৮%, CO2 জমার ঝুঁকিতে ৮৮ থেকে ৯২%।'));
      if (v.device === 'venturi') {
        var minFlow = { 24: 2, 28: 4, 31: 6, 35: 8, 40: 10, 60: 15 }[v.venturi];
        return R(f(v.venturi, 0), '% FiO2', t('Venturi mask, fixed FiO2', 'ভেঞ্চুরি মাস্ক, নির্দিষ্ট FiO2'), 'ok', [
          L(t('Set the flow to at least ', 'ফ্লো কমপক্ষে ') + f(minFlow, 0) + t(' L/min (printed on the valve).', ' L/min দাও (ভালভে লেখা থাকে)।'), 'strong'), target
        ]);
      }
      var fl = v.flow, lines = [], b = 'ok', val;
      if (v.device === 'nc') {
        val = f(Math.min(20 + 4 * fl, 44), 0);
        lines.push(L('20% + 4% × ' + f(fl, 1) + ' L/min'));
        if (fl > 6) { b = 'warn'; lines.push(L(t('Above 6 L/min a cannula dries the nose and adds little. Change to a mask.', '৬ L/min এর বেশিতে নাক শুকিয়ে যায়, লাভ কম। মাস্কে বদলাও।'), 'warn')); }
      } else if (v.device === 'mask') {
        val = fl < 6 ? '40' : fl < 7 ? '50' : '60';
        val = f(Number(val), 0);
        if (fl < 5) { b = 'bad'; lines.push(L(t('Below 5 L/min the patient rebreathes CO2. Use at least 5 L/min.', '৫ L/min এর কমে রোগী নিজের CO2 আবার টানে। কমপক্ষে ৫ L/min দাও।'), 'bad')); }
        if (fl > 10) lines.push(L(t('More than 10 L/min adds little. Consider a non-rebreather.', '১০ L/min এর বেশিতে লাভ কম। নন-রিব্রেদার মাস্ক ভাবো।')));
        lines.push(L(t('Simple mask range: about 40 to 60%', 'সাধারণ মাস্কে প্রায় ৪০ থেকে ৬০%')));
      } else {
        val = f(60, 0) + t(' to ', ' থেকে ') + f(90, 0);
        if (fl < 10) { b = 'warn'; lines.push(L(t('Use 10 to 15 L/min so the reservoir bag stays inflated.', 'রিজার্ভার ব্যাগ ফোলা রাখতে ১০ থেকে ১৫ L/min দাও।'), 'warn')); }
        lines.push(L(t('Fill the reservoir bag before putting the mask on.', 'মাস্ক পরানোর আগে রিজার্ভার ব্যাগ ভরে নাও।')));
      }
      lines.push(L(t('Low-flow devices give an estimate only. The real FiO2 changes with the breathing pattern.', 'কম প্রবাহের ডিভাইসে এটি অনুমান মাত্র; শ্বাসের ধরন অনুযায়ী আসল FiO2 বদলায়।')));
      lines.push(target);
      return R(val, '% FiO2', t('Estimated inspired oxygen', 'আনুমানিক শ্বাসের অক্সিজেন'), b, lines);
    },

    'unit-converter': function (v) {
      var x = v.val, lines = [], main;
      if (v.cat !== 'temp' && x < 0) return { error: t('Enter a positive value.', 'ধনাত্মক মান লেখো।') };
      if (v.cat === 'weight') {
        var kg = v.wfrom === 'kg' ? x : x * 0.45359237;
        main = v.wfrom === 'kg' ? R(f(kg * 2.20462, 2), 'lb') : R(f(kg, 2), 'kg');
        lines = [L(f(kg, 2) + ' kg = ' + f(kg * 2.20462, 2) + ' lb'), L(f(kg * 1000, 0) + ' g')];
      } else if (v.cat === 'temp') {
        var c = v.tfrom === 'c' ? x : (x - 32) * 5 / 9, fh = c * 9 / 5 + 32;
        main = v.tfrom === 'c' ? R(f(fh, 1), '°F') : R(f(c, 1), '°C');
        lines = [L(f(c, 1) + ' °C = ' + f(fh, 1) + ' °F')];
        if (c >= 38) lines.push(L(t('Fever (38 °C / 100.4 °F or more)', 'জ্বর (৩৮ °C / ১০০.৪ °F বা বেশি)'), 'warn'));
        if (c < 35) lines.push(L(t('Hypothermia (below 35 °C / 95 °F)', 'হাইপোথার্মিয়া (৩৫ °C / ৯৫ °F এর কম)'), 'bad'));
      } else if (v.cat === 'length') {
        var cm = x * { cm: 1, in: 2.54, ft: 30.48, m: 100 }[v.lfrom];
        main = v.lfrom === 'cm' ? R(f(cm / 2.54, 2), 'in') : R(f(cm, 1), 'cm');
        var totalIn = cm / 2.54, ft = Math.floor(totalIn / 12);
        lines = [L(f(cm, 1) + ' cm = ' + f(cm / 100, 3) + ' m'), L(f(totalIn, 2) + ' in = ' + f(ft, 0) + ' ft ' + f(totalIn - ft * 12, 1) + ' in')];
      } else {
        var mg = x * MASS[v.mfrom];
        main = v.mfrom === 'mg' ? R(f(mg * 1000, 3), 'mcg') : R(f(mg, 3), 'mg');
        lines = [L(f(mg / 1000, 6) + ' g = ' + f(mg, 3) + ' mg = ' + f(mg * 1000, 3) + ' mcg')];
      }
      main.label = t('Converted value', 'রূপান্তরিত মান');
      main.lines = lines;
      return main;
    },

    'meq-mmol-converter': function (v) {
      var mw, val;
      if (v.sub === 'custom') {
        if (Math.round(v.valence) !== v.valence) return { error: t('Valence must be a whole number.', 'ভ্যালেন্স পূর্ণ সংখ্যা হতে হবে।') };
        mw = v.mw; val = v.valence;
      } else { mw = SALTS[v.sub][0]; val = SALTS[v.sub][1]; }
      var mmol = v.from === 'mmol' ? v.amount : v.from === 'meq' ? v.amount / val : v.amount / mw;
      var out = { mmol: [f(mmol, 3), 'mmol'], meq: [f(mmol * val, 3), 'mEq'], mg: [f(mmol * mw, 2), 'mg'] };
      var show = v.from === 'mmol' ? 'meq' : 'mmol';
      return R(out[show][0], out[show][1], t('Converted amount', 'রূপান্তরিত পরিমাণ'), 'info', [
        L(out.mmol[0] + ' mmol = ' + out.meq[0] + ' mEq = ' + out.mg[0] + ' mg', 'strong'),
        L(t('Molar mass ', 'মোলার ভর ') + f(mw, 2) + t(' g/mol, valence ', ' g/mol, ভ্যালেন্স ') + f(val, 0)),
        L(t('1 g KCl contains about 13.4 mmol of potassium.', '১ g KCl এ প্রায় ১৩.৪ mmol পটাশিয়াম থাকে।'))
      ]);
    },

    'apgar-score': function (v) {
      var s = v._total, b = s >= 7 ? 'ok' : s >= 4 ? 'warn' : 'bad';
      var label = s >= 7 ? t('Reassuring', 'স্বাভাবিক, আশ্বস্তকর') : s >= 4 ? t('Moderately abnormal', 'মাঝারি অস্বাভাবিক') : t('Low: needs immediate help', 'কম: এখনই সাহায্য দরকার');
      var lines = [L('A' + f(v.appearance, 0) + ' P' + f(v.pulse, 0) + ' G' + f(v.grimace, 0) + ' A' + f(v.activity, 0) + ' R' + f(v.respiration, 0))];
      if (s < 7) lines.push(L(t('Support breathing and warmth now. Repeat the score every 5 minutes up to 20 minutes.', 'এখনই শ্বাস ও উষ্ণতা নিশ্চিত করো। ২০ মিনিট পর্যন্ত প্রতি ৫ মিনিটে আবার স্কোর করো।'), b));
      return R(f(s, 0), '/ ' + f(10, 0), label, b, lines);
    },

    'glasgow-coma-scale': function (v) {
      var s = v._total, b = s >= 13 ? 'ok' : s >= 9 ? 'warn' : 'bad';
      var label = s >= 13 ? t('Mild', 'মৃদু') : s >= 9 ? t('Moderate', 'মাঝারি') : t('Severe', 'গুরুতর');
      var lines = [L('E' + f(v.eye, 0) + ' V' + f(v.verbal, 0) + ' M' + f(v.motor, 0) + ' = ' + f(s, 0), 'strong')];
      if (s <= 8) lines.push(L(t('GCS 8 or less: the airway is at risk. Call for help now.', 'GCS ৮ বা কম: শ্বাসনালি ঝুঁকিতে। এখনই সাহায্য ডাকো।'), 'bad'));
      lines.push(L(t('A drop of 2 or more points needs urgent review.', '২ বা বেশি পয়েন্ট কমলে জরুরি রিভিউ লাগবে।')));
      return R(f(s, 0), '/ ' + f(15, 0), label, b, lines);
    },

    'braden-scale': function (v) {
      var s = v._total, label, b;
      if (s <= 9) { label = t('Very high risk', 'খুব বেশি ঝুঁকি'); b = 'bad'; }
      else if (s <= 12) { label = t('High risk', 'বেশি ঝুঁকি'); b = 'bad'; }
      else if (s <= 14) { label = t('Moderate risk', 'মাঝারি ঝুঁকি'); b = 'warn'; }
      else if (s <= 18) { label = t('Mild risk', 'অল্প ঝুঁকি'); b = 'warn'; }
      else { label = t('No risk', 'ঝুঁকি নেই'); b = 'ok'; }
      var lines = [];
      if (s <= 18) lines.push(L(t('Turn every 2 hours, keep skin clean and dry, check heels and sacrum each shift, and support nutrition.', 'প্রতি ২ ঘণ্টায় পাশ ফেরাও, ত্বক পরিষ্কার ও শুকনো রাখো, প্রতি শিফটে গোড়ালি ও কোমরের নিচ দেখো, পুষ্টি নিশ্চিত করো।'), b));
      if (s <= 12) lines.push(L(t('Use a pressure-relieving mattress if available.', 'সম্ভব হলে এয়ার বা প্রেশার রিলিভিং ম্যাট্রেস দাও।')));
      return R(f(s, 0), '/ ' + f(23, 0), label, b, lines);
    },

    'morse-fall-scale': function (v) {
      var s = v._total, b = s >= 45 ? 'bad' : s >= 25 ? 'warn' : 'ok';
      var label = s >= 45 ? t('High fall risk', 'পড়ে যাওয়ার উচ্চ ঝুঁকি') : s >= 25 ? t('Moderate fall risk', 'মাঝারি ঝুঁকি') : t('Low fall risk', 'কম ঝুঁকি');
      var lines = [L(t('Basic care for all: bed low and braked, call bell in reach, non-slip footwear, clear floor.', 'সবার জন্য: বেড নিচু ও ব্রেক করা, কল বেল হাতের কাছে, পিছলে না যাওয়া স্যান্ডেল, মেঝে পরিষ্কার।'))];
      if (s >= 25) lines.push(L(t('Add a fall-risk sign, help with toileting and check the patient more often.', 'ফল রিস্ক চিহ্ন লাগাও, বাথরুমে যেতে সাহায্য করো ও ঘন ঘন দেখো।'), b));
      return R(f(s, 0), '/ ' + f(125, 0), label, b, lines);
    },

    'wong-baker-pain-scale': function (v) {
      var s = v._total, b = s === 0 ? 'ok' : s <= 4 ? 'ok' : s <= 6 ? 'warn' : 'bad';
      var label = s === 0 ? t('No pain', 'ব্যথা নেই') : s <= 4 ? t('Mild pain', 'হালকা ব্যথা') : s <= 6 ? t('Moderate pain', 'মাঝারি ব্যথা') : t('Severe pain', 'তীব্র ব্যথা');
      var lines = [L(v._text.pain || '')];
      if (s >= 6) lines.push(L(t('Give prescribed pain relief and reassess within an hour.', 'অর্ডার অনুযায়ী ব্যথার ওষুধ দাও এবং এক ঘণ্টার মধ্যে আবার দেখো।'), b));
      return R(f(s, 0), '/ ' + f(10, 0), label, b, lines);
    },

    'rass-sedation-scale': function (v) {
      var s = Number(v.rass), b = (s <= 0 && s >= -2) ? 'ok' : (s === 1 || s === -3) ? 'warn' : 'bad';
      var label = s > 0 ? t('Agitated', 'অস্থির') : s === 0 ? t('Alert and calm', 'সজাগ ও শান্ত') : s >= -2 ? t('Light sedation', 'হালকা সিডেশন') : s >= -3 ? t('Moderate sedation', 'মাঝারি সিডেশন') : t('Deep sedation or unarousable', 'গভীর সিডেশন বা জাগানো যায় না');
      var lines = [L(v._text.rass || '')];
      if (s >= 2) lines.push(L(t('Check for pain, hypoxia, a full bladder and delirium. Keep the patient and lines safe and inform the doctor.', 'ব্যথা, অক্সিজেন কম, প্রস্রাব জমা ও ডেলিরিয়াম দেখো। রোগী ও লাইন সুরক্ষিত রাখো এবং ডাক্তারকে জানাও।'), 'bad'));
      if (s <= -4) lines.push(L(t('Deeper than most targets. Ask about reducing sedation.', 'বেশিরভাগ লক্ষ্যের চেয়ে গভীর। সিডেশন কমানোর বিষয়ে ডাক্তারকে জিজ্ঞেস করো।'), 'bad'));
      return R((s > 0 ? '+' : '') + f(s, 0), 'RASS', label, b, lines);
    },

    'ciwa-ar-calculator': function (v) {
      var s = v._total, b = s < 10 ? 'ok' : s <= 18 ? 'warn' : 'bad';
      var label = s < 10 ? t('Minimal withdrawal', 'সামান্য উইথড্রয়াল') : s <= 18 ? t('Mild to moderate withdrawal', 'মৃদু থেকে মাঝারি উইথড্রয়াল') : t('Severe withdrawal', 'তীব্র উইথড্রয়াল');
      var lines = [s < 10
        ? L(t('Usually no medicine. Reassess every 4 hours.', 'সাধারণত ওষুধ লাগে না। প্রতি ৪ ঘণ্টায় আবার দেখো।'))
        : L(t('Medicine is usually given as per protocol. Reassess every 1 to 2 hours.', 'প্রোটোকল অনুযায়ী সাধারণত ওষুধ দেওয়া হয়। প্রতি ১ থেকে ২ ঘণ্টায় আবার দেখো।'), b)];
      if (s > 18) lines.push(L(t('Risk of seizures and delirium tremens. Inform the doctor now.', 'খিঁচুনি ও ডেলিরিয়াম ট্রেমেন্সের ঝুঁকি। এখনই ডাক্তারকে জানাও।'), 'bad'));
      return R(f(s, 0), '/ ' + f(67, 0), label, b, lines);
    },

    'qsofa-score': function (v) {
      var s = v._total, b = s >= 2 ? 'bad' : s === 1 ? 'warn' : 'ok';
      var label = s >= 2 ? t('High risk', 'উচ্চ ঝুঁকি') : s === 1 ? t('Watch closely', 'কাছ থেকে নজরে রাখো') : t('Low risk', 'কম ঝুঁকি');
      var lines = [s >= 2
        ? L(t('Inform the doctor now. Look for organ dysfunction and start the sepsis pathway.', 'এখনই ডাক্তারকে জানাও। অঙ্গের কার্যক্ষমতা দেখো ও সেপসিস প্রোটোকল শুরু করো।'), 'bad')
        : L(t('A low score does not rule out sepsis. Keep checking vital signs and NEWS2.', 'স্কোর কম হলেও সেপসিস বাদ দেওয়া যায় না। ভাইটাল ও NEWS2 দেখতে থাকো।'))];
      return R(f(s, 0), '/ ' + f(3, 0), label, b, lines);
    },

    'news2-score': function (v) {
      var p = {};
      p.rr = v.rr <= 8 ? 3 : v.rr <= 11 ? 1 : v.rr <= 20 ? 0 : v.rr <= 24 ? 2 : 3;
      if (v.scale === '2') {
        if (v.spo2 <= 83) p.spo2 = 3;
        else if (v.spo2 <= 85) p.spo2 = 2;
        else if (v.spo2 <= 87) p.spo2 = 1;
        else if (v.spo2 <= 92 || v.o2 === 'air') p.spo2 = 0;
        else p.spo2 = v.spo2 <= 94 ? 1 : v.spo2 <= 96 ? 2 : 3;
      } else {
        p.spo2 = v.spo2 <= 91 ? 3 : v.spo2 <= 93 ? 2 : v.spo2 <= 95 ? 1 : 0;
      }
      p.o2 = v.o2 === 'oxygen' ? 2 : 0;
      p.sbp = v.sbp <= 90 ? 3 : v.sbp <= 100 ? 2 : v.sbp <= 110 ? 1 : v.sbp <= 219 ? 0 : 3;
      p.hr = v.hr <= 40 ? 3 : v.hr <= 50 ? 1 : v.hr <= 90 ? 0 : v.hr <= 110 ? 1 : v.hr <= 130 ? 2 : 3;
      p.avpu = v.avpu === 'a' ? 0 : 3;
      p.temp = v.temp <= 35 ? 3 : v.temp <= 36 ? 1 : v.temp <= 38 ? 0 : v.temp <= 39 ? 1 : 2;
      var s = 0, red = false;
      Object.keys(p).forEach(function (k) { s += p[k]; if (p[k] === 3) red = true; });
      var b, label;
      if (s >= 7) { b = 'bad'; label = t('High: emergency response', 'উচ্চ: জরুরি সাড়া'); }
      else if (s >= 5) { b = 'warn'; label = t('Medium: urgent review', 'মাঝারি: দ্রুত রিভিউ'); }
      else if (red) { b = 'warn'; label = t('Low-medium: one parameter scored 3', 'নিম্ন-মাঝারি: একটি প্যারামিটারে ৩'); }
      else { b = 'ok'; label = s === 0 ? t('Low: routine observations', 'কম: নিয়মিত পর্যবেক্ষণ') : t('Low: ward-based response', 'কম: ওয়ার্ডে মূল্যায়ন'); }
      var names = { rr: t('Respiration', 'শ্বাস'), spo2: 'SpO2', o2: t('Oxygen', 'অক্সিজেন'), sbp: t('Systolic BP', 'সিস্টোলিক BP'), hr: t('Pulse', 'পালস'), avpu: t('Consciousness', 'চেতনা'), temp: t('Temperature', 'তাপমাত্রা') };
      var lines = Object.keys(p).map(function (k) { return L(names[k] + ': ' + f(p[k], 0), p[k] === 3 ? 'bad' : p[k] === 2 ? 'warn' : ''); });
      return R(f(s, 0), '/ ' + f(20, 0), label, b, lines);
    },

    'shock-index-calculator': function (v) {
      var si = v.hr / v.sbp, b = si >= 1.4 ? 'bad' : si >= 0.9 ? 'warn' : 'ok';
      var label = si >= 1.4 ? t('Severely raised', 'অনেক বেশি') : si >= 0.9 ? t('Raised', 'বেশি') : t('Normal range', 'স্বাভাবিক সীমা');
      var lines = [L(f(v.hr, 0) + ' ÷ ' + f(v.sbp, 0) + ' = ' + f(si, 2))];
      if (si >= 0.9) lines.push(L(t('Look for bleeding, sepsis or dehydration and inform the doctor. In postpartum bleeding, 0.9 or more needs urgent action.', 'রক্তক্ষরণ, সেপসিস বা পানিশূন্যতা খোঁজো ও ডাক্তারকে জানাও। প্রসব-পরবর্তী রক্তক্ষরণে ০.৯ বা বেশি হলে দ্রুত ব্যবস্থা লাগে।'), b));
      return R(f(si, 2), '', label, b, lines);
    },

    'nihss-stroke-scale': function (v) {
      var s = v._total, b, label;
      if (s === 0) { b = 'ok'; label = t('No stroke symptoms', 'স্ট্রোকের লক্ষণ নেই'); }
      else if (s <= 4) { b = 'warn'; label = t('Minor stroke', 'মাইনর স্ট্রোক'); }
      else if (s <= 15) { b = 'bad'; label = t('Moderate stroke', 'মাঝারি স্ট্রোক'); }
      else if (s <= 20) { b = 'bad'; label = t('Moderate to severe stroke', 'মাঝারি থেকে গুরুতর স্ট্রোক'); }
      else { b = 'bad'; label = t('Severe stroke', 'গুরুতর স্ট্রোক'); }
      return R(f(s, 0), '/ ' + f(42, 0), label, b, [
        L(t('Note the time last known well. Keep nil by mouth until a swallow screen is done.', 'শেষ কখন সুস্থ দেখা গেছে সেই সময় লিখে রাখো। গিলতে পারার পরীক্ষা না হওয়া পর্যন্ত মুখে কিছু দেবে না।'))
      ]);
    },

    'wells-dvt-score': function (v) {
      var s = v._total, likely = s >= 2, b = s >= 3 ? 'bad' : s >= 1 ? 'warn' : 'ok';
      var tier = s <= 0 ? t('Low probability', 'কম সম্ভাবনা') : s <= 2 ? t('Moderate probability', 'মাঝারি সম্ভাবনা') : t('High probability', 'বেশি সম্ভাবনা');
      return R(f(s, 0), t('points', 'পয়েন্ট'), likely ? t('DVT likely', 'DVT সম্ভাব্য') : t('DVT unlikely', 'DVT অসম্ভাব্য'), likely ? b : 'ok', [
        L(t('Three-level model: ', 'তিন স্তরের মডেল: ') + tier),
        L(likely ? t('Usually leads to a leg ultrasound.', 'সাধারণত পায়ের আলট্রাসাউন্ড করা হয়।') : t('Usually a D-dimer test comes first.', 'সাধারণত আগে D-dimer টেস্ট করা হয়।'))
      ]);
    },

    'wells-pe-score': function (v) {
      var s = v._total, likely = s > 4, b = s > 6 ? 'bad' : s >= 2 ? 'warn' : 'ok';
      var tier = s < 2 ? t('Low probability', 'কম সম্ভাবনা') : s <= 6 ? t('Moderate probability', 'মাঝারি সম্ভাবনা') : t('High probability', 'বেশি সম্ভাবনা');
      return R(f(s, 1), t('points', 'পয়েন্ট'), likely ? t('PE likely', 'PE সম্ভাব্য') : t('PE unlikely', 'PE অসম্ভাব্য'), likely ? 'bad' : b, [
        L(t('Three-level model: ', 'তিন স্তরের মডেল: ') + tier),
        L(likely ? t('Usually leads to CT pulmonary angiography.', 'সাধারণত CT পালমোনারি অ্যাঞ্জিওগ্রাফি করা হয়।') : t('Usually a D-dimer test comes first.', 'সাধারণত আগে D-dimer টেস্ট করা হয়।')),
        L(t('Give oxygen as ordered and do not leave the patient alone.', 'অর্ডার অনুযায়ী অক্সিজেন দাও এবং রোগীকে একা রাখবে না।'))
      ]);
    },

    'cha2ds2-vasc-score': function (v) {
      var s = v._total, risk = s - Number(v.sex), b, label;
      if (risk <= 0) { b = 'ok'; label = t('Low risk: anticoagulation usually not needed', 'কম ঝুঁকি: সাধারণত রক্ত পাতলার ওষুধ লাগে না'); }
      else if (risk === 1) { b = 'warn'; label = t('Consider anticoagulation', 'রক্ত পাতলার ওষুধ বিবেচনা করা হয়'); }
      else { b = 'bad'; label = t('Anticoagulation recommended', 'রক্ত পাতলার ওষুধ দেওয়ার সুপারিশ'); }
      return R(f(s, 0), '/ ' + f(9, 0), label, b, [
        L(t('Female sex adds a point but only counts as risk together with another factor.', 'নারী হলে ১ পয়েন্ট যোগ হয়, তবে অন্য কোনো ঝুঁকি থাকলে তবেই এটি গণ্য হয়।')),
        L(t('The decision also weighs bleeding risk (HAS-BLED).', 'সিদ্ধান্তে রক্তপাতের ঝুঁকিও (HAS-BLED) দেখা হয়।'))
      ]);
    },

    'curb-65-score': function (v) {
      var s = v._total, b = s <= 1 ? 'ok' : s === 2 ? 'warn' : 'bad';
      var label = s <= 1 ? t('Low severity', 'কম তীব্রতা') : s === 2 ? t('Moderate severity', 'মাঝারি তীব্রতা') : t('High severity', 'বেশি তীব্রতা');
      var plan = s <= 1 ? t('Often treated at home if otherwise well.', 'অন্যথায় ভালো থাকলে প্রায়ই বাড়িতে চিকিৎসা হয়।')
        : s === 2 ? t('Consider hospital admission or close follow-up.', 'হাসপাতালে ভর্তি বা নিবিড় ফলো-আপ বিবেচনা করা হয়।')
        : t('Admit to hospital. Consider ICU at 4 or 5.', 'হাসপাতালে ভর্তি। ৪ বা ৫ হলে আইসিইউ বিবেচনা।');
      return R(f(s, 0), '/ ' + f(5, 0), label, b, [L(plan, b)]);
    },

    'creatinine-clearance-calculator': function (v) {
      var scr = v.scr_unit === 'umol' ? v.scr / 88.4 : v.scr;
      if (v.scr_unit === 'mgdl' && v.scr > 25) return { error: t('That looks like µmol/L. Change the unit.', 'এটি µmol/L মনে হচ্ছে। ইউনিট বদলাও।') };
      if (v.scr_unit === 'umol' && v.scr < 10) return { error: t('That looks like mg/dL. Change the unit.', 'এটি mg/dL মনে হচ্ছে। ইউনিট বদলাও।') };
      var cc = (140 - v.age) * v.weight / (72 * scr) * (v.sex === 'female' ? 0.85 : 1);
      var b = cc >= 60 ? 'ok' : cc >= 30 ? 'warn' : 'bad';
      var label = cc >= 60 ? t('Most drugs at the usual dose', 'বেশিরভাগ ওষুধ সাধারণ ডোজে') : cc >= 30 ? t('Some drugs need a lower dose', 'কিছু ওষুধের ডোজ কমাতে হয়') : t('Many drugs need dose changes', 'অনেক ওষুধের ডোজ বদলাতে হয়');
      return R(f(cc, 0), 'ml/min', label, b, [
        L(t('Creatinine used: ', 'ব্যবহৃত ক্রিয়েটিনিন: ') + f(scr, 2) + ' mg/dL'),
        L('(140 − ' + f(v.age, 0) + ') × ' + f(v.weight, 1) + ' ÷ (72 × ' + f(scr, 2) + ')' + (v.sex === 'female' ? ' × 0.85' : '')),
        L(t('Check the drug leaflet or formulary for the exact dose band.', 'সঠিক ডোজের জন্য ওষুধের লিফলেট বা ফর্মুলারি দেখো।'))
      ]);
    },

    'egfr-calculator': function (v) {
      var scr = v.scr_unit === 'umol' ? v.scr / 88.4 : v.scr;
      if (v.scr_unit === 'mgdl' && v.scr > 25) return { error: t('That looks like µmol/L. Change the unit.', 'এটি µmol/L মনে হচ্ছে। ইউনিট বদলাও।') };
      if (v.scr_unit === 'umol' && v.scr < 10) return { error: t('That looks like mg/dL. Change the unit.', 'এটি mg/dL মনে হচ্ছে। ইউনিট বদলাও।') };
      var female = v.sex === 'female', k = female ? 0.7 : 0.9, a = female ? -0.241 : -0.302, r = scr / k;
      var egfr = 142 * Math.pow(Math.min(r, 1), a) * Math.pow(Math.max(r, 1), -1.2) * Math.pow(0.9938, v.age) * (female ? 1.012 : 1);
      var stage, b;
      if (egfr >= 90) { stage = t('G1: normal or high', 'G1: স্বাভাবিক বা বেশি'); b = 'ok'; }
      else if (egfr >= 60) { stage = t('G2: mildly decreased', 'G2: সামান্য কম'); b = 'ok'; }
      else if (egfr >= 45) { stage = t('G3a: mildly to moderately decreased', 'G3a: সামান্য থেকে মাঝারি কম'); b = 'warn'; }
      else if (egfr >= 30) { stage = t('G3b: moderately to severely decreased', 'G3b: মাঝারি থেকে অনেক কম'); b = 'warn'; }
      else if (egfr >= 15) { stage = t('G4: severely decreased', 'G4: অনেক কম'); b = 'bad'; }
      else { stage = t('G5: kidney failure', 'G5: কিডনি ফেইলিউর'); b = 'bad'; }
      return R(f(egfr, 0), 'ml/min/1.73 m²', stage, b, [
        L(t('Creatinine used: ', 'ব্যবহৃত ক্রিয়েটিনিন: ') + f(scr, 2) + ' mg/dL'),
        L(t('CKD needs the low value for more than 3 months, or other signs of kidney damage.', 'CKD বলতে ৩ মাসের বেশি এই মান কম থাকা বা কিডনি ক্ষতির অন্য লক্ষণ লাগে।'))
      ]);
    },

    'map-calculator': function (v) {
      if (v.dbp >= v.sbp) return { error: t('Diastolic must be lower than systolic.', 'ডায়াস্টোলিক সিস্টোলিকের চেয়ে কম হতে হবে।') };
      var map = v.dbp + (v.sbp - v.dbp) / 3, b, label;
      if (map < 65) { b = 'bad'; label = t('Low: organs may be underperfused', 'কম: অঙ্গে রক্ত কম যেতে পারে'); }
      else if (map < 70) { b = 'warn'; label = t('Borderline low', 'সীমার কাছাকাছি কম'); }
      else if (map <= 100) { b = 'ok'; label = t('Normal range', 'স্বাভাবিক সীমা'); }
      else { b = 'warn'; label = t('High', 'বেশি'); }
      return R(f(map, 0), 'mmHg', label, b, [
        L(f(v.dbp, 0) + ' + (' + f(v.sbp, 0) + ' − ' + f(v.dbp, 0) + ') ÷ 3 = ' + f(map, 1)),
        L(t('Pulse pressure: ', 'পালস প্রেশার: ') + f(v.sbp - v.dbp, 0) + ' mmHg')
      ]);
    },

    'anion-gap-calculator': function (v) {
      var ag = v.na - (v.cl + v.hco3), lines = [L(f(v.na, 0) + ' − (' + f(v.cl, 0) + ' + ' + f(v.hco3, 0) + ') = ' + f(ag, 1))], use = ag;
      if (v.k) lines.push(L(t('With potassium: ', 'পটাশিয়ামসহ: ') + f(ag + v.k, 1) + t(' (usual 12 to 16)', ' (স্বাভাবিক ১২ থেকে ১৬)')));
      if (v.alb) {
        var alb = v.alb > 10 ? v.alb / 10 : v.alb;
        if (v.alb > 10) lines.push(L(t('Albumin read as g/L and converted: ', 'অ্যালবুমিন g/L ধরে রূপান্তর: ') + f(alb, 1) + ' g/dL'));
        use = ag + 2.5 * (4 - alb);
        lines.push(L(t('Albumin corrected: ', 'অ্যালবুমিন সংশোধিত: ') + f(use, 1), 'strong'));
      }
      var b, label;
      if (use > 20) { b = 'bad'; label = t('High anion gap', 'অ্যানায়ন গ্যাপ বেশি'); lines.push(L(t('Think of ketoacidosis, lactic acidosis, kidney failure or poisoning.', 'কিটোঅ্যাসিডোসিস, ল্যাকটিক অ্যাসিডোসিস, কিডনি ফেইলিউর বা বিষক্রিয়ার কথা ভাবো।'), 'bad')); }
      else if (use > 12) { b = 'warn'; label = t('Raised anion gap', 'অ্যানায়ন গ্যাপ বাড়তি'); }
      else if (use < 4) { b = 'warn'; label = t('Low anion gap', 'অ্যানায়ন গ্যাপ কম'); lines.push(L(t('Often low albumin or a lab error.', 'প্রায়ই অ্যালবুমিন কম বা ল্যাবের ভুল।'))); }
      else { b = 'ok'; label = t('Normal anion gap', 'স্বাভাবিক অ্যানায়ন গ্যাপ'); }
      return R(f(use, 1), 'mmol/L', label, b, lines);
    },

    'insulin-dose-calculator': function (v) {
      var tdd = v.weight * Number(v.factor), mmol = v.gunit === 'mmol';
      var isf = mmol ? 100 / tdd : 1800 / tdd, gu = mmol ? 'mmol/L' : 'mg/dL';
      var lines = [
        L(t('Basal (long-acting) once daily: ', 'বেসাল (দীর্ঘমেয়াদি), দিনে একবার: ') + f(tdd / 2, 1) + t(' units', ' ইউনিট'), 'strong'),
        L(t('Bolus (rapid-acting) before each meal: ', 'বোলাস (দ্রুত-কার্যকর), প্রতি খাবারের আগে: ') + f(tdd / 6, 1) + t(' units', ' ইউনিট'), 'strong'),
        L(t('Correction factor (1800 rule): 1 unit lowers glucose by about ', 'সংশোধন ফ্যাক্টর (১৮০০ নিয়ম): ১ ইউনিটে গ্লুকোজ প্রায় ') + f(isf, mmol ? 1 : 0) + ' ' + gu + t('', ' কমে')),
        L(t('Carb ratio (500 rule): 1 unit covers about ', 'কার্ব রেশিও (৫০০ নিয়ম): ১ ইউনিটে প্রায় ') + f(500 / tdd, 0) + t(' g carbohydrate', ' গ্রাম শর্করা'))
      ];
      if (v.current && v.target) {
        if (mmol && (v.current > 40 || v.target > 40)) return { error: t('Those values look like mg/dL. Change the glucose unit.', 'মানগুলো mg/dL মনে হচ্ছে। গ্লুকোজের ইউনিট বদলাও।') };
        if (v.current > v.target) {
          var corr = Math.round((v.current - v.target) / isf * 2) / 2;
          lines.push(L(t('Correction dose now: ', 'এখন সংশোধনী ডোজ: ') + f(corr, 1) + t(' units on top of the meal dose', ' ইউনিট, খাবারের ডোজের সাথে'), 'warn'));
        } else {
          lines.push(L(t('Glucose is at or below target, so no correction dose.', 'গ্লুকোজ লক্ষ্যের সমান বা কম, তাই সংশোধনী ডোজ লাগবে না।')));
        }
        if ((mmol && v.current < 4) || (!mmol && v.current < 70)) lines.push(L(t('Hypoglycaemia: treat it first and hold insulin. Inform the doctor.', 'হাইপোগ্লাইসেমিয়া: আগে চিকিৎসা দাও ও ইনসুলিন বন্ধ রাখো। ডাক্তারকে জানাও।'), 'bad'));
      }
      lines.push(L(t('Double-check every insulin dose with a second nurse.', 'প্রতিটি ইনসুলিন ডোজ আরেকজন নার্সের সাথে মিলিয়ে নাও।')));
      return R(f(tdd, 1), t('units/day', 'ইউনিট/দিন'), t('Total daily dose', 'মোট দৈনিক ডোজ'), 'info', lines);
    },

    'heparin-dose-calculator': function (v) {
      var acs = v.indication === 'acs', bolus = v.weight * (acs ? 60 : 80), rate = v.weight * (acs ? 12 : 18), lines = [];
      if (acs && bolus > 4000) { bolus = 4000; lines.push(L(t('Bolus capped at 4,000 units.', 'বোলাস সর্বোচ্চ ৪,০০০ ইউনিটে সীমিত।'))); }
      if (acs && rate > 1000) { rate = 1000; lines.push(L(t('Infusion capped at 1,000 units/hr.', 'ইনফিউশন সর্বোচ্চ ১,০০০ ইউনিট/ঘণ্টায় সীমিত।'))); }
      var bolusR = Math.round(bolus / 100) * 100;
      lines.unshift(
        L(t('Bolus: ', 'বোলাস: ') + f(bolusR, 0) + t(' units (', ' ইউনিট (') + f(bolusR / v.conc, 1) + ' ml)', 'strong'),
        L(t('Infusion: ', 'ইনফিউশন: ') + f(rate, 0) + t(' units/hr', ' ইউনিট/ঘণ্টা'), 'strong')
      );
      lines.push(L(t('High-alert medicine: independent double check before starting.', 'উচ্চ ঝুঁকির ওষুধ: শুরু করার আগে আলাদাভাবে দুইজন মিলিয়ে নাও।'), 'warn'));
      return R(f(rate / v.conc, 1), 'ml/hr', t('Pump rate', 'পাম্পের রেট'), 'info', lines);
    },

    'burn-percentage-calculator': function (v) {
      var child = v.age === 'child', s = 0;
      Object.keys(v).forEach(function (k) {
        if (k.indexOf('r_') === 0 && k.slice(-4) !== '_alt') s += child ? v[k + '_alt'] : v[k];
      });
      if (s === 0) return null;
      var big = child ? 10 : 20, b = s >= big ? 'bad' : s >= big / 2 ? 'warn' : 'ok';
      var label = s >= big ? t('Major burn: IV fluid resuscitation usually needed', 'বড় পোড়া: সাধারণত শিরায় ফ্লুইড লাগে') : t('Smaller burn: oral fluids may be enough if drinking well', 'ছোট পোড়া: ভালোভাবে খেতে পারলে মুখে পানি যথেষ্ট হতে পারে');
      var lines = [L(child ? t('Child chart used', 'শিশুর চার্ট ব্যবহার হয়েছে') : t('Adult chart used', 'প্রাপ্তবয়স্কের চার্ট ব্যবহার হয়েছে'))];
      if (s >= big) lines.push(L(t('Refer to a burn unit and start fluids as ordered.', 'বার্ন ইউনিটে রেফার করো ও অর্ডার অনুযায়ী ফ্লুইড শুরু করো।'), 'bad'));
      lines.push(L(t('Burns of the face, hands, feet, genitals or joints need specialist care at any size.', 'মুখ, হাত, পা, যৌনাঙ্গ বা জয়েন্টে পোড়া যত ছোটই হোক বিশেষজ্ঞের চিকিৎসা লাগে।')));
      return R(f(s, 2), '% TBSA', label, b, lines);
    },

    'due-date-calculator': function (v) {
      var now = today(), cycle = v.cycle || 28;
      if (v.lmp > now) return { error: t('The LMP cannot be in the future.', 'LMP ভবিষ্যতের তারিখ হতে পারে না।') };
      if (now - v.lmp > 308) return { error: t('That LMP is more than 44 weeks ago. Check the year.', 'এই LMP ৪৪ সপ্তাহের বেশি আগের। সাল আবার দেখো।') };
      var edd = v.lmp + 280 + (cycle - 28), ga = now - v.lmp - (cycle - 28);
      var lines = [
        L(t('Gestational age today: ', 'আজ গর্ভকাল: ') + weeks(Math.max(ga, 0)) + ' (' + trimester(Math.max(ga, 0)) + ')', 'strong'),
        L(t('Term window (37 to 42 weeks): ', 'টার্মের সময় (৩৭ থেকে ৪২ সপ্তাহ): ') + day(edd - 21) + t(' to ', ' থেকে ') + day(edd + 13)),
        L(t('Likely conception around ', 'আনুমানিক গর্ভধারণ ') + day(v.lmp + 14 + (cycle - 28)))
      ];
      var left = edd - now;
      lines.push(L(left >= 0 ? f(left, 0) + t(' days to go', ' দিন বাকি') : f(-left, 0) + t(' days past the due date', ' দিন সম্ভাব্য তারিখ পার হয়েছে'), left < -7 ? 'warn' : ''));
      return R(day(edd), '', t('Expected date of delivery', 'প্রসবের সম্ভাব্য তারিখ'), left < -7 ? 'warn' : 'ok', lines);
    },

    'gestational-age-calculator': function (v) {
      var lmp = v.mode === 'edd' ? v.edd - 280 : v.lmp, on = v.on || today(), ga = on - lmp;
      if (ga < 0) return { error: t('The date is before the LMP.', 'তারিখটি LMP এর আগে।') };
      if (ga > 315) return { error: t('That is more than 45 weeks. Check the dates.', 'এটি ৪৫ সপ্তাহের বেশি। তারিখ আবার দেখো।') };
      var b = ga >= 294 ? 'bad' : ga >= 287 ? 'warn' : 'ok';
      var term = ga < 259 ? t('Preterm (under 37 weeks)', 'প্রিটার্ম (৩৭ সপ্তাহের কম)') : ga < 273 ? t('Early term (37+0 to 38+6)', 'আর্লি টার্ম (৩৭+০ থেকে ৩৮+৬)') : ga < 287 ? t('Full term (39+0 to 40+6)', 'ফুল টার্ম (৩৯+০ থেকে ৪০+৬)') : ga < 294 ? t('Late term (41+0 to 41+6)', 'লেট টার্ম (৪১+০ থেকে ৪১+৬)') : t('Post-term (42 weeks or more)', 'পোস্ট-টার্ম (৪২ সপ্তাহ বা বেশি)');
      return R(weeks(ga), '', trimester(ga), b, [
        L(f(Math.floor(ga / 7), 0) + '+' + f(ga % 7, 0) + t(' on ', ', তারিখ ') + day(on), 'strong'),
        L(t('Expected date of delivery: ', 'প্রসবের সম্ভাব্য তারিখ: ') + day(lmp + 280)),
        L(term, b === 'ok' ? '' : b)
      ]);
    },

    'pregnancy-wheel': function (v) {
      var now = today(), ga = now - v.lmp;
      if (ga < 0) return { error: t('The LMP cannot be in the future.', 'LMP ভবিষ্যতের তারিখ হতে পারে না।') };
      if (ga > 308) return { error: t('That LMP is more than 44 weeks ago. Check the year.', 'এই LMP ৪৪ সপ্তাহের বেশি আগের। সাল আবার দেখো।') };
      var marks = [
        [11, 14, t('Dating and nuchal scan window (11+0 to 13+6)', 'ডেটিং ও নিউকাল স্ক্যানের সময় (১১+০ থেকে ১৩+৬)')],
        [12, 13, t('First antenatal contact, by 12 weeks', 'প্রথম ANC, ১২ সপ্তাহের মধ্যে')],
        [14, 15, t('Second trimester begins', 'দ্বিতীয় ট্রাইমেস্টার শুরু')],
        [18, 23, t('Anomaly scan (18 to 22 weeks)', 'অ্যানোমালি স্ক্যান (১৮ থেকে ২২ সপ্তাহ)')],
        [20, 21, t('ANC contact 2. Baby movements are usually felt by now', 'দ্বিতীয় ANC। সাধারণত এখন বাচ্চার নড়াচড়া টের পাওয়া যায়')],
        [24, 29, t('Screen for gestational diabetes (24 to 28 weeks)', 'গর্ভকালীন ডায়াবেটিস পরীক্ষা (২৪ থেকে ২৮ সপ্তাহ)')],
        [26, 27, t('ANC contact 3', 'তৃতীয় ANC')],
        [28, 29, t('Third trimester begins. Anti-D if Rh negative', 'তৃতীয় ট্রাইমেস্টার শুরু। Rh নেগেটিভ হলে Anti-D')],
        [30, 31, t('ANC contact 4', 'চতুর্থ ANC')],
        [34, 35, t('ANC contact 5', 'পঞ্চম ANC')],
        [36, 37, t('ANC contact 6. Check the baby\'s position', 'ষষ্ঠ ANC। বাচ্চার অবস্থান দেখো')],
        [37, 38, t('Term begins (37+0)', 'টার্ম শুরু (৩৭+০)')],
        [38, 39, t('ANC contact 7', 'সপ্তম ANC')],
        [40, 41, t('Due date. ANC contact 8', 'সম্ভাব্য প্রসবের তারিখ। অষ্টম ANC')],
        [41, 42, t('Post-dates review. Induction is usually offered by 41 to 42 weeks', 'পোস্ট-ডেট রিভিউ। সাধারণত ৪১ থেকে ৪২ সপ্তাহে ইনডাকশন দেওয়া হয়')],
        [42, 43, t('Post-term from 42+0', '৪২+০ থেকে পোস্ট-টার্ম')]
      ];
      var lines = marks.map(function (m) {
        var from = m[0] * 7, to = m[1] * 7, cls = ga >= to ? 'done' : ga >= from ? 'now' : '';
        return L(day(v.lmp + from) + ': ' + m[2], cls);
      });
      var r = R(t('Week ', '') + f(Math.floor(ga / 7) + 1, 0) + t('', 'তম সপ্তাহ'), '', trimester(ga) + ', ' + weeks(ga) + t(' completed', ' পূর্ণ'), ga >= 294 ? 'bad' : ga >= 287 ? 'warn' : 'ok', lines);
      r.lines.unshift(L(t('Due date: ', 'সম্ভাব্য প্রসবের তারিখ: ') + day(v.lmp + 280), 'strong'));
      r.progress = Math.min(100, Math.round(ga / 280 * 100));
      return r;
    },

    'bishop-score': function (v) {
      var s = v._total, b = s >= 8 ? 'ok' : 'warn';
      var label = s >= 8 ? t('Favourable cervix', 'অনুকূল সার্ভিক্স') : s >= 6 ? t('Intermediate', 'মাঝামাঝি') : t('Unfavourable cervix', 'প্রতিকূল সার্ভিক্স');
      var plan = s >= 8 ? t('Induction with amniotomy or oxytocin is likely to succeed.', 'অ্যামনিওটমি বা অক্সিটোসিনে ইনডাকশন সফল হওয়ার সম্ভাবনা বেশি।')
        : t('Cervical ripening (misoprostol, dinoprostone or a balloon catheter) is usually needed first.', 'সাধারণত আগে সার্ভিক্স নরম করতে হয় (মিসোপ্রোস্টল, ডাইনোপ্রোস্টোন বা বেলুন ক্যাথেটার)।');
      return R(f(s, 0), '/ ' + f(13, 0), label, b, [L(plan)]);
    }
  };

  function matches(root, cond) {
    return cond.split(',').every(function (part) {
      var kv = part.split('='), k = kv[0], allowed = kv[1].split('|');
      var el = root.querySelector('[data-k="' + k + '"]:checked') || root.querySelector('select[data-k="' + k + '"]');
      return el ? allowed.indexOf(el.value) !== -1 : false;
    });
  }

  function setFieldError(root, el, msg) {
    var box = root.querySelector('[data-err="' + el.dataset.k + '"]');
    if (box) box.textContent = msg;
    el.classList.toggle('is-invalid', !!msg);
    el.setAttribute('aria-invalid', msg ? 'true' : 'false');
  }

  function rangeMsg(label, min, max) {
    return t(label + ' should be between ' + f(min, 3) + ' and ' + f(max, 3) + '.', label + ' ' + f(min, 3) + ' থেকে ' + f(max, 3) + ' এর মধ্যে হতে হবে।');
  }

  function collect(root) {
    var v = { _total: 0, _text: {} }, state = { missing: 0, invalid: 0, items: 0, answered: 0 }, groups = {};
    root.querySelectorAll('[data-when]').forEach(function (w) { w.hidden = !matches(root, w.dataset.when); });

    root.querySelectorAll('[data-k]').forEach(function (el) {
      var wrap = el.closest('[data-when]');
      if (wrap && wrap.hidden) { if ('num' in el.dataset || 'date' in el.dataset) setFieldError(root, el, ''); return; }
      var k = el.dataset.k, isScore = 'score' in el.dataset;

      if (el.type === 'radio') {
        if (isScore && !(k in groups)) groups[k] = false;
        if (el.checked) {
          v[k] = el.value;
          if (isScore) { groups[k] = true; v._total += parseFloat(el.value); v._text[k] = el.dataset.text || ''; }
        }
        return;
      }
      if (el.type === 'checkbox') {
        var pts = el.checked ? parseFloat(el.value) : 0;
        v[k] = pts;
        if (el.dataset.alt) v[k + '_alt'] = el.checked ? parseFloat(el.dataset.alt) : 0;
        else v._total += pts;
        return;
      }
      if (isScore) {
        groups[k] = el.value !== '';
        if (el.value !== '') { v[k] = el.value; v._total += parseFloat(el.value); }
        return;
      }
      if ('num' in el.dataset) {
        var raw = ascii(el.value), msg = '';
        v[k] = null;
        if (raw === '') { if ('req' in el.dataset) state.missing++; }
        else if (!/^-?(\d+\.?\d*|\.\d+)$/.test(raw)) { msg = t('Enter a number, for example 12.5', 'সংখ্যা লেখো, যেমন ১২.৫'); }
        else {
          var n = parseFloat(raw), min = parseFloat(el.dataset.min), max = parseFloat(el.dataset.max);
          if (n < min || n > max) msg = rangeMsg(el.dataset.label, min, max);
          else v[k] = n;
        }
        if (msg) state.invalid++;
        setFieldError(root, el, msg);
        return;
      }
      if ('date' in el.dataset) {
        v[k] = null;
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(el.value);
        if (!m) { if ('req' in el.dataset) state.missing++; return; }
        v[k] = Math.floor(Date.UTC(+m[1], +m[2] - 1, +m[3]) / DAY);
        return;
      }
      v[k] = el.value;
    });

    Object.keys(groups).forEach(function (k) { state.items++; if (groups[k]) state.answered++; });
    return { v: v, state: state };
  }

  document.addEventListener('alpine:init', function () {
    var Alpine = window.Alpine;

    Alpine.data('toolCalc', function () {
      return {
        idle: true, has: false, hasError: false, hint: '', error: '', value: '', unit: '', label: '', band: '',
        lines: [], progress: 0, hasProgress: false, isChild: false,
        get bandClass() { return this.has || this.hasError ? 'is-' + (this.hasError ? 'bad' : this.band) : ''; },
        get rootClass() { return this.isChild ? 'is-child' : ''; },
        init: function () { this.run(); },
        clearSoon: function () { var self = this; setTimeout(function () { self.run(); }, 0); },
        reset: function (hint) {
          this.idle = true; this.has = false; this.hasError = false; this.error = ''; this.hasProgress = false;
          this.hint = hint || this.$root.dataset.hint || '';
        },
        run: function () {
          var root = this.$root, calc = CALC[root.dataset.tool];
          if (!calc) return;
          var c = collect(root), v = c.v, s = c.state;
          this.isChild = v.age === 'child';
          if (s.invalid) return this.reset(t('Fix the highlighted box to see the result.', 'লাল চিহ্নিত ঘরটি ঠিক করলে ফল দেখাবে।'));
          if (s.answered < s.items) {
            return this.reset(t('Answer every item to see the total. ', 'মোট দেখতে সব প্রশ্নের উত্তর দাও। ') + f(s.answered, 0) + t(' of ', '/') + f(s.items, 0) + t(' done, running total ', ' হয়েছে, এখন পর্যন্ত ') + f(v._total, 1) + '.');
          }
          if (s.missing) return this.reset();
          var r = calc(v);
          if (!r) return this.reset();
          if (r.error) { this.reset(); this.idle = false; this.hasError = true; this.error = r.error; return; }
          this.idle = false; this.hasError = false; this.has = true;
          this.value = r.value; this.unit = r.unit; this.label = r.label; this.band = r.band;
          this.lines = r.lines.map(function (l) { return typeof l === 'string' ? L(l) : l; });
          this.hasProgress = typeof r.progress === 'number';
          this.progress = r.progress || 0;
        }
      };
    });

    Alpine.data('toolSearch', function () {
      return {
        q: '', shown: -1,
        get showStart() { return this.q === ''; },
        get none() { return this.shown === 0; },
        get countText() {
          var n = this.shown < 0 ? this.$root.querySelectorAll('.tl-group:not(.tl-more) [data-search]').length : this.shown;
          return f(n, 0) + t(n === 1 ? ' tool' : ' tools', 'টি টুল');
        },
        filter: function (e) {
          var q = ascii(e.target.value).toLowerCase(), words = q.split(/\s+/).filter(Boolean), shown = 0;
          this.q = q;
          this.$root.querySelectorAll('[data-group]').forEach(function (g) {
            var any = false;
            g.querySelectorAll('[data-search]').forEach(function (li) {
              var hay = li.dataset.search, ok = words.every(function (w) { return hay.indexOf(w) !== -1; });
              li.hidden = !ok;
              if (ok) { any = true; shown++; }
            });
            g.hidden = !any;
          });
          this.shown = q === '' ? -1 : shown;
        }
      };
    });
  });
})();
