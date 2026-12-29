<?php

namespace App\Models\Admission;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Polyclinic;
use App\Models\Registration\Patient;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Antrean poliklinik per admisi & kunjungan (`trx_antrian`).
 *
 * @property int $id
 * @property int $id_poliklinik
 * @property string|null $no_rm
 * @property int|null $id_dokter
 * @property string $no_antrian
 * @property CarbonInterface $tanggal
 * @property int $id_admisi
 * @property int $id_visit
 * @property string|null $dilayani
 * @property string|null $status_panggil
 * @property ActiveFlag $status
 * @property int $id_user
 * @property int|null $is_jkn
 * @property string|null $kode_booking
 * @property int|null $id_pasien
 * @property string|null $jenis_asuransi
 * @property string|null $jenis_antrian
 * @property string|null $no_bpjs
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Admission|null $admission
 * @property-read Visit|null $visit
 * @property-read Polyclinic|null $polyclinic
 * @property-read Doctor|null $doctor
 * @property-read Patient|null $patient
 */
#[Table('trx_antrian', timestamps: false)]
#[Fillable([
    'id_poliklinik', 'no_rm', 'id_dokter', 'no_antrian', 'tanggal', 'id_admisi',
    'id_visit', 'dilayani', 'status_panggil', 'status', 'is_jkn', 'kode_booking',
    'id_pasien', 'jenis_asuransi', 'jenis_antrian', 'no_bpjs', 'no_rujukan',
    'tipe_faskes', 'tipe_kunjungan', 'is_online', 'estimasi_tunggu',
    'no_antrian_pendaftaran', 'status_pakai', 'created_at',
])]
final class Queue extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_poliklinik' => 'integer',
            'id_dokter' => 'integer',
            'id_admisi' => 'integer',
            'id_visit' => 'integer',
            'id_pasien' => 'integer',
            'id_user' => 'integer',
            'is_jkn' => 'integer',
            'is_online' => 'integer',
            'estimasi_tunggu' => 'integer',
            'status_pakai' => 'integer',
            'tanggal' => 'date',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return Attribute<ActiveFlag, ActiveFlag|string|int> */
    protected function status(): Attribute
    {
        // Status 2 milik SIMRS lama tetap tersimpan sampai ada perubahan status eksplisit.
        return Attribute::make(
            get: static fn ($value) => (string) $value === '1' ? ActiveFlag::Active : ActiveFlag::Inactive,
            set: static fn ($value) => $value instanceof ActiveFlag ? $value->value : (string) $value,
        )->withoutObjectCaching();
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

    /** @return BelongsTo<Polyclinic, $this> */
    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'id_poliklinik');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }
}
