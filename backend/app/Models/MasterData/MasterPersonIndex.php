<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string|null $no_ktp
 * @property string|null $nama
 * @property string|null $gender
 * @property CarbonInterface|null $tgl_lahir
 * @property string|null $tempat_lahir
 * @property string|null $alamat
 * @property string|null $id_provinsi
 * @property string|null $id_kabupaten
 * @property string|null $id_kecamatan
 * @property string|null $id_kelurahan
 * @property string $no_hp
 * @property string|null $email
 * @property string|null $agama
 * @property string|null $kebangsaan
 * @property string|null $gol_darah
 * @property string|null $status_perkawinan
 * @property int|null $id_pendidikan
 * @property int|null $id_pekerjaan
 * @property string|null $jenis_person
 * @property ActiveFlag|null $status
 * @property string|null $kode_pos
 * @property string|null $alergi_obat
 * @property string|null $alergi_makanan
 * @property string|null $alergi_lainnya
 * @property string|null $ihs_id
 * @property string|null $nama_keluarga_dekat
 * @property string|null $hubungan_keluarga_dekat
 * @property string|null $nohp_keluarga_dekat
 * @property string|null $alamat_keluarga_dekat
 * @property string|null $hak_kelas
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Province|null $province
 * @property-read Regency|null $regency
 * @property-read District|null $district
 * @property-read Village|null $village
 * @property-read Education|null $education
 * @property-read Occupation|null $occupation
 */
#[Table('master_person_index', timestamps: false)]
#[Fillable([
    'no_ktp', 'nama', 'nama_ibu', 'nama_pasangan', 'gender', 'tgl_lahir',
    'tempat_lahir', 'alamat', 'id_provinsi', 'id_kabupaten', 'id_kecamatan',
    'id_kelurahan', 'no_hp', 'email', 'agama', 'kebangsaan', 'gol_darah',
    'status_perkawinan', 'id_pendidikan', 'id_pekerjaan', 'jenis_person',
    'status', 'kode_pos', 'foto', 'photo_path', 'alergi_obat', 'alergi_makanan', 'alergi_lainnya',
    'ihs_id', 'nama_keluarga_dekat', 'hubungan_keluarga_dekat',
    'nohp_keluarga_dekat', 'alamat_keluarga_dekat', 'hak_kelas',
])]
final class MasterPersonIndex extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'no_ktp' => 'string',
            'tgl_lahir' => 'date',
            'id_pendidikan' => 'integer',
            'id_pekerjaan' => 'integer',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'id_provinsi');
    }

    /** @return BelongsTo<Regency, $this> */
    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class, 'id_kabupaten');
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'id_kecamatan');
    }

    /** @return BelongsTo<Village, $this> */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'id_kelurahan');
    }

    /** @return BelongsTo<Education, $this> */
    public function education(): BelongsTo
    {
        return $this->belongsTo(Education::class, 'id_pendidikan');
    }

    /** @return BelongsTo<Occupation, $this> */
    public function occupation(): BelongsTo
    {
        return $this->belongsTo(Occupation::class, 'id_pekerjaan');
    }
}
