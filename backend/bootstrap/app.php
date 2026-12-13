<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
        $isApi = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen($isApi);

        // 422 Validation errors (clean field messages, zero stack trace)
        $exceptions->render(function (ValidationException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                $firstError = collect($e->errors())->flatten()->first()
                    ?? 'Please check the highlighted fields and try again.';

                return response()->json([
                    'success' => false,
                    'error_code' => 'VALIDATION_ERROR',
                    'message' => $firstError,
                    'errors' => $e->errors(),
                ], $e->status);
            }
        });

        // 401 Unauthenticated
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'UNAUTHENTICATED',
                    'message' => 'Session expired or unauthorized. Please sign in again.',
                ], 401);
            }
        });

        // 403 Forbidden
        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'FORBIDDEN',
                    'message' => 'You do not have permission to perform this action.',
                ], 403);
            }
        });

        // 404 Not Found
        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'NOT_FOUND',
                    'message' => 'The requested resource or endpoint could not be found.',
                ], 404);
            }
        });

        // 405 Method Not Allowed
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'METHOD_NOT_ALLOWED',
                    'message' => 'This HTTP method is not supported for this endpoint.',
                ], 405);
            }
        });

        // 429 Rate Limit
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'TOO_MANY_REQUESTS',
                    'message' => 'Too many requests. Please wait a moment and try again.',
                ], 429);
            }
        });

        // 409 Unique Constraint Conflict (never leak SQL)
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                Log::warning('Unique constraint violation on API request', [
                    'path' => $request->path(),
                    'code' => $e->getCode(),
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'CONFLICT',
                    'message' => 'A record with these details already exists.',
                ], 409);
            }
        });

        // 500 Database Query Error (never leak SQL, table names, or host)
        $exceptions->render(function (QueryException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                Log::error('Database query error on API request', [
                    'path' => $request->path(),
                    'code' => $e->getCode(),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'DATABASE_ERROR',
                    'message' => 'A temporary database error occurred. Please try again shortly.',
                ], 500);
            }
        });

        // 503 Database Connection Error (never leak PDO / socket / credentials)
        $exceptions->render(function (\PDOException $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                Log::error('Database connection error on API request', [
                    'path' => $request->path(),
                    'code' => $e->getCode(),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'DATABASE_UNAVAILABLE',
                    'message' => 'Database service is currently unavailable. Please try again shortly.',
                ], 503);
            }
        });

        // Fallback for any other unhandled server exception
        $exceptions->render(function (\Throwable $e, Request $request) use ($isApi) {
            if ($isApi($request)) {
                if ($e instanceof HttpExceptionInterface) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'HTTP_ERROR',
                        'message' => $e->getMessage() ?: 'Request could not be completed.',
                    ], $e->getStatusCode());
                }

                Log::error('Unhandled API exception', [
                    'path' => $request->path(),
                    'exception' => get_class($e),
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'SERVER_ERROR',
                    'message' => 'Something went wrong while processing your request. Please try again.',
                ], 500);
            }
        });
    })->create();
