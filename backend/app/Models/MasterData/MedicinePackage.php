<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $nama
 * @property int|null $harga
 * @property int|null $jumlah
 * @property string|null $deskripsi
 * @property ActiveFlag|null $status
 * @property float|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property string|null $id_user
 * @property-read Collection<int, MedicinePackageItem> $items
 */
#[Table('ref_paket_obat', timestamps: false)]
#[Fillable(['nama', 'harga', 'jumlah', 'deskripsi', 'status', 'created_at'])]
final class MedicinePackage extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/master_paket_obat/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'jumlah' => 'integer',
            'status' => ActiveFlag::class,
            'created_at' => 'float',
            'updated_at' => 'datetime',
        ];
    }

    /** @return HasMany<MedicinePackageItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MedicinePackageItem::class, 'id_ref_paket_obat')->orderBy('id');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }
}
