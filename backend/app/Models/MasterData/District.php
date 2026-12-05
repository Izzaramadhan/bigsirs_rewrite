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
 * @property string $id_kabupaten
 * @property string $nama
 * @property string $kode_kecamatan
 * @property int|null $status
 * @property-read Regency|null $regency
 */
#[Table('ref_kecamatan', timestamps: false)]
#[Fillable(['id', 'id_kabupaten', 'nama', 'kode_kecamatan', 'status'])]
final class District extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kecamatan/';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => 'integer'];
    }

    /** @return BelongsTo<Regency, $this> */
    public function regency(): BelongsTo
    {
        return $this->belongsTo(Regency::class, 'id_kabupaten');
    }
}
