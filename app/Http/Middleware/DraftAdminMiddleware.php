<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * صلاحية أعمال الصيانة والنسخ الاحتياطي: مدير النظام أو الموظف رقم 1001.
 */
class DraftAdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();
        $allowed = $user && (
            $user->is_admin
            || (string) $user->id === '1001'
            || (string) $user->username === '1001'
        );

        if (! $allowed) {
            abort(403, 'غير مصرح لك بهذا الإجراء.');
        }

        return $next($request);
    }
}
