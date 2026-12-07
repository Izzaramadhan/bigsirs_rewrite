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
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $id_kategori_rad
 * @property int|null $id_tipe_rad
 * @property int|null $id_ref_jenis_kegiatan
 * @property string|null $nama
 * @property int|null $harga
 * @property int|null $harga_interpretasi
 * @property string|null $deskripsi
 * @property int $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int $id_user
 * @property string|null $loinc_code
 * @property string|null $loinc_url
 * @property-read RadiologyCategory|null $category
 * @property-read RadiologyType|null $type
 * @property-read ActivityType|null $activityType
 * @property-read Collection<int, RadiologyItemGroup> $itemGroups
 * @property-read Collection<int, RadiologyGroupItemGroup> $groupItemGroups
 */
#[Table('ref_grup_rad', timestamps: false)]
#[Fillable(['id_kategori_rad', 'id_tipe_rad', 'id_ref_jenis_kegiatan', 'nama', 'harga', 'harga_interpretasi', 'deskripsi', 'status', 'loinc_code', 'loinc_url'])]
final class RadiologyGroup extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/grup_rad/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kategori_rad' => 'integer',
            'id_tipe_rad' => 'integer',
            'id_ref_jenis_kegiatan' => 'integer',
            'harga' => 'integer',
            'harga_interpretasi' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }

    /** @return BelongsTo<RadiologyCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RadiologyCategory::class, 'id_kategori_rad')->withDefault();
    }

    /** @return BelongsTo<RadiologyType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(RadiologyType::class, 'id_tipe_rad')->withDefault();
    }

    /** @return BelongsTo<ActivityType, $this> */
    public function activityType(): BelongsTo
    {
        return $this->belongsTo(ActivityType::class, 'id_ref_jenis_kegiatan')->withDefault();
    }

    /** @return HasMany<RadiologyGroupItemGroup, $this> */
    public function groupItemGroups(): HasMany
    {
        return $this->hasMany(RadiologyGroupItemGroup::class, 'id_grup_rad')->orderBy('id');
    }

    /** @return BelongsToMany<RadiologyItemGroup, $this, RadiologyGroupItemGroup> */
    public function itemGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            RadiologyItemGroup::class,
            'map_grup_kelompok_rad',
            'id_grup_rad',
            'id_kelompok_rad',
        )
            ->using(RadiologyGroupItemGroup::class)
            ->where('map_grup_kelompok_rad.status', ActiveFlag::Active->value)
            ->where('map_grup_kelompok_rad.deleted_at', DeletedMarker::ZERO)
            ->orderBy('map_grup_kelompok_rad.id');
    }
}
