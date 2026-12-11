<?php

namespace App\Models\Billing;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Audit trail perubahan tagihan, item, diskon, verifikasi, pembayaran, dan pembatalan.
 *
 * @property int $id
 * @property int $id_visit
 * @property int|null $id_billing
 * @property string $entity_type
 * @property int|null $entity_id
 * @property string $action
 * @property string|null $reason
 * @property array<string, mixed>|null $before_values
 * @property array<string, mixed>|null $after_values
 * @property int|null $id_user
 * @property string|null $actor_name
 * @property CarbonInterface $created_at
 */
#[Table('billing_audit_logs', timestamps: false)]
#[Fillable([
    'id_visit', 'id_billing', 'entity_type', 'entity_id', 'action',
    'reason', 'before_values', 'after_values', 'id_user', 'actor_name',
    'created_at',
])]
final class BillingAuditLog extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_billing' => 'integer',
            'entity_id' => 'integer',
            'before_values' => 'array',
            'after_values' => 'array',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
