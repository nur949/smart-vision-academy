<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores uploads.
 *
 * Public files go to public/uploads and are served directly. Private files
 * (payment proofs, paid course PDFs, written answers) go to
 * storage/app/private and are only streamed through access-checked routes.
 * Their stored path starts with "private/".
 *
 * Security: only whitelisted extensions are accepted, the extension comes from
 * the detected MIME type (never the client name), and public/uploads/.htaccess
 * blocks script execution.
 */
class Uploader
{
    public const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public const DOC_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];

    public const VIDEO_EXT = ['mp4', 'webm'];

    public static function store(UploadedFile $file, string $folder, bool $private = false): string
    {
        $ext = strtolower((string) $file->guessExtension());
        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        // Office files are zip containers; trust the client extension only when it is a known document type.
        if ($ext === 'zip' && in_array($clientExt, ['docx', 'xlsx', 'pptx'], true)) {
            $ext = $clientExt;
        }
        if (! in_array($ext, array_merge(self::IMAGE_EXT, self::DOC_EXT, self::VIDEO_EXT), true)) {
            throw new RuntimeException('File type not allowed.');
        }

        $folder = preg_replace('/[^a-z0-9\-]/', '', strtolower($folder)) ?: 'misc';
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $filename = Str::limit($name, 60, '').'-'.Str::lower(Str::random(12)).'.'.$ext;

        if ($private) {
            $rel = 'private/'.$folder.'/'.now()->format('Y/m');
            File::ensureDirectoryExists(storage_path('app/'.$rel));
            $file->move(storage_path('app/'.$rel), $filename);
            return $rel.'/'.$filename;
        }

        $dir = 'uploads/'.$folder.'/'.now()->format('Y/m');
        File::ensureDirectoryExists(public_path($dir));
        $file->move(public_path($dir), $filename);
        if (in_array($ext, ['jpg', 'png', 'webp'], true)) {
            self::optimize(public_path($dir.'/'.$filename), $ext);
        }

        return $dir.'/'.$filename;
    }

    /** Shrink large photos to at most 1920 px wide and recompress (faster pages). */
    public static function optimize(string $path, string $ext, int $max = 1920): void
    {
        if (! function_exists('imagecreatefromjpeg') || filesize($path) < 150 * 1024) {
            return;
        }
        try {
            [$w, $h] = getimagesize($path) ?: [0, 0];
            if (! $w) {
                return;
            }
            $src = match ($ext) {
                'jpg' => @imagecreatefromjpeg($path),
                'png' => @imagecreatefrompng($path),
                'webp' => @imagecreatefromwebp($path),
            };
            if (! $src) {
                return;
            }
            if ($w > $max) {
                $nh = (int) round($h * $max / $w);
                $dst = imagecreatetruecolor($max, $nh);
                if ($ext !== 'jpg') {
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                }
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $max, $nh, $w, $h);
                imagedestroy($src);
                $src = $dst;
            }
            match ($ext) {
                'jpg' => imagejpeg($src, $path, 82),
                'png' => imagepng($src, $path, 8),
                'webp' => imagewebp($src, $path, 82),
            };
            imagedestroy($src);
        } catch (\Throwable $e) {
            // Keep the original file if optimisation fails.
        }
    }

    /** Absolute path on disk for a stored file, or null. */
    public static function absolute(?string $path): ?string
    {
        if (! $path || str_contains($path, '..')) {
            return null;
        }
        $abs = str_starts_with($path, 'private/') ? storage_path('app/'.$path) : public_path($path);
        return is_file($abs) ? $abs : null;
    }

    public static function delete(?string $path): void
    {
        if (! $path || str_contains($path, '..')) {
            return;
        }
        if (str_starts_with($path, 'private/')) {
            File::delete(storage_path('app/'.$path));
            return;
        }
        if (str_starts_with($path, 'uploads/') && ! str_starts_with($path, 'uploads/seed/')) {
            File::delete(public_path($path));
        }
    }
}
