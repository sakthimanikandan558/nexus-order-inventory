<?php

namespace App\Exceptions;

use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class ApiExceptionRenderer
{
    public static function render(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*')) {
            return null;
        }

        if ($exception instanceof ValidationException) {
            return ApiResponse::error('Validation failed.', 422, $exception->errors());
        }

        if ($exception instanceof InsufficientStockException) {
            return ApiResponse::error($exception->getMessage(), 409, [
                'items' => $exception->stockErrors,
            ]);
        }

        if ($exception instanceof AuthenticationException) {
            return ApiResponse::error('Unauthenticated.', 401);
        }

        // Preserve deliberately generated HTTP response exceptions.
        if ($exception instanceof HttpResponseException) {
            $response = $exception->getResponse();
            $status = $response->getStatusCode();

            if ($status >= 400) {
                $headers = $response->headers->all();
                unset($headers['content-type'], $headers['content-length']);

                return ApiResponse::error(
                    $status >= 500 ? 'An unexpected server error occurred.' : 'Request could not be completed.',
                    $status,
                    headers: $headers,
                );
            }
            return $response instanceof JsonResponse ? $response : null;
        }

        if ($exception instanceof HttpExceptionInterface) {
            $status = $exception->getStatusCode();
            $message = match ($status) {
                400 => 'Bad request.',
                401 => 'Unauthenticated.',
                403 => 'Forbidden.',
                404 => 'Resource not found.',
                405 => 'Method not allowed.',
                419 => 'Session expired.',
                429 => 'Too many requests.',
                default => $status >= 500
                    ? 'An unexpected server error occurred.'
                    : 'Request could not be completed.',
            };

            return ApiResponse::error($message, $status, headers: $exception->getHeaders());
        }

        // Laravel reports the exception through its normal reporting pipeline.
        // Never expose exception traces, SQL, or credentials in an API response.
        return ApiResponse::error('An unexpected server error occurred.', 500);
    }
}
