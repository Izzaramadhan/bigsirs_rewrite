<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Database\Factories\MasterData\PolyclinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris SIMRS lama bisa memakai NULL maupun tanggal nol untuk penanda aktif.
 *
 * @property int $id
 * @property string|null $kode
 * @property int|null $id_gudang
 * @property string $nama
 * @property PolyclinicServiceType|null $jenis
 * @property string|null $deskripsi
 * @property bool $tampil
 * @property bool|null $tampil_online
 * @property ActiveFlag $status
 * @property string|null $kode_bpjs
 * @property int|null $kuota
 * @property int|null $kuota_jkn
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Warehouse|null $warehouse
 */
#[Table('ref_poliklinik', timestamps: false)]
#[Fillable([
    'kode', 'id_gudang', 'nama', 'jenis', 'deskripsi', 'tampil', 'status_gudang',
    'status', 'kode_bpjs', 'kuota', 'kuota_jkn', 'tampil_online', 'tampil_antrian',
])]
final class Polyclinic extends Model implements MarksDeletedRows
{
    /** @use HasFactory<PolyclinicFactory> */
    use HasDeletedMarker, HasFactory, TracksEditor;

    public const MENU_LINK = 'masterdata/poliklinik/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_gudang' => 'integer',
            'jenis' => PolyclinicServiceType::class,
            'tampil' => 'boolean',
            'tampil_online' => 'boolean',
            'status' => ActiveFlag::class,
            'kuota' => 'integer',
            'kuota_jkn' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'id_gudang');
    }
}
