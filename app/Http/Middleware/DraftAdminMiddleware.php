<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * صلاحية أعمال الصيانة والنسخ الاحتياطي: المستخدم admin فقط.
 */
class DraftAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = auth()->user()?->isSystemAdmin() === true;

        if (! $allowed) {
            abort(403, 'غير مصرح لك بهذا الإجراء.');
        }

        return $next($request);
    }
}
