<?php

namespace App\Models\Examination;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat kunci idempotensi transaksi modul pemeriksaan dalam satu transaksi database.
 *
 * @property int $id
 * @property string $scope
 * @property int $id_visit
 * @property string $idempotency_key
 * @property array<string, mixed> $response_payload
 * @property int|null $id_user
 */
#[Table('examination_idempotencies')]
#[Fillable(['scope', 'id_visit', 'idempotency_key', 'response_payload', 'id_user'])]
final class ExaminationIdempotency extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'response_payload' => 'array',
            'id_user' => 'integer',
        ];
    }
}
