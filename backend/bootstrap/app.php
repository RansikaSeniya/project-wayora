<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Never leak raw SQL queries, table names, or database credentials to API clients
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                Log::error('Database query error on API request', [
                    'path' => $request->path(),
                    'code' => $e->getCode(),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'message' => 'A temporary database error occurred. Please try again shortly.',
                ], 500);
            }
        });

        $exceptions->render(function (\PDOException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                Log::error('Database connection error on API request', [
                    'path' => $request->path(),
                    'code' => $e->getCode(),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Database connection is currently unavailable. Please try again shortly.',
                ], 500);
            }
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $firstError = collect($e->errors())->flatten()->first()
                    ?? 'Please check the highlighted fields and try again.';

                return response()->json([
                    'message' => $firstError,
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Session expired or unauthorized. Please sign in again.',
                ], 401);
            }
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if (($request->is('api/*') || $request->expectsJson()) && ! ($e instanceof HttpExceptionInterface)) {
                Log::error('Unhandled API exception', [
                    'path' => $request->path(),
                    'exception' => get_class($e),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'message' => 'Something went wrong while processing your request. Please try again.',
                ], 500);
            }
        });
    })->create();
