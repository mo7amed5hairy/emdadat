<?php

return [
    'enabled' => env('PROJECT_BACKUP_ENABLED', true),

    'path' => env('PROJECT_BACKUP_PATH', 'C:/Backups/emdadat'),

    'copy_path' => env('PROJECT_BACKUP_COPY_PATH', 'C:/Backups/طلبات الإمداد'),

    'retention_days' => (int) env('PROJECT_BACKUP_RETENTION_DAYS', 14),

    'daily_at' => env('PROJECT_BACKUP_DAILY_AT', '02:30'),

    'mysqldump_path' => env('MYSQLDUMP_PATH', 'C:/Program Files/MySQL/MySQL Server 9.6/bin/mysqldump.exe'),

    'exclusions' => [
        'vendor',
        'node_modules',
        '.git',
        '.idea',
        '.vscode',
        'public/build',
        'storage/logs',
        'storage/framework/cache',
        'storage/framework/sessions',
        'storage/framework/views',
        'storage/framework/testing',
        'bootstrap/cache',
        'tests/_temp',
    ],
];
