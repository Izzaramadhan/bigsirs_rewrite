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
 * @property string|null $tipe
 * @property string|null $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property int|null $id_user
 * @property string|null $loinc_code
 * @property string|null $loinc_url
 * @property string|null $snomed_code
 * @property string|null $snomed_url
 */
#[Table('ref_kategori_lab', timestamps: false)]
#[Fillable(['nama', 'deskripsi', 'tipe', 'status', 'loinc_code', 'loinc_url', 'snomed_code', 'snomed_url'])]
final class LaboratoryCategory extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kategori_lab/';

    /** @var array<int, string> */
    public const TYPES = ['lab klinik', 'lab gigi'];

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
