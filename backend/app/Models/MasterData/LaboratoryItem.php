<?php

namespace App\Models\MasterData;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Support\Editor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $nama
 * @property string|null $standar_normal
 * @property string|null $satuan
 * @property string|null $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property string|null $id_user
 * @property string|null $lionic_code
 * @property string|null $lionic_name
 * @property string|null $lionic_link
 */
#[Table('ref_item_lab', timestamps: false)]
#[Fillable(['nama', 'standar_normal', 'satuan', 'status', 'lionic_code', 'lionic_name', 'lionic_link'])]
final class LaboratoryItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/item_lab/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, mixed> */
    public function editorColumns(): array
    {
        return [
            'id_user' => (string) Editor::id(),
            'updated_at' => $this->freshTimestampString(),
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => 'string',
            'id_user' => 'string',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === '1';
    }
}
