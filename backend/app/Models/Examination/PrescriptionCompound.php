<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Header racikan obat (`trx_racikan`). Memakai deleted_at = NULL untuk baris aktif.
 *
 * @property int $id
 * @property string $name
 * @property int $jml_item
 * @property int|null $harga
 * @property int $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 */
#[Table('trx_racikan', timestamps: false)]
#[Fillable([
    'name', 'jml_item', 'jml_item_farmasi', 'signa', 'harga',
    'catatan', 'keterangan', 'cek_farmasi', 'approve', 'status',
    'aturan_pakai', 'dibawa_pulang', 'created_at',
])]
final class PrescriptionCompound extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'jml_item' => 1,
        'catatan' => '',
        'keterangan' => '',
        'cek_farmasi' => '0',
        'approve' => 1,
        'status' => 1,
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'jml_item' => 'integer',
            'jml_item_farmasi' => 'integer',
            'harga' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }
}
