<?php

namespace App\Models\Logistics;

use App\Models\MasterData\Employee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_lgs_pengeluaran
 * @property int|null $customer_id
 * @property string $status
 * @property string|null $payment_method
 * @property float|null $paid_amount
 * @property float|null $change_amount
 * @property string|null $cancel_reason
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $cancelled_at
 * @property-read Employee|null $customer
 */
#[Table('lgs_pos_sale_states', key: 'id_lgs_pengeluaran', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable(['id_lgs_pengeluaran', 'customer_id', 'status', 'payment_method', 'paid_amount', 'change_amount', 'cancel_reason', 'completed_at', 'cancelled_at'])]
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
            'customer_id' => 'integer',
            'paid_amount' => 'float',
            'change_amount' => 'float',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'customer_id')->withArchived();
    }
}
