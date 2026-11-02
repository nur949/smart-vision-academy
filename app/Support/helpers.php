<?php

use App\Models\Setting;
use App\Support\Icon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('setting')) {
    /** Read a site setting (cached). */
    function setting(string $key, $default = null)
    {
        static $all = null;
        if ($all === null || app()->runningUnitTests() || app()->bound('settings.dirty')) {
            try {
                $all = Cache::rememberForever('site_settings', fn () => Schema::hasTable('settings')
                    ? Setting::pluck('value', 'key')->toArray() : []);
            } catch (\Throwable $e) {
                $all = [];
            }
        }
        $value = $all[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }
}

if (! function_exists('media')) {
    /** Public URL for an uploaded file path, or null when empty. */
    function media(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (str_starts_with($path, 'private/')) {
            return null;
        }
        return preg_match('#^https?://#', $path) ? $path : asset($path);
    }
}

if (! function_exists('logo_url')) {
    function logo_url(): ?string
    {
        return media(setting('logo'));
    }
}

if (! function_exists('icon_url')) {
    /** Square logo icon (favicon, app icon). Falls back to the main logo. */
    function icon_url(): ?string
    {
        return media(setting('logo_icon')) ?: logo_url();
    }
}

if (! function_exists('icon')) {
    /** Inline SVG icon markup. */
    function icon(?string $name, string $class = 'icon'): string
    {
        return Icon::svg($name ?: 'circle', $class);
    }
}

if (! function_exists('money')) {
    /** Format an amount in taka, for example "Tk 1,250". */
    function money($amount): string
    {
        $amount = (float) $amount;
        $decimals = floor($amount) == $amount ? 0 : 2;
        if (is_bn()) {
            return '৳'.bn_digits(number_format($amount, $decimals));
        }
        return setting('currency_symbol', 'Tk').' '.number_format($amount, $decimals);
    }
}

if (! function_exists('section_on')) {
    /** Home page section visibility toggle (on unless switched off in settings). */
    function section_on(string $key): bool
    {
        return (string) setting($key, '1') !== '0';
    }
}

if (! function_exists('dhaka_time')) {
    function dhaka_time($date, string $format = 'd M Y, h:i A'): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof \DateTimeInterface ? \Illuminate\Support\Carbon::instance($date) : \Illuminate\Support\Carbon::parse($date);
        return $date->copy()->timezone('Asia/Dhaka')->format($format);
    }
}

if (! function_exists('dhaka_date')) {
    function dhaka_date($date): string
    {
        return dhaka_time($date, 'd M Y');
    }
}

if (! function_exists('clean_dashes')) {
    /** Replace em dashes in user-facing copy (team design rule). */
    function clean_dashes(?string $text): string
    {
        $text = (string) $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        return str_replace([' — ', '—', ' – ', '–'], [', ', ', ', ' - ', '-'], $text);
    }
}

if (! function_exists('bd_phone')) {
    /** Normalise a Bangladeshi mobile number to 01XXXXXXXXX, or null when invalid. */
    function bd_phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', strtr((string) $phone, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']));
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }
}

if (! function_exists('phone_display')) {
    /** One display format for every phone on the site: +880 1711-000000. Non-mobile numbers are shown as entered. */
    function phone_display(?string $phone): string
    {
        $mobile = bd_phone($phone);

        return $mobile ? '+880 '.substr($mobile, 1, 4).'-'.substr($mobile, 5) : trim((string) $phone);
    }
}

if (! function_exists('phone_href')) {
    function phone_href(?string $phone): string
    {
        $mobile = bd_phone($phone);

        return 'tel:'.($mobile ? '+880'.substr($mobile, 1) : preg_replace('/[^\d+]/', '', (string) $phone));
    }
}

if (! function_exists('accent')) {
    /** Escape a heading and turn *word* into a highlighted span. */
    function accent(?string $text): string
    {
        $safe = e((string) $text);
        return preg_replace('/\*(.+?)\*/u', '<em class="accent-word">$1</em>', $safe);
    }
}

if (! function_exists('plain')) {
    function plain(?string $text): string
    {
        return str_replace('*', '', (string) $text);
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name));
        return mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1));
    }
}

if (! function_exists('video_embed')) {
    /** Convert a YouTube, Vimeo or Google Drive link into an embeddable player URL. */
    function video_embed(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1].'?rel=0&modestbranding=1&enablejsapi=1';
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }
        if (preg_match('~drive\.google\.com/file/d/([^/]+)~', $url, $m)) {
            return 'https://drive.google.com/file/d/'.$m[1].'/preview';
        }
        return null;
    }
}

if (! function_exists('youtube_thumb')) {
    function youtube_thumb(?string $url): ?string
    {
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string) $url, $m)) {
            return 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg';
        }
        return null;
    }
}

if (! function_exists('status_badge')) {
    /** Tabler badge colour class for common status values. */
    function status_badge(?string $status): string
    {
        return match ($status) {
            'approved', 'verified', 'delivered', 'marked', 'resolved', 'attended', 'active', 'completed', 'paid' => 'bg-green-lt',
            'pending', 'submitted', 'new', 'unpaid', 'processing', 'in_progress' => 'bg-yellow-lt',
            'correction', 'confirmed', 'shipped' => 'bg-blue-lt',
            'rejected', 'cancelled', 'failed', 'expired', 'returned', 'spam', 'suspended', 'refunded' => 'bg-red-lt',
            default => 'bg-secondary-lt',
        };
    }
}

if (! function_exists('bn_digits')) {
    /** Bangla numerals for display in Bangla copy. */
    function bn_digits($value): string
    {
        return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('is_bn')) {
    /** True when the current UI language is Bangla. */
    function is_bn(): bool
    {
        return app()->getLocale() === 'bn';
    }
}

if (! function_exists('num')) {
    /** Number in the current language: Bangla digits in Bangla mode. */
    function num($value, ?int $decimals = null): string
    {
        $v = $decimals === null ? (string) $value : number_format((float) $value, $decimals);
        return is_bn() ? bn_digits($v) : $v;
    }
}

if (! function_exists('local_date')) {
    /** Dhaka date or time with Bangla month and day names and digits in Bangla mode. */
    function local_date($date, string $format = 'd M Y'): string
    {
        $out = dhaka_time($date, $format);
        if (! is_bn() || $out === '') {
            return $out;
        }
        $words = [
            'January' => 'জানুয়ারি', 'February' => 'ফেব্রুয়ারি', 'March' => 'মার্চ', 'April' => 'এপ্রিল', 'May' => 'মে', 'June' => 'জুন',
            'July' => 'জুলাই', 'August' => 'আগস্ট', 'September' => 'সেপ্টেম্বর', 'October' => 'অক্টোবর', 'November' => 'নভেম্বর', 'December' => 'ডিসেম্বর',
            'Jan' => 'জানু', 'Feb' => 'ফেব্রু', 'Mar' => 'মার্চ', 'Apr' => 'এপ্রিল', 'Jun' => 'জুন', 'Jul' => 'জুলাই', 'Aug' => 'আগস্ট', 'Sep' => 'সেপ্টে', 'Oct' => 'অক্টো', 'Nov' => 'নভে', 'Dec' => 'ডিসে',
            'Saturday' => 'শনিবার', 'Sunday' => 'রবিবার', 'Monday' => 'সোমবার', 'Tuesday' => 'মঙ্গলবার', 'Wednesday' => 'বুধবার', 'Thursday' => 'বৃহস্পতিবার', 'Friday' => 'শুক্রবার',
            'Sat' => 'শনি', 'Sun' => 'রবি', 'Mon' => 'সোম', 'Tue' => 'মঙ্গল', 'Wed' => 'বুধ', 'Thu' => 'বৃহঃ', 'Fri' => 'শুক্র',
            'AM' => 'সকাল', 'PM' => 'বিকাল',
        ];
        return bn_digits(strtr($out, $words));
    }
}

if (! function_exists('format_bytes')) {
    function format_bytes($bytes): string
    {
        $bytes = (float) $bytes;
        foreach (['B', 'KB', 'MB', 'GB'] as $unit) {
            if ($bytes < 1024) {
                return round($bytes, 1).' '.$unit;
            }
            $bytes /= 1024;
        }
        return round($bytes, 1).' TB';
    }
}

if (! function_exists('cart_count')) {
    function cart_count(): int
    {
        return (int) array_sum(session('cart', []));
    }
}

if (! function_exists('local_duration')) {
    /** "4 months" as "৪ মাস" in Bangla mode. */
    function local_duration(?string $text): string
    {
        $text = trim((string) $text);
        if (! is_bn() || $text === '') {
            return $text;
        }
        $text = preg_replace(['/\bmonths?\b/i', '/\bweeks?\b/i', '/\bdays?\b/i', '/\byears?\b/i', '/\bhours?\b/i', '/\bminutes?\b/i', '/\bto\b/i'], ['মাস', 'সপ্তাহ', 'দিন', 'বছর', 'ঘণ্টা', 'মিনিট', 'থেকে'], $text);
        return bn_digits($text);
    }
}
