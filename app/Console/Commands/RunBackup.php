<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'backup:run {--no-prune : Keep old backups}';

    protected $description = 'Back up the database (and the uploaded files) into storage/app/backups';

    public function handle(BackupService $backups): int
    {
        try {
            $name = $backups->create();
        } catch (\Throwable $e) {
            report($e);
            $this->error('Backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Backup created: {$name}");

        if (! $this->option('no-prune')) {
            $this->info('Old backups deleted: ' . $backups->prune());
        }

        return self::SUCCESS;
    }
}
