<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_mutasi
 * @property int $id_lgs_faktur_detail
 * @property int $qty
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int $id_user
 * @property int $status
 * @property-read StockMutation $mutation
 * @property-read InvoiceDetail|null $fakturDetail
 * @property-read StockMutationDetailLot|null $lotAllocation
 */
#[Table('lgs_mutasi_detail', timestamps: false)]
#[Fillable([
    'id_mutasi',
    'id_lgs_faktur_detail',
    'qty',
    'status',
])]
final class StockMutationDetail extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mutasi' => 'integer',
            'id_lgs_faktur_detail' => 'integer',
            'qty' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StockMutation, $this> */
    public function mutation(): BelongsTo
    {
        return $this->belongsTo(StockMutation::class, 'id_mutasi');
    }

    /** @return BelongsTo<InvoiceDetail, $this> */
    public function fakturDetail(): BelongsTo
    {
        return $this->belongsTo(InvoiceDetail::class, 'id_lgs_faktur_detail')->withDeleted();
    }

    /** @return HasOne<StockMutationDetailLot, $this> */
    public function lotAllocation(): HasOne
    {
        return $this->hasOne(StockMutationDetailLot::class, 'id_mutasi_detail');
    }
}
