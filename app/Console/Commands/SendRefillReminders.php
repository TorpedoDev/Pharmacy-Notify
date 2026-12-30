<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\RefillReminderService;
use Illuminate\Console\Command;

class SendRefillReminders extends Command
{
    protected $signature = 'whatsapp:send-refill-reminders';

    protected $description = 'WhatsApp reminder to patients whose chronic medication is about to run out';

    public function handle(RefillReminderService $service): int
    {
        $this->info("Queued {$service->run()} reminder message(s).");

        return self::SUCCESS;
    }
}
