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
 * Referensi asal rujukan SIMRS (`ref_asal_rujukan`).
 *
 * @property int $id
 * @property string|null $kode
 * @property string|null $nama
 * @property string|null $alamat
 * @property int $status
 * @property int|null $is_inacbg
 * @property string|null $kode_inacbg
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Table('ref_asal_rujukan', timestamps: false)]
#[Fillable(['kode', 'nama', 'alamat', 'status', 'is_inacbg', 'kode_inacbg'])]
final class ReferralSource extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/asal_rujukan/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'is_inacbg' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }
}
