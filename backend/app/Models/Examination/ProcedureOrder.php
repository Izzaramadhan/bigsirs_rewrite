<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Billing\BillingDetail;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\MedicalProcedure;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Transaksi tindakan per kunjungan (`trx_tindakan`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_tindakan
 * @property int|null $id_odontogram
 * @property int|null $qty
 * @property int $diskon
 * @property string $group
 * @property string|null $keterangan
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property int|null $id_user
 * @property int $status
 * @property-read Visit|null $visit
 * @property-read MedicalProcedure|null $procedure
 * @property-read Collection<int, ProcedureMedicalFee> $medicalFees
 * @property-read Collection<int, BillingDetail> $billingDetails
 */
#[Table('trx_tindakan', timestamps: false)]
#[Fillable([
    'id_visit', 'id_tindakan', 'id_odontogram', 'qty', 'diskon',
    'group', 'keterangan', 'status', 'jenis_kala', 'created_at',
])]
final class ProcedureOrder extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'qty' => 1,
        'diskon' => 0,
        'group' => 'umum',
        'status' => 1,
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_tindakan' => 'integer',
            'id_odontogram' => 'integer',
            'qty' => 'integer',
            'diskon' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<MedicalProcedure, $this> */
    public function procedure(): BelongsTo
    {
        return $this->belongsTo(MedicalProcedure::class, 'id_tindakan')->withDeleted();
    }

    /** @return BelongsTo<Odontogram, $this> */
    public function odontogram(): BelongsTo
    {
        return $this->belongsTo(Odontogram::class, 'id_odontogram')->withDeleted();
    }

    /** @return HasMany<ProcedureMedicalFee, $this> */
    public function medicalFees(): HasMany
    {
        return $this->hasMany(ProcedureMedicalFee::class, 'id_trx_tindakan')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<BillingDetail, $this> */
    public function billingDetails(): HasMany
    {
        return $this->hasMany(BillingDetail::class, 'ref_id_trx_tindakan')
            ->where('status', 1)
            ->orderBy('id');
    }
}
