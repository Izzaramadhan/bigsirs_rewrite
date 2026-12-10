<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\RadiologyGroup;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detail pemeriksaan grup radiologi (`trx_rad_detail`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int|null $id_trx_rad
 * @property int|null $id_grup_rad
 * @property string|null $keterangan
 * @property int|null $status_pemeriksaan
 * @property int $interpretasi
 * @property string|null $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property-read RadiologyOrder|null $radiologyOrder
 * @property-read RadiologyGroup|null $group
 */
#[Table('trx_rad_detail', timestamps: false)]
#[Fillable([
    'id_trx_rad', 'id_grup_rad', 'keterangan', 'status_pemeriksaan',
    'interpretasi', 'status', 'created_at',
])]
final class RadiologyOrderItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'interpretasi' => 0,
        'status' => '1',
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_trx_rad' => 'integer',
            'id_grup_rad' => 'integer',
            'status_pemeriksaan' => 'integer',
            'interpretasi' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<RadiologyOrder, $this> */
    public function radiologyOrder(): BelongsTo
    {
        return $this->belongsTo(RadiologyOrder::class, 'id_trx_rad');
    }

    /** @return BelongsTo<RadiologyGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(RadiologyGroup::class, 'id_grup_rad')->withDeleted();
    }
}
