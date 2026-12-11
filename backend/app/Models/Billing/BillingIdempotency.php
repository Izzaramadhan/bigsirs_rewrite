<?php

namespace App\Models\Billing;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Pencatatan idempotensi transaksi modul billing dalam transaksi database yang sama.
 *
 * @property int $id
 * @property int $id_user
 * @property string $scope
 * @property int $id_visit
 * @property string $key_hash
 * @property string $request_hash
 * @property array<string, mixed> $response_payload
 * @property CarbonInterface $created_at
 */
#[Table('billing_idempotencies', timestamps: false)]
#[Fillable([
    'id_user', 'scope', 'id_visit', 'key_hash', 'request_hash',
    'response_payload', 'created_at',
])]
final class BillingIdempotency extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'id_visit' => 'integer',
            'response_payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
