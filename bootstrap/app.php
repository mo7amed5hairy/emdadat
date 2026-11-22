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

        /* رسائل تحقق عربية واضحة بدل "validation.required (and 4 more errors)". */
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $messages = [];
            foreach ($e->errors() as $fieldErrors) {
                foreach ((array) $fieldErrors as $message) {
                    if ($message !== '' && ! in_array($message, $messages, true)) {
                        $messages[] = $message;
                    }
                }
            }

            return response()->json([
                'message' => $messages
                    ? implode(' ', array_slice($messages, 0, 3))
                    : 'البيانات المدخلة غير صحيحة، حاول مرة أخرى.',
                'errors' => $e->errors(),
            ], 422);
        });

        /*
         * في Laravel 13 يتم تحويل TokenMismatchException إلى HttpException(419) قبل استدعاء
         * الـ render callbacks، لذلك نلتقط الحالة 419 من HttpException مباشرة.
         */
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, Request $request) {
            $status = $e->getStatusCode();

            if ($status !== 419) {
                if (! $request->expectsJson() || preg_match('/[\x{0600}-\x{06FF}]/u', $e->getMessage())) {
                    return null;
                }

                $arabic = [
                    400 => 'البيانات المرسلة غير صحيحة.',
                    401 => 'انتهت الجلسة، سجّل الدخول مرة أخرى.',
                    403 => 'غير مصرح لك بهذا الإجراء.',
                    404 => 'الصفحة أو السجل المطلوب غير موجود.',
                    405 => 'هذا الإجراء غير مسموح.',
                    429 => 'تم إرسال طلبات كثيرة، حاول بعد قليل.',
                    500 => 'حدث خطأ في الخادم، حاول مرة أخرى لاحقًا.',
                ];

                return response()->json([
                    'message' => $arabic[$status] ?? 'تعذر تنفيذ الطلب، حاول مرة أخرى.',
                ], $status, $e->getHeaders());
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
