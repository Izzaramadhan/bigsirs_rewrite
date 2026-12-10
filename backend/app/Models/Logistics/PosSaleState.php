<?php

namespace App\Models\Logistics;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_lgs_pengeluaran
 * @property string $status
 * @property string|null $payment_method
 * @property string|null $cancel_reason
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $cancelled_at
 */
#[Table('lgs_pos_sale_states', key: 'id_lgs_pengeluaran', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable(['id_lgs_pengeluaran', 'status', 'payment_method', 'cancel_reason', 'completed_at', 'cancelled_at'])]
final class PosSaleState extends Model
{
    public const DRAFT = 'draft';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const PAYMENT_METHODS = ['tunai', 'non_tunai'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
