<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_ref_paket_obat
 * @property int|null $id_ref_obat
 * @property int|null $jumlah
 * @property int|null $sub_total
 * @property ActiveFlag|null $status
 * @property string|null $created_at
 * @property string|null $updated_at
 * @property int|null $id_user
 * @property-read MedicinePackage|null $package
 * @property-read Medicine|null $medicine
 */
#[Table('map_paket_obat', timestamps: false)]
#[Fillable(['id_ref_paket_obat', 'id_ref_obat', 'jumlah', 'sub_total', 'status'])]
final class MedicinePackageItem extends Model implements MarksDeletedRows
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
            'id_ref_paket_obat' => 'integer',
            'id_ref_obat' => 'integer',
            'jumlah' => 'integer',
            'sub_total' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
        ];
    }

    /** @return BelongsTo<MedicinePackage, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(MedicinePackage::class, 'id_ref_paket_obat');
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'id_ref_obat')->withDeleted();
    }
}
