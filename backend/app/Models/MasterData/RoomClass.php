<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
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
 * @property string|null $harga
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int|null $id_user
 * @property string|null $kode_aplicares
 * @property string|null $kode
 * @property string|null $kode_sirs
 */
#[Table('ref_kelas', timestamps: false)]
#[Fillable(['nama', 'deskripsi', 'harga', 'kode_aplicares', 'kode', 'kode_sirs', 'status'])]
final class RoomClass extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/kelas/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'harga' => 'decimal:0',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }
}
