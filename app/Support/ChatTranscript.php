<?php

namespace App\Support;

/**
 * Parses chat exports into [offset_seconds, name, body] rows.
 *  Zoom:     "00:12:40 From  Rahima Akter to Everyone : Good evening"  (also "From Rahima Akter : ...")
 *  Zoom tab: "00:12:40\t Rahima Akter:\t Good evening"
 *  YouTube:  "12:40 Rahima Akter: Good evening" or "1:02:05 Rahima Akter: ..."
 * Lines without a timestamp continue the previous message.
 */
class ChatTranscript
{
    public static function parse(string $text, int $max = 5000): array
    {
        $text = (string) preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $rows = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            if (trim($line) === '') {
                continue;
            }
            if (preg_match('/^\s*\[?(\d{1,2}:\d{2}(?::\d{2})?)\]?\s+(?:From\s+)?(.+?)(?:\s+to\s+(?:Everyone|Me|[^:]{1,60}?))?(?:\s*\(Direct Message\)|\s*\(Privately\))?\s*:\s*(.*)$/iu', $line, $m)) {
                $rows[] = [self::seconds($m[1]), self::clean($m[2], 120), self::clean($m[3], 2000)];
            } elseif ($rows) {
                $last = array_key_last($rows);
                $rows[$last][2] = self::clean($rows[$last][2].' '.$line, 2000);
            }
            if (count($rows) >= $max) {
                break;
            }
        }
        return array_values(array_filter($rows, fn ($r) => $r[1] !== '' && $r[2] !== ''));
    }

    protected static function seconds(string $stamp): int
    {
        $parts = array_map('intval', explode(':', $stamp));
        return count($parts) === 3 ? $parts[0] * 3600 + $parts[1] * 60 + $parts[2] : $parts[0] * 60 + $parts[1];
    }

    protected static function clean(string $text, int $limit): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', clean_dashes(strip_tags($text))));
        return mb_substr($text, 0, $limit);
    }
}
