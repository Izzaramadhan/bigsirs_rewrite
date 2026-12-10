<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Detail item/grup pemeriksaan lab (`trx_lab_detail_pemeriksaan`).
 *
 * @property int $id
 * @property int|null $id_trx_lab
 * @property int|null $id_grup_lab
 * @property int|null $id_item_lab
 * @property string|null $nama_grup_lab
 * @property int|null $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read LabOrder|null $labOrder
 * @property-read LaboratoryGroup|null $group
 * @property-read LaboratoryItem|null $item
 */
#[Table('trx_lab_detail_pemeriksaan', timestamps: false)]
#[Fillable([
    'id_trx_lab', 'id_grup_lab', 'id_item_lab', 'hasil', 'catatan',
    'keterangan', 'status_normal', 'status_pemeriksaan', 'status',
    'nama_grup_lab', 'created_at',
])]
final class LabOrderItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_normal' => '1',
        'status_pemeriksaan' => 'proses',
        'status' => 1,
        'status_kritis' => 'tidak',
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_trx_lab' => 'integer',
            'id_grup_lab' => 'integer',
            'id_item_lab' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<LabOrder, $this> */
    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'id_trx_lab');
    }

    /** @return BelongsTo<LaboratoryGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(LaboratoryGroup::class, 'id_grup_lab')->withDeleted();
    }

    /** @return BelongsTo<LaboratoryItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(LaboratoryItem::class, 'id_item_lab')->withDeleted();
    }
}
