<?php

namespace App\Models\Admission;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Billing\Billing;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pendaftaran kunjungan / admisi pasien (`trx_admisi`).
 *
 * @property int $id
 * @property int $id_pasien
 * @property int|null $id_jenis_asuransi
 * @property string|null $no_bpjs
 * @property string|null $cara_masuk
 * @property int|null $id_asal_rujukan
 * @property string|null $asal_rujukan
 * @property string|null $keterangan
 * @property CarbonInterface|null $waktu_admisi
 * @property CarbonInterface|null $waktu_keluar
 * @property string|null $kode_booking
 * @property string|null $nama_keluarga_dekat
 * @property string|null $hubungan_keluarga_dekat
 * @property string|null $nohp_keluarga_dekat
 * @property string|null $alamat_keluarga_dekat
 * @property string|null $alasan_aps
 * @property ActiveFlag $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Patient|null $patient
 * @property-read Guarantor|null $guarantor
 * @property-read ReferralSource|null $referralSource
 * @property-read Visit|null $latestVisit
 * @property-read Queue|null $queue
 * @property-read Collection<int, Billing> $billings
 */
#[Table('trx_admisi', timestamps: false)]
#[Fillable([
    'id_pasien', 'id_rs_rujukan', 'id_spesialisasi', 'keterangan', 'waktu_admisi',
    'waktu_keluar', 'alasan_datang', 'id_jenis_asuransi', 'no_bpjs', 'cara_masuk',
    'id_asal_rujukan', 'asal_rujukan', 'status', 'cara_datang', 'kode_booking',
    'nama_keluarga_dekat', 'hubungan_keluarga_dekat', 'nohp_keluarga_dekat',
    'alamat_keluarga_dekat', 'alasan_aps', 'created_at',
])]
final class Admission extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'admisi/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_pasien' => 'integer',
            'id_jenis_asuransi' => 'integer',
            'id_asal_rujukan' => 'integer',
            'id_user' => 'integer',
            'waktu_admisi' => 'datetime',
            'waktu_keluar' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'status' => ActiveFlag::class,
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    /** @return BelongsTo<Patient, $this> */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'id_pasien');
    }

    /** @return BelongsTo<Guarantor, $this> */
    public function guarantor(): BelongsTo
    {
        return $this->belongsTo(Guarantor::class, 'id_jenis_asuransi');
    }

    /** @return BelongsTo<ReferralSource, $this> */
    public function referralSource(): BelongsTo
    {
        return $this->belongsTo(ReferralSource::class, 'id_asal_rujukan');
    }

    /** @return HasMany<Visit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class, 'id_admisi');
    }

    /** @return HasOne<Visit, $this> */
    public function latestVisit(): HasOne
    {
        return $this->hasOne(Visit::class, 'id_admisi')->latestOfMany('id');
    }

    /** @return HasOne<Queue, $this> */
    public function queue(): HasOne
    {
        return $this->hasOne(Queue::class, 'id_admisi')
            ->ofMany(['id' => 'max'], static function (Builder $query): void {
                $query->where('status', ActiveFlag::Active->value);
            });
    }

    /** @return HasMany<Billing, $this> */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class, 'id_admisi')
            ->where('status', '1')
            ->orderByDesc('id');
    }
}
