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
 * @property string|null $kode
 * @property string|null $parent_id
 * @property string|null $nama_spesialisasi
 * @property string|null $title
 * @property ActiveFlag $status
 * @property string|null $kode_bpjs
 * @property string|null $kode_poli_bpjs
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
#[Table('ref_spesialisasi', timestamps: false)]
#[Fillable(['kode', 'parent_id', 'nama_spesialisasi', 'title', 'status', 'kode_bpjs', 'kode_poli_bpjs'])]
final class Specialization extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/spesialisasi/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
