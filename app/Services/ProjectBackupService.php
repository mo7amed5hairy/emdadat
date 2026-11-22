<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * نسخة احتياطية واحدة تشمل ملفات المشروع + قاعدة البيانات في ملف ZIP.
 * لا تستخدم أي حزمة خارجية (ZipArchive + Symfony Process متاحان).
 */
class ProjectBackupService
{
    private const LAST_ERROR_KEY = 'project_backup:last_error';

    public function enabled(): bool
    {
        return (bool) config('project_backup.enabled', true);
    }

    public function backupPath(): string
    {
        $path = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string) config('project_backup.path'));

        return rtrim($path, DIRECTORY_SEPARATOR);
    }

    /**
     * @return array{ok: bool, message: string, file?: string, path?: string, size?: int}
     */
    public function create(): array
    {
        if (! $this->enabled()) {
            return ['ok' => false, 'message' => 'النسخ الاحتياطي معطّل من الإعدادات.'];
        }

        $path = $this->backupPath();
        $sqlTemp = null;

        try {
            if (! File::isDirectory($path)) {
                File::ensureDirectoryExists($path, 0775, true);
            }
            if (! File::isWritable($path)) {
                throw new \RuntimeException('مسار النسخ الاحتياطي غير قابل للكتابة.');
            }

            $filename = 'backup-' . date('Y-m-d_His') . '.zip';
            $zipPath = $path . DIRECTORY_SEPARATOR . $filename;
            $sqlTemp = tempnam(sys_get_temp_dir(), 'emdadat_sql_') . '.sql';

            $dump = $this->dumpDatabase($sqlTemp);
            if (! $dump['ok']) {
                throw new \RuntimeException($dump['message']);
            }

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('تعذر إنشاء ملف النسخة الاحتياطية.');
            }

            $this->addProjectFiles($zip);
            $dbName = (string) config('database.connections.mysql.database');
            $zip->addFile($sqlTemp, 'database/' . $dbName . '-' . date('Y-m-d_His') . '.sql');
            $zip->close();

            @unlink($sqlTemp);
            $sqlTemp = null;

            Cache::forget(self::LAST_ERROR_KEY);
            $size = (int) @filesize($zipPath);
            $message = 'تم إنشاء النسخة الاحتياطية ' . $filename . ' بحجم ' . $this->formatSize($size) . '.';
            Log::info('[project-backup] OK ' . $filename . ' (' . $size . ' bytes)');

            $this->prune();

            return ['ok' => true, 'message' => $message, 'file' => $filename, 'path' => $zipPath, 'size' => $size];
        } catch (Throwable $e) {
            if ($sqlTemp && is_file($sqlTemp)) {
                @unlink($sqlTemp);
            }
            $message = 'فشل إنشاء النسخة الاحتياطية: ' . $e->getMessage();
            Cache::put(self::LAST_ERROR_KEY, $message, now()->addDays(2));
            Log::error('[project-backup] FAIL ' . $e->getMessage());

            return ['ok' => false, 'message' => $message];
        }
    }

    public function prune(): int
    {
        $path = $this->backupPath();
        if (! File::isDirectory($path)) {
            return 0;
        }

        $cutoff = now()->subDays((int) config('project_backup.retention_days', 14))->getTimestamp();
        $deleted = 0;

        foreach (glob($path . DIRECTORY_SEPARATOR . 'backup-*.zip') ?: [] as $file) {
            if ((int) @filemtime($file) < $cutoff) {
                @unlink($file);
                $deleted++;
            }
        }

        if ($deleted > 0) {
            Log::info('[project-backup] pruned ' . $deleted . ' old archive(s)');
        }

        return $deleted;
    }

    public function status(): array
    {
        $path = $this->backupPath();
        $files = [];

        if (File::isDirectory($path)) {
            foreach (glob($path . DIRECTORY_SEPARATOR . 'backup-*.zip') ?: [] as $file) {
                $files[] = [
                    'file' => basename($file),
                    'path' => $file,
                    'size' => (int) @filesize($file),
                    'time' => (int) @filemtime($file),
                ];
            }
        }

        usort($files, fn ($a, $b) => $b['time'] <=> $a['time']);

        $latest = $files[0] ?? null;

        return [
            'enabled' => $this->enabled(),
            'path' => $path,
            'retention_days' => (int) config('project_backup.retention_days', 14),
            'count' => count($files),
            'latest' => $latest ? [
                'file' => $latest['file'],
                'size' => $latest['size'],
                'size_label' => $this->formatSize($latest['size']),
                'time' => date('Y-m-d H:i:s', $latest['time']),
            ] : null,
            'last_error' => Cache::get(self::LAST_ERROR_KEY),
        ];
    }

    /**
     * نسخ آخر أرشيف إلى E: إن كان محرك الأقراص متاحًا فعليًا كمسار/windows share.
     */
    public function copyExternal(): array
    {
        $status = $this->status();
        if (! $status['latest']) {
            return ['ok' => false, 'message' => 'لا توجد نسخة احتياطية لنسخها.'];
        }

        $project = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) config('app.name', 'emdadat'));
        $target = 'E:' . DIRECTORY_SEPARATOR . $project . '_backups';

        if (! is_dir('E:' . DIRECTORY_SEPARATOR)) {
            return ['ok' => false, 'message' => 'محرك E: غير متاح للخدمة على السيرفر (غالبًا مُعاد توجيهه عبر RDP). استخدم ملف copy_latest_to_my_pc.bat من جهازك.'];
        }

        try {
            File::ensureDirectoryExists($target, 0775, true);
            File::copy($status['latest']['path'], $target . DIRECTORY_SEPARATOR . $status['latest']['file'], true);

            return ['ok' => true, 'message' => 'تم نسخ آخر أرشيف إلى ' . $target . '.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'تعذر النسخ إلى E:: ' . $e->getMessage()];
        }
    }

    private function dumpDatabase(string $output): array
    {
        $connection = config('database.connections.mysql');
        $mysqldump = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string) config('project_backup.mysqldump_path'));

        if (! is_file($mysqldump)) {
            return ['ok' => false, 'message' => 'mysqldump.exe غير موجود في المسار المضبوط.'];
        }

        $command = [
            $mysqldump,
            '--host=' . ($connection['host'] ?? '127.0.0.1'),
            '--port=' . ($connection['port'] ?? '3306'),
            '--user=' . ($connection['username'] ?? 'root'),
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--routines',
            '--triggers',
            '--no-tablespaces',
            '--set-gtid-purged=OFF',
            '--skip-lock-tables',
            (string) ($connection['database'] ?? ''),
        ];
        if (! empty($connection['password'])) {
            $command[] = '--password=' . $connection['password'];
        }

        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            $error = trim(preg_replace('/\r?\n/', ' ', $process->getErrorOutput()));
            if ($error === '') {
                $error = 'خارج بلا رسالة خطأ.';
            }

            return ['ok' => false, 'message' => 'تعذر تفريغ قاعدة البيانات: ' . mb_substr($error, 0, 220)];
        }

        $sql = $process->getOutput();
        if ($sql === '' || file_put_contents($output, $sql) === false) {
            return ['ok' => false, 'message' => 'ملف تفريغ قاعدة البيانات فارغ أو تعذر كتابته.'];
        }

        return ['ok' => true];
    }

    private function addProjectFiles(ZipArchive $zip): void
    {
        $base = base_path();
        $exclusions = (array) config('project_backup.exclusions', []);
        $backupPath = $this->backupPath();

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $full = $file->getPathname();
            $relative = str_replace(['\\', '/'], '/', substr($full, strlen($base) + 1));
            if ($relative === '' || $relative === '.') {
                continue;
            }

            $first = strtok($relative, '/');
            if (in_array($first, $exclusions, true) || in_array($relative, $exclusions, true)) {
                continue;
            }

            $normalizedBackup = str_replace(['\\', '/'], '/', $backupPath);
            if (str_starts_with(str_replace('\\', '/', $full), $normalizedBackup)) {
                continue;
            }

            if (preg_match('/\.(zip|tmp|log)$/i', $relative)) {
                continue;
            }

            if ($file->isDir()) {
                $zip->addEmptyDir($relative);
            } elseif ($file->isFile()) {
                $zip->addFile($full, $relative);
            }
        }
    }

    private function formatSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' ميجابايت';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1) . ' كيلوبايت';
        }

        return $bytes . ' بايت';
    }
}
