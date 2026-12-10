<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Permintaan pemeriksaan laboratorium (`trx_lab`). Memakai deleted_at = NULL.
 *
 * @property int $id
 * @property int|null $id_visit
 * @property int|null $dokter_pengirim
 * @property string $status_pemeriksaan
 * @property int|null $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Visit|null $visit
 * @property-read Collection<int, LabOrderItem> $details
 */
#[Table('trx_lab', timestamps: false)]
#[Fillable([
    'id_visit', 'dokter_pengirim', 'dokter_lab', 'laboran',
    'keterangan', 'detail_rujukan', 'status_pemeriksaan', 'resume',
    'status', 'no_register', 'jenis', 'ihs_id', 'created_at',
])]
final class LabOrder extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_pemeriksaan' => 'proses',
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
            'id_visit' => 'integer',
            'dokter_pengirim' => 'integer',
            'dokter_lab' => 'integer',
            'laboran' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return HasMany<LabOrderItem, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(LabOrderItem::class, 'id_trx_lab')->orderBy('id');
    }
}
