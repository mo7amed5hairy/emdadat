<?php

namespace App\Http\Middleware;

use App\Http\Controllers\DraftController;
use App\Services\ProjectBackupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * أول طلب GET بعد الوقت المحدد يوميًا يُشغّل الصيانة والنسخ الاحتياطي
 * بعد إرسال الرد (defer)، ومرة واحدة فقط في اليوم.
 */
class RunAutomaticMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || ! auth()->check()) {
            return $response;
        }

        if (! (bool) config('project_backup.enabled', true)) {
            return $response;
        }

        $dailyAt = (string) config('project_backup.daily_at', '02:30');
        if (now()->format('H:i') < $dailyAt) {
            return $response;
        }

        $key = 'project_backup:ran:' . now()->toDateString();
        if (! Cache::add($key, true, now()->addDay())) {
            return $response;
        }

        defer(function () {
            try {
                app(DraftController::class)->cleanup();
            } catch (Throwable $e) {
                Log::error('[project-backup] cleanup failed: ' . $e->getMessage());
            }

            try {
                app(ProjectBackupService::class)->create();
            } catch (Throwable $e) {
                Log::error('[project-backup] automatic backup failed: ' . $e->getMessage());
            }
        }, 'project-automatic-maintenance');

        return $response;
    }
}
