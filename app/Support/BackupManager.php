<?php

namespace App\Support;

use App\Models\Backup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Database and file backups written in pure PHP, because shared hosting
 * usually disables exec() and mysqldump.
 *
 * Backups are stored in storage/app/backups (outside the web root).
 * Retention: settings backup_keep_daily (default 7) automatic backups are kept;
 * manual backups are kept until deleted.
 */
class BackupManager
{
    public static function dir(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        if (! is_file($dir.'/.htaccess')) {
            File::put($dir.'/.htaccess', "Require all denied\n");
        }
        return $dir;
    }

    /** Create a backup. Type: database, files or full. */
    public static function create(string $type = 'database', string $trigger = 'manual'): Backup
    {
        @set_time_limit(600);
        $stamp = now()->timezone('Asia/Dhaka')->format('Y-m-d_His');
        $zipName = "sva-{$type}-{$stamp}.zip";
        $zipPath = self::dir().'/'.$zipName;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the backup file.');
        }

        if (in_array($type, ['database', 'full'], true)) {
            $sqlPath = self::dir().'/tmp-'.$stamp.'.sql';
            self::dumpDatabase($sqlPath);
            $zip->addFile($sqlPath, 'database.sql');
        }
        if (in_array($type, ['files', 'full'], true)) {
            foreach (['uploads' => public_path('uploads'), 'private' => storage_path('app/private')] as $prefix => $root) {
                if (! is_dir($root)) {
                    continue;
                }
                foreach (File::allFiles($root) as $file) {
                    $zip->addFile($file->getPathname(), $prefix.'/'.str_replace('\\', '/', $file->getRelativePathname()));
                }
            }
        }
        $zip->addFromString('README.txt', "Smart Vision Academy backup\nType: {$type}\nCreated: {$stamp} (Dhaka)\n\nRestore steps are in docs/BACKUP_AND_RESTORE.md.\n");
        $zip->close();

        if (isset($sqlPath)) {
            File::delete($sqlPath);
        }

        $backup = Backup::create([
            'filename' => $zipName, 'type' => $type, 'size' => filesize($zipPath),
            'trigger' => $trigger, 'user_id' => auth()->id(),
        ]);

        if ($trigger === 'scheduled') {
            self::prune();
        }
        return $backup;
    }

    /** Remove scheduled backups beyond the retention count. */
    public static function prune(): void
    {
        $keep = max(1, (int) setting('backup_keep_daily', 7));
        Backup::where('trigger', 'scheduled')->orderByDesc('id')->skip($keep)->take(1000)->get()->each(function (Backup $b) {
            File::delete($b->path());
            $b->delete();
        });
    }

    public static function dumpDatabase(string $path): void
    {
        $pdo = DB::connection()->getPdo();
        $h = fopen($path, 'w');
        fwrite($h, "-- Smart Vision Academy database backup\n-- ".now()->toDateTimeString()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'));
        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            fwrite($h, "DROP TABLE IF EXISTS `{$table}`;\n".array_values($create)[1].";\n\n");

            $offset = 0;
            while (true) {
                $rows = DB::table($table)->offset($offset)->limit(500)->get();
                if ($rows->isEmpty()) {
                    break;
                }
                $values = [];
                foreach ($rows as $row) {
                    $values[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $row)).')';
                }
                $cols = '`'.implode('`,`', array_keys((array) $rows->first())).'`';
                fwrite($h, "INSERT INTO `{$table}` ({$cols}) VALUES\n".implode(",\n", $values).";\n");
                $offset += 500;
            }
            fwrite($h, "\n");
        }
        fwrite($h, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($h);
    }

    /** Restore the database from a backup zip. Files are restored when present. */
    public static function restore(Backup $backup, bool $withFiles = false): void
    {
        @set_time_limit(900);
        $zip = new ZipArchive();
        if ($zip->open($backup->path()) !== true) {
            throw new \RuntimeException('Backup file is missing or damaged.');
        }
        $sql = $zip->getFromName('database.sql');
        if ($sql !== false) {
            self::runSql($sql);
        }
        if ($withFiles) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_contains($name, '..')) {
                    continue;
                }
                $target = match (true) {
                    str_starts_with($name, 'uploads/') => public_path($name),
                    str_starts_with($name, 'private/') => storage_path('app/'.$name),
                    default => null,
                };
                if ($target && ! str_ends_with($name, '/')) {
                    File::ensureDirectoryExists(dirname($target));
                    File::put($target, $zip->getFromIndex($i));
                }
            }
        }
        $zip->close();
        self::syncIndex();
    }

    /**
     * After a restore the backups table reflects the old dump, so re-register
     * backup files that exist on disk but are missing from the list.
     */
    public static function syncIndex(): void
    {
        $known = Backup::pluck('filename')->all();
        foreach (glob(self::dir().'/sva-*.zip') ?: [] as $path) {
            $name = basename($path);
            if (in_array($name, $known, true)) {
                continue;
            }
            preg_match('/^sva-(database|files|full)-/', $name, $m);
            Backup::create([
                'filename' => $name, 'type' => $m[1] ?? 'database', 'size' => filesize($path),
                'trigger' => 'recovered', 'created_at' => date('Y-m-d H:i:s', filemtime($path)),
            ]);
        }
    }

    protected static function runSql(string $sql): void
    {
        $pdo = DB::connection()->getPdo();
        $buffer = '';
        $inString = false;
        $len = strlen($sql);
        for ($i = 0; $i < $len; $i++) {
            $c = $sql[$i];
            $buffer .= $c;
            if ($inString && $c === '\\' && $i + 1 < $len) {
                $buffer .= $sql[++$i];
                continue;
            }
            if ($c === "'") {
                $inString = ! $inString;
            }
            if ($c === ';' && ! $inString) {
                $stmt = trim($buffer);
                $buffer = '';
                $lines = array_filter(explode("\n", $stmt), fn ($l) => ! str_starts_with(trim($l), '--'));
                $stmt = trim(implode("\n", $lines));
                if ($stmt !== '' && $stmt !== ';') {
                    $pdo->exec($stmt);
                }
            }
        }
    }
}
