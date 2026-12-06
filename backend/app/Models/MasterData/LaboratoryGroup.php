<?php

namespace App\Models\MasterData;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $nama
 * @property int|null $id_kategori_lab
 * @property string|null $deskripsi
 * @property float|null $harga
 * @property float|null $diskon
 * @property string|null $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property float|null $harga_jaspel
 * @property string|null $loinc_code
 * @property string|null $loinc_url
 * @property string|null $snomed_code
 * @property string|null $snomed_url
 * @property-read LaboratoryCategory|null $category
 * @property-read Collection<int, LaboratoryItem> $items
 * @property-read Collection<int, LaboratoryGroupItem> $groupItems
 */
#[Table('ref_grup_lab', timestamps: false)]
#[Fillable(['nama', 'id_kategori_lab', 'deskripsi', 'harga', 'diskon', 'status', 'harga_jaspel', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url'])]
final class LaboratoryGroup extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/grup_lab/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kategori_lab' => 'integer',
            'harga' => 'float',
            'diskon' => 'float',
            'harga_jaspel' => 'float',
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

    /** @return BelongsTo<LaboratoryCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LaboratoryCategory::class, 'id_kategori_lab');
    }

    /** @return HasMany<LaboratoryGroupItem, $this> */
    public function groupItems(): HasMany
    {
        return $this->hasMany(LaboratoryGroupItem::class, 'id_grup')->orderBy('id');
    }

    /** @return BelongsToMany<LaboratoryItem, $this, LaboratoryGroupItem> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(
            LaboratoryItem::class,
            'map_grup_item_lab',
            'id_grup',
            'id_item',
        )
            ->using(LaboratoryGroupItem::class)
            ->where('map_grup_item_lab.deleted_at', DeletedMarker::ZERO)
            ->orderBy('map_grup_item_lab.id');
    }
}
