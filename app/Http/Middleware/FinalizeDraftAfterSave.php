<?php

namespace App\Http\Middleware;

use App\Models\Draft;
use App\Support\DraftClosure;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * بعد نجاح أي طلب حفظ فعلي يحمل X-Draft-UUID، يُغلق المسودة المقابلة
 * ويُسجَّل في حارس الإغلاق. لا يُعيد تنفيذ أي منطق حفظ.
 */
class FinalizeDraftAfterSave
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') || ! auth()->check() || $request->is('drafts/*')) {
            return $response;
        }

        $uuid = (string) $request->header('X-Draft-UUID', '');
        if ($uuid === '' || ! Str::isUuid($uuid)) {
            return $response;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 300) {
            return $response;
        }

        if ($response instanceof JsonResponse) {
            $body = $response->getData(true);
            if (($body['success'] ?? false) !== true && ($body['ok'] ?? false) !== true) {
                return $response;
            }
        }

        $draft = Draft::query()
            ->forUser((int) auth()->id())
            ->where('uuid', $uuid)
            ->pending()
            ->first();

        if ($draft) {
            $draft->update([
                'status' => Draft::STATUS_FINALIZED,
                'finalized_at' => now(),
                'payload' => [],
            ]);
            DraftClosure::close((int) $draft->user_id, $uuid, 'saved');
        }

        return $response;
    }
}
