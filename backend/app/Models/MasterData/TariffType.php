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
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property string $deskripsi
 * @property string|null $kode
 * @property int $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int $id_user
 */
#[Table('ref_jenis_tarif', timestamps: false)]
#[Fillable(['nama', 'deskripsi', 'kode', 'status'])]
final class TariffType extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/jenis_tarif/';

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
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return HasMany<TariffTypeComponent, $this> */
    public function components(): HasMany
    {
        return $this->hasMany(TariffTypeComponent::class, 'id_jenis_tarif')->orderBy('id');
    }
}
