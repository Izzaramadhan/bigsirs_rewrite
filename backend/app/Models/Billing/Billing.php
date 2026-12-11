<?php

namespace App\Models\Billing;

use App\Enums\DeletedMarker;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Header tagihan pasien (`trx_billing`). Memakai deleted_at = NULL untuk baris aktif.
 *
 * @property int $id
 * @property int $id_admisi
 * @property int|null $id_visit
 * @property int|null $id_user
 * @property string|null $no_invoice
 * @property CarbonInterface|null $tgl_transaksi
 * @property int|null $cara_bayar
 * @property string|null $catatan
 * @property int|null $kembali
 * @property int|null $bayar
 * @property string $status_lunas
 * @property int|null $total_bayar
 * @property string $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int|null $diskon
 * @property-read Admission|null $admission
 * @property-read Visit|null $visit
 * @property-read Collection<int, BillingDetail> $details
 * @property-read Collection<int, BillingDetailDiscount> $discountRecords
 */
#[Table('trx_billing', timestamps: false)]
#[Fillable([
    'id_admisi', 'id_visit', 'no_invoice', 'tgl_transaksi', 'cara_bayar',
    'catatan', 'kembali', 'bayar', 'status_lunas', 'total_bayar',
    'status', 'diskon', 'created_at',
])]
final class Billing extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const string MENU_LINK = 'billing/';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_lunas' => 'belum bayar',
        'status' => '1',
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_admisi' => 'integer',
            'id_visit' => 'integer',
            'id_user' => 'integer',
            'tgl_transaksi' => 'date',
            'cara_bayar' => 'integer',
            'kembali' => 'integer',
            'bayar' => 'integer',
            'total_bayar' => 'integer',
            'diskon' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === '1';
    }

    /** @return BelongsTo<Admission, $this> */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'id_admisi');
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return HasMany<BillingDetail, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(BillingDetail::class, 'id_billing')->orderBy('id');
    }

    /** @return HasMany<BillingDetailDiscount, $this> */
    public function discountRecords(): HasMany
    {
        return $this->hasMany(BillingDetailDiscount::class, 'id_billing')->orderBy('id');
    }

    /** @return HasOne<BillingVisitState, $this> */
    public function visitState(): HasOne
    {
        return $this->hasOne(BillingVisitState::class, 'id_billing');
    }

    /** @return HasMany<BillingPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(BillingPayment::class, 'id_billing')->orderByDesc('id');
    }

    /** @return HasMany<BillingAuditLog, $this> */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(BillingAuditLog::class, 'id_billing')->orderByDesc('id');
    }
}
