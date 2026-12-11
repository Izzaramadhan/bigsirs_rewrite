<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Laporan operasi IBS per kunjungan (`ibs_laporan_operasi`). Memakai deleted_at = NULL.
 *
 * @property int $id
 * @property int|null $id_visit
 * @property int|null $id_ahli_bedah
 * @property int|null $id_asisten
 * @property int|null $id_ahli_anestesi
 * @property int|null $id_perawat_anestesi
 * @property int|null $id_perawat
 * @property string|null $jenis_anestesi
 * @property string|null $diagnosa_preoperasi
 * @property string|null $diagnosa_pascaoperasi
 * @property string|null $komplikasi_operasi
 * @property string|null $jumlah_pendarahan
 * @property string|null $macam_pembedahan
 * @property string|null $macam_operasi
 * @property string|null $jaringan_yang_dieksisi_diinsisi
 * @property string|null $dikirim_untuk_pemeriksaan_ppa
 * @property CarbonInterface|null $tanggal_operasi
 * @property float|null $lama_operasi
 * @property string|null $jam_mulai_operasi
 * @property string|null $jam_selesai_operasi
 * @property string|null $laporan_operasi
 * @property int|null $id_dpjp
 * @property int|null $status
 * @property int|null $id_user
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Visit|null $visit
 * @property-read Doctor|null $surgeon
 * @property-read Doctor|null $anesthetist
 * @property-read Doctor|null $dpjp
 * @property-read Employee|null $assistant
 * @property-read Employee|null $anesthesiaNurse
 * @property-read Employee|null $nurse
 */
#[Table('ibs_laporan_operasi', timestamps: false)]
#[Fillable([
    'id_visit', 'id_ahli_bedah', 'id_asisten', 'id_ahli_anestesi',
    'id_perawat_anestesi', 'id_perawat', 'jenis_anestesi',
    'diagnosa_preoperasi', 'diagnosa_pascaoperasi', 'komplikasi_operasi',
    'jumlah_pendarahan', 'macam_pembedahan', 'macam_operasi',
    'jaringan_yang_dieksisi_diinsisi', 'dikirim_untuk_pemeriksaan_ppa',
    'tanggal_operasi', 'lama_operasi', 'jam_mulai_operasi', 'jam_selesai_operasi',
    'laporan_operasi', 'id_dpjp', 'status', 'created_at',
])]
final class SurgeryReport extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const array SURGERY_GRADES = ['khusus', 'besar', 'sedang', 'kecil', 'elective', 'emergency'];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_ahli_bedah' => 'integer',
            'id_asisten' => 'integer',
            'id_ahli_anestesi' => 'integer',
            'id_perawat_anestesi' => 'integer',
            'id_perawat' => 'integer',
            'id_dpjp' => 'integer',
            'lama_operasi' => 'float',
            'tanggal_operasi' => 'date',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function surgeon(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_ahli_bedah')->withDeleted();
    }

    /** @return BelongsTo<Doctor, $this> */
    public function anesthetist(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_ahli_anestesi')->withDeleted();
    }

    /** @return BelongsTo<Doctor, $this> */
    public function dpjp(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dpjp')->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function assistant(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_asisten')->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function anesthesiaNurse(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_perawat_anestesi')->withDeleted();
    }

    /** @return BelongsTo<Employee, $this> */
    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_perawat')->withDeleted();
    }
}
