<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Terjadi ketika versi tiket yang dikirim klien sudah kedaluwarsa
 * (admin lain lebih dulu menyimpan perubahan).
 */
class TicketConflictException extends RuntimeException
{
    public function render($request): JsonResponse|Response
    {
        $message = $this->getMessage() ?: 'Tiket sudah diubah admin lain. Muat ulang halaman.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => $message,
                'code' => 'conflict',
            ], 409);
        }

        return response()->view('errors.409', ['message' => $message], 409);
    }
}
