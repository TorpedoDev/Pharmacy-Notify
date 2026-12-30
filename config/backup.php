<?php

return [

    // Run the automatic backup every day (needs the scheduler cron: * * * * * php artisan schedule:run)
    'enabled' => (bool) env('BACKUP_ENABLED', true),

    // Time of the automatic backup (app timezone)
    'time' => env('BACKUP_TIME', '03:00'),

    // Backups older than this many days are deleted after every new backup
    'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

    // Also put the uploaded files (pharmacy logos, payment receipts...) in the backup
    'include_uploads' => (bool) env('BACKUP_INCLUDE_UPLOADS', true),

    // Also put the WhatsApp logins of the pharmacies in the backup. They give access to the
    // pharmacies' WhatsApp accounts, so it is off by default: back that folder up separately.
    'include_whatsapp_sessions' => (bool) env('BACKUP_INCLUDE_WHATSAPP', false),
    'whatsapp_sessions_path' => env('BACKUP_WHATSAPP_PATH', base_path('whatsapp-service/data')),

    // Full path of mysqldump (leave empty to use the one in PATH)
    'mysqldump' => env('BACKUP_MYSQLDUMP', 'mysqldump'),

    // Seconds the dump may take
    'timeout' => (int) env('BACKUP_TIMEOUT', 600),
];
