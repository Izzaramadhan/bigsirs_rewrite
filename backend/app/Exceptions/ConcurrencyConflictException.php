<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Konflik perubahan data bersamaan (HTTP 409) agar frontend meminta petugas memuat ulang data terbaru.
 */
final class ConcurrencyConflictException extends RuntimeException
{
    /** @param array<string, mixed>|null $data */
    public function __construct(
        string $message,
        public readonly ?int $currentVersion = null,
        public readonly ?array $data = null,
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        $body = [
            'message' => $this->getMessage(),
            'current_version' => $this->currentVersion,
        ];
        if ($this->data !== null) {
            $body['data'] = $this->data;
        }

        return response()->json($body, 409);
    }
}
