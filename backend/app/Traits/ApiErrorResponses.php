<?php

namespace App\Traits;

use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

trait ApiErrorResponses
{
    /**
     * Return a consistent, safe JSON error response (never exposes SQL or stack traces).
     */
    protected function errorResponse(
        string $message,
        int $status = 400,
        string $errorCode = 'BAD_REQUEST',
        ?array $errors = null
    ): JsonResponse {
        $payload = [
            'success' => false,
            'error_code' => $errorCode,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Log unexpected database or server exceptions internally and return a safe JSON message.
     */
    protected function handleServerException(
        \Throwable $e,
        string $context,
        string $userMessage = 'Something went wrong while processing your request. Please try again shortly.'
    ): JsonResponse {
        if ($e instanceof UniqueConstraintViolationException) {
            Log::warning("Unique constraint conflict during {$context}", [
                'code' => $e->getCode(),
            ]);

            return $this->errorResponse(
                'A record with these details already exists.',
                409,
                'CONFLICT'
            );
        }

        if ($e instanceof QueryException || $e instanceof \PDOException) {
            Log::error("Database error during {$context}", [
                'code' => $e->getCode(),
                'exception' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            $status = $e instanceof \PDOException ? 503 : 500;
            $code = $e instanceof \PDOException ? 'DATABASE_UNAVAILABLE' : 'DATABASE_ERROR';

            return $this->errorResponse($userMessage, $status, $code);
        }

        Log::error("Unhandled error during {$context}", [
            'exception' => get_class($e),
            'error' => $e->getMessage(),
        ]);

        return $this->errorResponse($userMessage, 500, 'SERVER_ERROR');
    }
}
