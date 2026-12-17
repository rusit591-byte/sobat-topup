<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\PakaiTokenJikaAda;
use App\Http\Middleware\VerifyWebhookSignature;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'webhook.signature' => VerifyWebhookSignature::class,
            'token.opsional' => PakaiTokenJikaAda::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* dibalas JSON (bukan redirect / halaman HTML).
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // Pesan error API dalam bahasa Indonesia, supaya aplikasi bisa langsung menampilkannya.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Silakan masuk terlebih dahulu.'], 401);
            }
        });
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Kamu tidak punya akses ke data ini.'], 403);
            }
        });
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(
                    ['message' => 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.'],
                    429,
                    $e->getHeaders(),
                );
            }
        });
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') && ($e->getMessage() === '' || str_starts_with($e->getMessage(), 'The route'))) {
                return response()->json(['message' => 'Alamat API tidak ditemukan.'], 404);
            }
        });
    })->create();
