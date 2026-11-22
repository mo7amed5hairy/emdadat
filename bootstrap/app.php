<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'screens' => \App\Http\Middleware\RestrictToPermittedScreens::class,
            'draft.admin' => \App\Http\Middleware\DraftAdminMiddleware::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\NoCache::class,
            \App\Http\Middleware\FinalizeDraftAfterSave::class,
            \App\Http\Middleware\RunAutomaticMaintenance::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * في Laravel 13 يتم تحويل TokenMismatchException إلى HttpException(419) قبل استدعاء
         * الـ render callbacks، لذلك نلتقط الحالة 419 من HttpException مباشرة.
         */
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'انتهت صلاحية الصفحة، حدّث الصفحة وحاول مرة أخرى.'], 419);
            }

            /*
             * لا نطرد المستخدم المسجل خارج البرنامج بسبب توكن CSRF قديم فقط.
             * نعيده لنفس الصفحة لتحميل توكن جديد، أما الزائر غير المسجل فيذهب لتسجيل الدخول.
             */
            if (auth()->check()) {
                return redirect()->back()->with('error', 'انتهت صلاحية الصفحة، حدّث الصفحة وحاول مرة أخرى.');
            }

            return redirect()->route('login')->with('error', 'انتهت صلاحية الجلسة، سجّل الدخول مرة أخرى.');
        });
    })->create();
