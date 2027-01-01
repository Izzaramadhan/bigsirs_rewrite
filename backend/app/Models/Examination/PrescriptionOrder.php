<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\Pharmacy\PharmacyExaminationState;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Header resep obat per kunjungan (`trx_resep`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property int|null $dokter_pengirim
 * @property string|null $keterangan
 * @property string|null $status_resep
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property int $status
 * @property int|null $id_user
 * @property string $penyerahan_obat
 * @property string $dibawa_pulang
 * @property-read Visit|null $visit
 * @property-read Collection<int, PrescriptionOrderItem> $details
 */
#[Table('trx_resep', timestamps: false)]
#[Fillable([
    'id_visit', 'dokter_pengirim', 'apoteker', 'asisten_apoteker',
    'keterangan', 'detail_rujukan', 'status_resep', 'status',
    'penyerahan_obat', 'petugas_penyerahan_obat', 'naratif',
    'dibawa_pulang', 'ihs_id', 'created_at',
])]
final class PrescriptionOrder extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const string MENU_LINK = 'farmasi/';

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_resep' => 'order',
        'status' => 1,
        'penyerahan_obat' => 'Belum',
        'dibawa_pulang' => 'tidak',
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'dokter_pengirim' => 'integer',
            'apoteker' => 'integer',
            'asisten_apoteker' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'petugas_penyerahan_obat' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function senderDoctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'dokter_pengirim')->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function pharmacistEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'apoteker')->withArchived()->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function assistantPharmacistEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'asisten_apoteker')->withArchived()->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function dispensingStaffEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'petugas_penyerahan_obat')->withArchived()->withDeleted();
    }

    /** @return HasOne<PharmacyExaminationState, $this> */
    public function examinationState(): HasOne
    {
        return $this->hasOne(PharmacyExaminationState::class, 'id_resep');
    }

    /** @return HasMany<PrescriptionOrderItem, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(PrescriptionOrderItem::class, 'id_resep')->orderBy('id');
    }
}
