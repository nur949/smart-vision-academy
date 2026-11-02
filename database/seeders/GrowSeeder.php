<?php

namespace Database\Seeders;

use App\Models\LeadMagnet;
use App\Models\Popup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/** Starter free PDF and an inactive popup. Safe to run again. */
class GrowSeeder extends Seeder
{
    public function run(): void
    {
        $file = 'private/lead-magnets/sample-nursing-mcq.pdf';
        $path = storage_path('app/'.$file);
        if (! is_file($path)) {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $this->pdf([
                'Smart Vision Academy - Nursing admission practice set (sample)',
                'Replace this file with the real 100 MCQ PDF from the admin panel.',
                '1. Normal adult pulse rate per minute? a) 40-60 b) 60-100 c) 100-140 d) 140-160  Answer: b',
                '2. Largest organ of the human body? a) Liver b) Brain c) Skin d) Lung  Answer: c',
                '3. Vitamin needed for blood clotting? a) A b) C c) D d) K  Answer: d',
            ]));
        }

        LeadMagnet::updateOrCreate(['title' => '100 Nursing Admission MCQs with Answers'], [
            'title_bn' => 'নার্সিং ভর্তি পরীক্ষার ১০০টি MCQ, উত্তরসহ',
            'description' => 'বিগত বছরের ভর্তি পরীক্ষা থেকে বাছাই করা জীববিজ্ঞান, রসায়ন, ইংরেজি ও সাধারণ জ্ঞানের প্রশ্ন। প্রিন্ট করে নিজে নিজে মডেল টেস্ট দিন।',
            'file' => $file,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Popup::updateOrCreate(['title' => 'Free model test before you go?'], [
            'body' => 'Sit a free nursing admission model test this Friday and see where you stand. Results come with merit position.',
            'button_text' => 'See free tests',
            'button_url' => '/courses',
            'trigger' => 'exit_intent',
            'delay_seconds' => 20,
            'pages' => 'home',
            'audience' => 'guests',
            'frequency' => 'week',
            'is_active' => false,
        ]);
    }

    /** Minimal one-page text PDF so the download flow works before the real file is uploaded. */
    protected function pdf(array $lines): string
    {
        $text = "BT /F1 11 Tf 50 790 Td 15 TL\n";
        foreach ($lines as $l) {
            $text .= '('.str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $l).") Tj T*\n";
        }
        $text .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($text)." >>\nstream\n".$text."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $o) {
            $offsets[] = strlen($out);
            $out .= ($i + 1)." 0 obj\n".$o."\nendobj\n";
        }
        $xref = strlen($out);
        $out .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $out .= sprintf("%010d 00000 n \n", $off);
        }

        return $out.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
