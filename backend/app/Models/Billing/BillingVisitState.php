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
 * Status siklus hidup tagihan per kunjungan pada modul Billing Rawat Jalan Rewrite.
 *
 * @property int $id
 * @property int $id_visit
 * @property int|null $id_billing
 * @property string $bill_status
 * @property CarbonInterface|null $confirmed_at
 * @property int|null $confirmed_by
 * @property string $guarantor_claim_status
 * @property CarbonInterface|null $guarantor_verified_at
 * @property int|null $guarantor_verified_by
 * @property string|null $guarantor_notes
 * @property CarbonInterface|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property int $version
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Visit|null $visit
 * @property-read Billing|null $billing
 * @property-read User|null $confirmedByUser
 * @property-read User|null $guarantorVerifiedByUser
 * @property-read User|null $cancelledByUser
 */
#[Table('billing_visit_states', timestamps: false)]
#[Fillable([
    'id_visit', 'id_billing', 'bill_status', 'confirmed_at', 'confirmed_by',
    'guarantor_claim_status', 'guarantor_verified_at', 'guarantor_verified_by',
    'guarantor_notes', 'cancelled_at', 'cancelled_by', 'cancellation_reason',
    'version', 'created_at', 'updated_at',
])]
final class BillingVisitState extends Model
{
    public const string STATUS_OPEN = 'open';

    public const string STATUS_CONFIRMED = 'confirmed';

    public const string STATUS_CANCELLED = 'cancelled';

    public const string CLAIM_NOT_REQUIRED = 'not_required';

    public const string CLAIM_PENDING = 'pending';

    public const string CLAIM_VERIFIED = 'verified';

    public const string CLAIM_REJECTED = 'rejected';

    /** @var array<string, mixed> */
    protected $attributes = [
        'bill_status' => self::STATUS_OPEN,
        'guarantor_claim_status' => self::CLAIM_NOT_REQUIRED,
        'version' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_billing' => 'integer',
            'confirmed_at' => 'datetime',
            'confirmed_by' => 'integer',
            'guarantor_verified_at' => 'datetime',
            'guarantor_verified_by' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_by' => 'integer',
            'version' => 'integer',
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
    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function guarantorVerifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guarantor_verified_by');
    }

    /** @return BelongsTo<User, $this> */
    public function cancelledByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
