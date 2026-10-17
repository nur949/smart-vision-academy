<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans rich text from the admin editor so stored content can never carry
 * scripts, event handlers or javascript: links (stored XSS protection).
 */
class Sanitizer
{
    protected static ?HtmlSanitizer $sanitizer = null;

    public static function html(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }
        if (! self::$sanitizer) {
            $config = (new HtmlSanitizerConfig())
                ->allowSafeElements()
                ->allowElement('a', ['href', 'title', 'target', 'rel'])
                ->allowElement('img', ['src', 'alt', 'title', 'width', 'height'])
                ->allowElement('span', ['class'])
                ->allowElement('p', ['class'])
                ->allowElement('ol', ['class'])
                ->allowElement('li', ['class', 'data-list'])
                ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
                ->allowMediaSchemes(['https', 'http'])
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->forceAttribute('a', 'rel', 'noopener')
                ->withMaxInputLength(500000);
            self::$sanitizer = new HtmlSanitizer($config);
        }
        return self::$sanitizer->sanitize($html);
    }

    /** Neutralise spreadsheet formula injection in CSV exports. */
    public static function csvCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /** Strip line breaks so user input can never inject email headers. */
    public static function headerSafe(?string $value): string
    {
        return trim(preg_replace('/[\r\n]+/', ' ', (string) $value));
    }
}
