<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use ZipArchive;

/**
 * Database (+ uploaded files) backups, stored in storage/app/backups as kabsula-backup-YYYYMMDD-HHMMSS.zip
 * Supports MySQL/MariaDB (mysqldump) and SQLite (file copy).
 */
class BackupService
{
    public const PATTERN = '/^kabsula-backup-\d{8}-\d{6}\.zip$/';

    public function directory(): string
    {
        $dir = storage_path('app/backups');

        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** Create a backup and return its file name. */
    public function create(): string
    {
        $dir = $this->directory();
        $name = 'kabsula-backup-' . now()->format('Ymd-His') . '.zip';
        $final = $dir . DIRECTORY_SEPARATOR . $name;
        $partial = $final . '.part';
        $dump = $dir . DIRECTORY_SEPARATOR . 'dump-' . uniqid() . ($this->driver() === 'sqlite' ? '.sqlite' : '.sql');

        try {
            $this->dumpDatabase($dump);

            $zip = new ZipArchive();
            if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Could not create the backup file.');
            }

            $zip->addFile($dump, $this->driver() === 'sqlite' ? 'database.sqlite' : 'database.sql');
            $zip->addFromString('info.txt', "Kabsula backup\nCreated: " . now()->toDateTimeString() . "\nDatabase: " . $this->driver() . "\n");

            if (config('backup.include_uploads')) {
                $this->addFolder($zip, storage_path('app/public'), 'uploads');
            }

            if (config('backup.include_whatsapp_sessions')) {
                $this->addFolder($zip, (string) config('backup.whatsapp_sessions_path'), 'whatsapp-sessions');
            }

            if (! $zip->close()) {
                throw new RuntimeException('Could not write the backup file.');
            }

            rename($partial, $final);
        } finally {
            @unlink($dump);
            @unlink($partial);
        }

        return $name;
    }

    /** @return array<int, array{name: string, size: int, created_at: \Carbon\Carbon}> newest first */
    public function all(): array
    {
        $items = [];

        foreach (glob($this->directory() . DIRECTORY_SEPARATOR . 'kabsula-backup-*.zip') ?: [] as $file) {
            $name = basename($file);

            if (preg_match(self::PATTERN, $name)) {
                $items[] = ['name' => $name, 'size' => filesize($file), 'created_at' => \Carbon\Carbon::createFromTimestamp(filemtime($file))];
            }
        }

        usort($items, fn ($a, $b) => $b['name'] <=> $a['name']);

        return $items;
    }

    /** Full path of a backup, or null when the name is not a valid existing backup (blocks path tricks). */
    public function path(string $name): ?string
    {
        if (! preg_match(self::PATTERN, $name)) {
            return null;
        }

        $path = $this->directory() . DIRECTORY_SEPARATOR . $name;

        return is_file($path) ? $path : null;
    }

    public function delete(string $name): bool
    {
        $path = $this->path($name);

        return $path ? unlink($path) : false;
    }

    /** Delete backups older than keep_days. Returns how many were deleted. */
    public function prune(?int $days = null): int
    {
        $days ??= (int) config('backup.keep_days');

        if ($days < 1) {
            return 0;
        }

        $deleted = 0;
        $limit = now()->subDays($days);

        foreach ($this->all() as $item) {
            if ($item['created_at']->lt($limit) && $this->delete($item['name'])) {
                $deleted++;
            }
        }

        return $deleted;
    }

    private function driver(): string
    {
        return DB::connection()->getDriverName();
    }

    protected function dumpDatabase(string $target): void
    {
        $config = DB::connection()->getConfig();

        if ($this->driver() === 'sqlite') {
            $db = $config['database'] ?? null;

            if (! $db || $db === ':memory:' || ! is_file($db)) {
                throw new RuntimeException('SQLite database file not found.');
            }

            if (! copy($db, $target)) {
                throw new RuntimeException('Could not copy the SQLite database.');
            }

            return;
        }

        if (! in_array($this->driver(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Backups are not supported for the ' . $this->driver() . ' driver.');
        }

        $process = new Process([
            config('backup.mysqldump') ?: 'mysqldump',
            '--host=' . ($config['host'] ?? '127.0.0.1'),
            '--port=' . ($config['port'] ?? 3306),
            '--user=' . ($config['username'] ?? ''),
            '--single-transaction',
            '--routines',
            '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--result-file=' . $target,
            $config['database'],
        ], null, ['MYSQL_PWD' => (string) ($config['password'] ?? '')], null, (float) config('backup.timeout'));

        $process->run();

        if (! $process->isSuccessful() || ! is_file($target) || filesize($target) === 0) {
            // never put the password or the full command in the message
            throw new RuntimeException('mysqldump failed: ' . trim($process->getErrorOutput()));
        }
    }

    private function addFolder(ZipArchive $zip, string $folder, string $prefix): void
    {
        if (! is_dir($folder)) {
            return;
        }

        $base = realpath($folder);
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile() && ! $file->isLink()) {
                $zip->addFile($file->getPathname(), $prefix . '/' . ltrim(str_replace($base, '', $file->getPathname()), '/\\'));
            }
        }
    }
}
