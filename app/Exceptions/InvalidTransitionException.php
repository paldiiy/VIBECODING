<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Terjadi ketika permintaan tidak sesuai state machine tiket.
 */
class InvalidTransitionException extends RuntimeException
{
    public function render($request): JsonResponse|Response
    {
        $message = $this->getMessage() ?: 'Perubahan status tidak diizinkan.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'code' => 'invalid_transition',
            ], 422);
        }

        return response()->view('errors.422', ['message' => $message], 422);
    }
}
