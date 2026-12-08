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

    /**
     * Sidik jari versi status paket beserta rincian item aktifnya untuk deteksi edit bersamaan.
     *
     * @param  Collection<int, MedicinePackageItem>|null  $itemsOverride
     */
    public function stateVersion(?Collection $itemsOverride = null): string
    {
        $items = $itemsOverride ?? ($this->relationLoaded('items')
            ? $this->items
            : $this->items()->get());

        $payload = [
            'id' => $this->id,
            'nama' => $this->nama,
            'harga' => $this->harga,
            'jumlah' => $this->jumlah,
            'deskripsi' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'status' => $this->status?->value,
            'items' => $items
                ->sortBy('id')
                ->values()
                ->map(static fn (MedicinePackageItem $item): array => [
                    'id' => $item->id,
                    'id_ref_obat' => $item->id_ref_obat,
                    'jumlah' => $item->jumlah,
                    'sub_total' => $item->sub_total,
                    'status' => $item->status?->value,
                ])
                ->all(),
        ];

        return hash('sha256', (string) json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
