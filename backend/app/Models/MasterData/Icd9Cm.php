<?php

namespace App\Models\MasterData;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property int $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int $id_user
 * @property string|null $kode_inacbg
 * @property string|null $deskripsi_inacbg
 * @property float|null $tarif_kelas1
 * @property float|null $tarif_kelas2
 * @property float|null $tarif_kelas3
 * @property float|null $tarif_rawat_jalan
 */
#[Table('ref_icd_9', timestamps: false)]
#[Fillable([
    'kode',
    'nama',
    'status',
    'kode_inacbg',
    'deskripsi_inacbg',
    'tarif_kelas1',
    'tarif_kelas2',
    'tarif_kelas3',
    'tarif_rawat_jalan',
])]
final class Icd9Cm extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/icd9/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'id_user' => 'integer',
            'tarif_kelas1' => 'float',
            'tarif_kelas2' => 'float',
            'tarif_kelas3' => 'float',
            'tarif_rawat_jalan' => 'float',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
