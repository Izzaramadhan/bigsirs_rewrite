<?php

namespace App\Models\Billing;

use App\Models\Admission\Visit;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Riwayat pembayaran dan pembalikan (reversal) individual per tagihan kunjungan.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_billing
 * @property int|null $id_discount_record
 * @property string $payment_number
 * @property string $receipt_number
 * @property string $payment_method
 * @property int $payment_method_code
 * @property string|null $reference_number
 * @property int $bill_total_snapshot
 * @property int $remaining_before
 * @property int $amount
 * @property int $tendered_amount
 * @property int $change_amount
 * @property int $remaining_after
 * @property CarbonInterface $payment_date
 * @property string|null $notes
 * @property string $status
 * @property int $id_user
 * @property string $cashier_name
 * @property CarbonInterface|null $reversed_at
 * @property int|null $reversed_by
 * @property string|null $reversal_reason
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Visit|null $visit
 * @property-read Billing|null $billing
 * @property-read User|null $cashier
 * @property-read User|null $reversedByUser
 */
#[Table('billing_payments', timestamps: false)]
#[Fillable([
    'id_visit', 'id_billing', 'id_discount_record', 'payment_number', 'receipt_number',
    'payment_method', 'payment_method_code', 'reference_number', 'bill_total_snapshot',
    'remaining_before', 'amount', 'tendered_amount', 'change_amount', 'remaining_after',
    'payment_date', 'notes', 'status', 'id_user', 'cashier_name', 'reversed_at',
    'reversed_by', 'reversal_reason', 'created_at', 'updated_at',
])]
final class BillingPayment extends Model
{
    public const string STATUS_POSTED = 'posted';

    public const string STATUS_REVERSED = 'reversed';

    public function isOpeningBalance(): bool
    {
        return str_starts_with((string) $this->payment_number, 'PAY-LGC-')
            || str_starts_with((string) $this->receipt_number, 'KWT-LGC-')
            || str_starts_with((string) $this->receipt_number, 'SALDO-LGC-');
    }

    /** @var array<string, int> */
    public const array METHOD_CODES = [
        'Tunai' => 1,
        'QRIS' => 2,
        'EDC' => 3,
        'Transfer' => 4,
    ];

    /** @var array<string, string> */
    public const array LEGACY_METHODS = [
        'Tunai' => 'cash',
        'QRIS' => 'qris',
        'EDC' => 'credit',
        'Transfer' => 'non tunai',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => self::STATUS_POSTED,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_billing' => 'integer',
            'id_discount_record' => 'integer',
            'payment_method_code' => 'integer',
            'bill_total_snapshot' => 'integer',
            'remaining_before' => 'integer',
            'amount' => 'integer',
            'tendered_amount' => 'integer',
            'change_amount' => 'integer',
            'remaining_after' => 'integer',
            'payment_date' => 'datetime',
            'id_user' => 'integer',
            'reversed_at' => 'datetime',
            'reversed_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Billing, $this> */
    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class, 'id_billing');
    }

    /** @return BelongsTo<User, $this> */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /** @return BelongsTo<User, $this> */
    public function reversedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }
}
