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
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_kategori_obat
 * @property string|null $kode
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property string|null $expired_date
 * @property int|null $id_satuan_obat
 * @property int|null $harga_beli
 * @property int|null $harga_jual
 * @property int|null $stok
 * @property string|null $tipe
 * @property string|null $tipe_gen
 * @property string|null $tipe_for
 * @property string $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property int|null $id_obat_jalur_masuk
 * @property string|null $fungsi
 * @property int|null $id_generik
 * @property int|null $id_golongan
 * @property string|null $kode_bpjs
 * @property int $is_bpjs
 * @property string|null $kode_kfa
 */
#[Table('ref_obat', timestamps: false)]
#[Fillable([
    'id_kategori_obat',
    'kode',
    'nama',
    'deskripsi',
    'id_satuan_obat',
    'id_obat_jalur_masuk',
    'fungsi',
    'id_generik',
    'id_golongan',
    'kode_kfa',
    'status',
])]
final class Medicine extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/obat/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kategori_obat' => 'integer',
            'id_satuan_obat' => 'integer',
            'id_obat_jalur_masuk' => 'integer',
            'id_generik' => 'integer',
            'id_golongan' => 'integer',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
            'stok' => 'integer',
            'is_bpjs' => 'integer',
            'status' => 'string',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === '1';
    }

    /** @return BelongsTo<MedicineUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(MedicineUnit::class, 'id_satuan_obat');
    }

    /** @return BelongsTo<MedicineCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(MedicineCategory::class, 'id_kategori_obat');
    }

    /** @return BelongsTo<MedicineClassification, $this> */
    public function classification(): BelongsTo
    {
        return $this->belongsTo(MedicineClassification::class, 'id_golongan');
    }

    /** @return BelongsTo<MedicineRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(MedicineRoute::class, 'id_obat_jalur_masuk');
    }

    /** @return BelongsTo<GenericMedicine, $this> */
    public function generic(): BelongsTo
    {
        return $this->belongsTo(GenericMedicine::class, 'id_generik');
    }
}
