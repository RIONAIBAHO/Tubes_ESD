<?php

use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'jwt' => \App\Http\Middleware\JwtAuthenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Standarisasi error JSON tanpa membocorkan internal DB / stack trace (PRD 5.4.4).
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $ts = Carbon::now()->toIso8601String();

            if ($e instanceof ValidationException) {
                $first = collect($e->errors())->flatten()->first() ?? $e->getMessage();
                $code = str_contains(mb_strtolower($first), 'tidak mencukupi') ? 'INSUFFICIENT_STOCK' : 'VALIDATION_ERROR';

                return response()->json([
                    'status' => 'error',
                    'error_code' => $code,
                    'message' => $first,
                    'errors' => $e->errors(),
                    'timestamp' => $ts,
                ], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'UNAUTHORIZED',
                    'message' => $e->getMessage() ?: 'Autentikasi diperlukan.',
                    'timestamp' => $ts,
                ], 401);
            }

            if ($e instanceof AccessDeniedHttpException || $e instanceof AuthorizationException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 403)) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'FORBIDDEN',
                    'message' => $e->getMessage() ?: 'Anda tidak memiliki hak akses.',
                    'timestamp' => $ts,
                ], 403);
            }

            if ($e instanceof NotFoundHttpException || $e instanceof ModelNotFoundException) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'NOT_FOUND',
                    'message' => 'Data yang diminta tidak ditemukan.',
                    'timestamp' => $ts,
                ], 404);
            }

            if ($e instanceof ThrottleRequestsException) {
                return response()->json([
                    'status' => 'error',
                    'error_code' => 'RATE_LIMIT_EXCEEDED',
                    'message' => 'Terlalu banyak permintaan. Silakan coba lagi beberapa saat.',
                    'timestamp' => $ts,
                ], 429);
            }

            return response()->json([
                'status' => 'error',
                'error_code' => 'INTERNAL_SERVER_ERROR',
                'message' => 'Terjadi kesalahan pada server.',
                'timestamp' => $ts,
            ], 500);
        });
    })->create();
