<?php

namespace App\Models\Logistics;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_mutasi
 * @property string $status
 * @property CarbonInterface|null $submitted_at
 * @property int|null $submitted_by
 * @property CarbonInterface|null $approved_at
 * @property int|null $approved_by
 * @property CarbonInterface|null $shipped_at
 * @property int|null $shipped_by
 * @property CarbonInterface|null $received_at
 * @property int|null $received_by
 * @property CarbonInterface|null $rejected_at
 * @property int|null $rejected_by
 * @property string|null $reject_reason
 * @property CarbonInterface|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 * @property int|null $reversed_mutation_id
 * @property int|null $reversal_mutation_id
 * @property string|null $reversal_reason
 * @property-read User|null $submitter
 * @property-read User|null $approver
 * @property-read User|null $shipper
 * @property-read User|null $receiver
 * @property-read User|null $rejector
 * @property-read User|null $canceller
 */
#[Table('lgs_mutasi_states', key: 'id_mutasi', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable([
    'id_mutasi',
    'status',
    'submitted_at',
    'submitted_by',
    'approved_at',
    'approved_by',
    'shipped_at',
    'shipped_by',
    'received_at',
    'received_by',
    'rejected_at',
    'rejected_by',
    'reject_reason',
    'cancelled_at',
    'cancelled_by',
    'cancel_reason',
    'reversed_mutation_id',
    'reversal_mutation_id',
    'reversal_reason',
])]
final class StockMutationState extends Model
{
    public const DRAFT = 'draft';

    public const PENDING_APPROVAL = 'pending_approval';

    public const APPROVED = 'approved';

    public const SHIPPED = 'shipped';

    public const RECEIVED = 'received';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public const HISTORICAL = 'historical';

    public const ALL_STATUSES = [
        self::DRAFT,
        self::PENDING_APPROVAL,
        self::APPROVED,
        self::SHIPPED,
        self::RECEIVED,
        self::REJECTED,
        self::CANCELLED,
        self::HISTORICAL,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mutasi' => 'integer',
            'submitted_at' => 'datetime',
            'submitted_by' => 'integer',
            'approved_at' => 'datetime',
            'approved_by' => 'integer',
            'shipped_at' => 'datetime',
            'shipped_by' => 'integer',
            'received_at' => 'datetime',
            'received_by' => 'integer',
            'rejected_at' => 'datetime',
            'rejected_by' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_by' => 'integer',
            'reversed_mutation_id' => 'integer',
            'reversal_mutation_id' => 'integer',
        ];
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::DRAFT => 'Draf',
            self::PENDING_APPROVAL => 'Menunggu Persetujuan',
            self::APPROVED => 'Disetujui',
            self::SHIPPED => 'Dikirim',
            self::RECEIVED => 'Diterima',
            self::REJECTED => 'Ditolak',
            self::CANCELLED => 'Dibatalkan',
            default => 'Historis',
        };
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function shipper(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shipped_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function rejector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by')->withDeleted();
    }
}
