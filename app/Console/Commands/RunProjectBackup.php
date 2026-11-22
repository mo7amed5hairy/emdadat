<?php

namespace App\Console\Commands;

use App\Services\ProjectBackupService;
use Illuminate\Console\Command;

class RunProjectBackup extends Command
{
    protected $signature = 'backup:project';

    protected $description = 'إنشاء نسخة احتياطية من ملفات المشروع وقاعدة البيانات';

    public function handle(ProjectBackupService $service): int
    {
        if (! $service->enabled()) {
            $this->info('النسخ الاحتياطي معطّل من الإعدادات، لم يتم تنفيذ شيء.');

            return self::SUCCESS;
        }

        $result = $service->create();
        $this->line($result['message']);

        return ! empty($result['ok']) ? self::SUCCESS : self::FAILURE;
    }
}
