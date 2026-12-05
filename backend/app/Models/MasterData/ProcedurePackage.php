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
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property-read Collection<int, ProcedurePackageItem> $items
 */
#[Table('ref_paket_tindakan', timestamps: false)]
#[Fillable(['nama', 'status'])]
final class ProcedurePackage extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/paket_tindakan/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return HasMany<ProcedurePackageItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ProcedurePackageItem::class, 'id_ref_paket_tindakan')->orderBy('id');
    }
}
