<?php

namespace App\Models\Logistics;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_mutasi_detail
 * @property int $id_lgs_log_stok_asal
 * @property float $harga_satuan
 * @property CarbonInterface|null $created_at
 * @property-read StockMutationDetail $mutationDetail
 * @property-read StockLog|null $sourceStockLog
 */
#[Table('lgs_mutasi_detail_lots', timestamps: false)]
#[Fillable([
    'id_mutasi_detail',
    'id_lgs_log_stok_asal',
    'harga_satuan',
    'created_at',
])]
final class StockMutationDetailLot extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mutasi_detail' => 'integer',
            'id_lgs_log_stok_asal' => 'integer',
            'harga_satuan' => 'float',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StockMutationDetail, $this> */
    public function mutationDetail(): BelongsTo
    {
        return $this->belongsTo(StockMutationDetail::class, 'id_mutasi_detail');
    }

    /** @return BelongsTo<StockLog, $this> */
    public function sourceStockLog(): BelongsTo
    {
        return $this->belongsTo(StockLog::class, 'id_lgs_log_stok_asal')->withDeleted();
    }
}
