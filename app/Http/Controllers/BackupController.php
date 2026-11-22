<?php

namespace App\Http\Controllers;

use App\Services\ProjectBackupService;
use Illuminate\Http\JsonResponse;

class BackupController extends Controller
{
    public function status(ProjectBackupService $service): JsonResponse
    {
        return response()->json(['ok' => true, 'status' => $service->status()]);
    }

    public function now(ProjectBackupService $service): JsonResponse
    {
        $result = $service->create();

        return response()->json($result, ! empty($result['ok']) ? 200 : 422);
    }

    public function external(ProjectBackupService $service): JsonResponse
    {
        $result = $service->copyExternal();

        return response()->json($result, ! empty($result['ok']) ? 200 : 422);
    }
}
