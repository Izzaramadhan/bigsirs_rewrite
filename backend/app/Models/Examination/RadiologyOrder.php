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
 * Permintaan pemeriksaan radiologi (`trx_rad`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int|null $id_visit
 * @property int|null $dokter_pengirim
 * @property string|null $status_pemeriksaan
 * @property string|null $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property-read Visit|null $visit
 * @property-read Collection<int, RadiologyOrderItem> $details
 */
#[Table('trx_rad', timestamps: false)]
#[Fillable([
    'id_visit', 'dokter_pengirim', 'dokter_rad', 'radiografer',
    'keterangan', 'detail_rujukan', 'status_pemeriksaan', 'status',
    'waktu_periksa', 'catatan', 'ihs_id', 'accession_number', 'created_at',
])]
final class RadiologyOrder extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status_pemeriksaan' => 'proses',
        'status' => '1',
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'dokter_pengirim' => 'integer',
            'dokter_rad' => 'integer',
            'radiografer' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'waktu_periksa' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return HasMany<RadiologyOrderItem, $this> */
    public function details(): HasMany
    {
        return $this->hasMany(RadiologyOrderItem::class, 'id_trx_rad')->orderBy('id');
    }
}
