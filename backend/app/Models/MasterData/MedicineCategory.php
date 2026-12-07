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
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property string|null $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 */
#[Table('ref_kategori_obat', timestamps: false)]
#[Fillable(['nama', 'deskripsi', 'status'])]
final class MedicineCategory extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kategori_obat/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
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
}
