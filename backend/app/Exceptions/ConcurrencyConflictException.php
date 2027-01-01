<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Konflik perubahan data bersamaan (HTTP 409) agar frontend meminta petugas memuat ulang data terbaru.
 */
final class ConcurrencyConflictException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $currentVersion = null,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'current_version' => $this->currentVersion,
        ], 409);
    }
}
