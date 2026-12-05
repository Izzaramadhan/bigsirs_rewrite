<?php

namespace App\Models\MasterData;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $id_provinsi
 * @property string $nama
 * @property string $kode_kabupaten
 * @property int $status
 * @property-read Province|null $province
 */
#[Table('ref_kabupaten', timestamps: false)]
#[Fillable(['id', 'id_provinsi', 'nama', 'kode_kabupaten', 'status'])]
final class Regency extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kabupaten/';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'id_provinsi');
    }
}
