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
 * @property string|null $rute_obat
 * @property string|null $obj_id
 * @property int $status
 * @property CarbonInterface $create_time
 * @property CarbonInterface|null $update_time
 * @property int|null $user_id
 */
#[Table('ref_obat_jalur_masuk', timestamps: false)]
#[Fillable(['rute_obat', 'obj_id', 'status'])]
final class MedicineRoute extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/jalur_masuk_obat/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    public function getDeletedAtColumn(): string
    {
        return 'delete_time';
    }

    public function editorColumn(): string
    {
        return 'user_id';
    }

    public function touchedAtColumn(): string
    {
        return 'update_time';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'user_id' => 'integer',
            'create_time' => 'datetime',
            'update_time' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }
}
