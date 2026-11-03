<?php
// Rebuilds public/assets/site/ph-light.css, the light reading mode, from the night stylesheets.
// Run after changing any ph-*.css or mod-*.css file:  php bin/build-light-theme.php .
// Same selectors and layout; dark surfaces become light, light text dark, brand gradients stay.
$root = rtrim($argv[1], '/');
$files = array_merge(
    array_map(fn ($f) => "$root/public/assets/site/$f", ['ph-auto.css', 'ph-theme.css', 'ph-courses.css', 'ph-shop.css', 'ph-qb.css', 'ph-pages.css', 'ph-student.css']),
    glob("$root/public/assets/site/mod-*.css")
);
$files = array_filter($files, fn ($f) => is_file($f) && ! str_ends_with($f, 'mod-teach.css'));

const PREFIX = 'html[data-theme="light"]';
$colorProps = '/^(color|background|background-color|background-image|border|border-(top|right|bottom|left)|border(-(top|right|bottom|left))?-color|border-color|outline|outline-color|box-shadow|text-shadow|fill|stroke|caret-color|accent-color|text-decoration-color|column-rule|-webkit-text-fill-color|--[a-z0-9-]+)$/i';

function rgb2hsl(float $r, float $g, float $b): array
{
    $r /= 255; $g /= 255; $b /= 255;
    $max = max($r, $g, $b); $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max == $min) { return [0, 0, $l * 100]; }
    $d = $max - $min;
    $s = $l > .5 ? $d / (2 - $max - $min) : $d / ($max + $min);
    $h = match ($max) { $r => (($g - $b) / $d + ($g < $b ? 6 : 0)), $g => (($b - $r) / $d + 2), default => (($r - $g) / $d + 4) } * 60;
    return [$h, $s * 100, $l * 100];
}
function hsl2rgb(float $h, float $s, float $l): array
{
    $s /= 100; $l /= 100;
    $c = (1 - abs(2 * $l - 1)) * $s; $x = $c * (1 - abs(fmod($h / 60, 2) - 1)); $m = $l - $c / 2;
    [$r, $g, $b] = match (true) { $h < 60 => [$c, $x, 0], $h < 120 => [$x, $c, 0], $h < 180 => [0, $c, $x], $h < 240 => [0, $x, $c], $h < 300 => [$x, 0, $c], default => [$c, 0, $x] };
    return [round(($r + $m) * 255), round(($g + $m) * 255), round(($b + $m) * 255)];
}
function fmt(array $rgb, float $a): string
{
    [$r, $g, $b] = $rgb;
    return $a >= 1 ? sprintf('#%02X%02X%02X', $r, $g, $b) : sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, rtrim(rtrim(number_format($a, 3, '.', ''), '0'), '.'));
}
function mapColor(float $r, float $g, float $b, float $a, string $role): string
{
    [$h, $s, $l] = rgb2hsl($r, $g, $b);
    if ($role === 'shadow') {
        if ($l < 35) { return fmt([60, 34, 110], min(1, $a * 0.32)); }
        return fmt([$r, $g, $b], $a * 0.55);
    }
    // Saturated mid-tones are the brand accents: keep them, a touch deeper for text on white.
    if ($s > 45 && $l >= 35 && $l <= 68) {
        if ($role === 'text' && $l > 50) { return fmt(hsl2rgb($h, $s, $l - 12), $a); }
        return fmt([$r, $g, $b], $a);
    }
    if ($s < 8) { $h = 262; $s = 18; }
    $nl = 100 - $l;
    // Dark surfaces become near-white paper, keeping a whisper of the brand hue.
    if ($role === 'surface' && $l < 35) { $nl = 99 - $l * 0.15; }
    if ($role === 'text') { $nl = min($nl, 34); $nl = max($nl, 8); }
    if ($nl > 70) { $s = min($s, 40) * 0.4; }
    return fmt(hsl2rgb($h, $s, max(0, min(100, $nl))), $a);
}
function mapValue(string $value, string $prop): string
{
    $role = preg_match('/shadow/i', $prop) ? 'shadow' : (preg_match('/^(color|-webkit-text-fill-color|caret-color|fill|text-decoration-color)$/i', $prop) ? 'text' : 'surface');
    $value = preg_replace_callback('/#([0-9a-f]{3,8})\b/i', function ($m) use ($role) {
        $h = $m[1];
        if (strlen($h) === 3 || strlen($h) === 4) { $h = implode('', array_map(fn ($c) => $c.$c, str_split($h))); }
        if (strlen($h) !== 6 && strlen($h) !== 8) { return $m[0]; }
        $a = strlen($h) === 8 ? hexdec(substr($h, 6, 2)) / 255 : 1;
        return mapColor(hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)), $a, $role);
    }, $value);
    $value = preg_replace_callback('/rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:\s*[,\/]\s*([\d.]+%?))?\s*\)/i', function ($m) use ($role) {
        $a = isset($m[4]) && $m[4] !== '' ? (str_ends_with($m[4], '%') ? (float) $m[4] / 100 : (float) $m[4]) : 1;
        return mapColor((float) $m[1], (float) $m[2], (float) $m[3], $a, $role);
    }, $value);
    $value = preg_replace_callback('/(?<![\w-])(white|black)(?![\w-])/i', fn ($m) => mapColor(strtolower($m[1]) === 'white' ? 255 : 0, strtolower($m[1]) === 'white' ? 255 : 0, strtolower($m[1]) === 'white' ? 255 : 0, 1, $role), $value);
    return $value;
}
function prefixSelectors(string $sel): string
{
    return implode(', ', array_map(function ($s) {
        $s = trim($s);
        if ($s === ':root' || $s === 'html') { return PREFIX; }
        if (str_starts_with($s, 'html')) { return PREFIX.substr($s, 4); }
        return PREFIX.' '.$s;
    }, preg_split('/,(?![^(]*\))/', $sel)));
}
const STATE_CLASSES = ['active', 'is-active', 'open', 'is-open', 'selected', 'current', 'is-current', 'show', 'on', 'is-saved', 'is-done', 'done'];

/** Classes of components painted with a strong brand gradient (buttons, stat strips, promo panels). */
function collectKeepDark(string $css, array &$keep): void
{
    if (! preg_match_all('/([^{}@;]+)\{([^{}]*)\}/', $css, $m, PREG_SET_ORDER)) { return; }
    foreach ($m as [, $sel, $body]) {
        if (! preg_match('/background(-image)?\s*:[^;]*gradient\(([^;]*)/i', $body, $bg)) { continue; }
        $strong = false;
        preg_match_all('/#([0-9a-f]{6})\b|rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,\/]+([\d.]+))?\s*\)/i', $bg[2], $cm, PREG_SET_ORDER);
        foreach ($cm as $c) {
            if (! empty($c[1])) { $rgb = [hexdec(substr($c[1], 0, 2)), hexdec(substr($c[1], 2, 2)), hexdec(substr($c[1], 4, 2))]; $a = 1; }
            else { $rgb = [(float) $c[2], (float) $c[3], (float) $c[4]]; $a = isset($c[5]) && $c[5] !== '' ? (float) $c[5] : 1; }
            [, $s, $l] = rgb2hsl(...$rgb);
            if ($a >= 0.6 && $s > 45 && $l >= 35 && $l <= 68) { $strong = true; break; }
        }
        if (! $strong) { continue; }
        foreach (preg_split('/,(?![^(]*\))/', $sel) as $one) {
            $parts = preg_split('/\s+|>|\+|~/', trim($one));
            $last = end($parts);
            preg_match_all('/\.([a-zA-Z][\w-]+)/', (string) $last, $cls);
            foreach ($cls[1] as $c) {
                if (! in_array($c, STATE_CLASSES, true) && strlen($c) > 2) { $keep[$c] = true; }
            }
        }
    }
}

function walk(string $css, string $colorProps): string
{
    global $keepDark;
    $out = ''; $i = 0; $n = strlen($css);
    while ($i < $n) {
        $open = strpos($css, '{', $i);
        if ($open === false) { break; }
        $prelude = trim(substr($css, $i, $open - $i));
        $depth = 1; $j = $open + 1;
        while ($j < $n && $depth > 0) { $depth += $css[$j] === '{' ? 1 : ($css[$j] === '}' ? -1 : 0); $j++; }
        $body = substr($css, $open + 1, $j - $open - 2);
        $i = $j;
        if ($prelude === '') { continue; }
        if ($prelude[0] === '@') {
            if (preg_match('/^@(media|supports|layer|container)/i', $prelude)) {
                $inner = walk($body, $colorProps);
                if (trim($inner) !== '') { $out .= "$prelude {\n$inner}\n"; }
            }
            continue;
        }
        // Rules already written for a specific theme are hand-tuned; leave them alone.
        if (str_contains($prelude, 'data-theme')) { continue; }
        preg_match_all('/\.([a-zA-Z][\w-]+)/', $prelude, $selClasses);
        if (array_intersect($selClasses[1], array_keys($keepDark))) { continue; }
        $decls = [];
        foreach (preg_split('/;(?![^(]*\))/', $body) as $d) {
            if (! str_contains($d, ':')) { continue; }
            [$p, $v] = array_map('trim', explode(':', $d, 2));
            if (! preg_match($colorProps, $p)) { continue; }
            if (! preg_match('/#[0-9a-f]{3,8}\b|rgba?\(|(?<![\w-])(white|black)(?![\w-])/i', $v)) { continue; }
            // A white plate behind an image (payment and partner logos) stays white; turned dark it hides the logo.
            if (preg_match('/\bimg\b/', $prelude) && preg_match('/^background(-color)?$/i', $p) && preg_match('/^(#fff(fff)?|white)$/i', $v)) { continue; }
            $nv = mapValue($v, $p);
            if ($nv !== $v) { $decls[] = "$p: $nv"; }
        }
        if ($decls) { $out .= prefixSelectors($prelude)." { ".implode('; ', $decls)."; }\n"; }
    }
    return $out;
}

$keepDark = [];
foreach ($files as $f) { collectKeepDark(preg_replace('#/\*.*?\*/#s', '', file_get_contents($f)), $keepDark); }
foreach (['btn', 'tbtn', 'icon', 'page-hero', 'tsec', 'container', 'page-body'] as $broad) { unset($keepDark[$broad]); }
// Labels printed on top of photos keep their solid night colours; lightened they turn white on white.
foreach (['cc-badge'] as $onPhoto) { $keepDark[$onPhoto] = true; }
$all = "/* Generated by lightgen.php from the night stylesheets. Do not edit by hand; run php bin/build-light-theme.php . to rebuild; hand-tuned light rules live at the end of core.css. */\n";
foreach ($files as $f) {
    $css = preg_replace('#/\*.*?\*/#s', '', file_get_contents($f));
    $all .= "\n/* ".basename($f)." */\n".walk($css, $colorProps);
}
file_put_contents("$root/public/assets/site/ph-light.css", $all);
echo 'kept dark: '.implode(' ', array_keys($keepDark))."\n";
echo round(strlen($all) / 1024)." KB, ".substr_count($all, "\n")." lines\n";
