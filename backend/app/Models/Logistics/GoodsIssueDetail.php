<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_lgs_pengeluaran
 * @property int $id_lgs_log_stok
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int $id_user
 * @property int $status
 * @property float|null $jumlah
 * @property-read GoodsIssue|null $goodsIssue
 * @property-read StockLog|null $stockLog
 * @property-read User|null $editor
 * @property-read PosSaleItemPrice|null $posSalePrice
 * @property-read GoodsIssueItemPrice|null $goodsIssuePrice
 */
#[Table('lgs_pengeluaran_detail', timestamps: false)]
#[Fillable([
    'id_lgs_pengeluaran',
    'id_lgs_log_stok',
    'status',
    'jumlah',
])]
final class GoodsIssueDetail extends Model implements MarksDeletedRows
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
            'id_lgs_pengeluaran' => 'integer',
            'id_lgs_log_stok' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'jumlah' => 'float',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<GoodsIssue, $this> */
    public function goodsIssue(): BelongsTo
    {
        return $this->belongsTo(GoodsIssue::class, 'id_lgs_pengeluaran');
    }

    /** @return BelongsTo<StockLog, $this> */
    public function stockLog(): BelongsTo
    {
        return $this->belongsTo(StockLog::class, 'id_lgs_log_stok')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }

    /** @return HasOne<PosSaleItemPrice, $this> */
    public function posSalePrice(): HasOne
    {
        return $this->hasOne(PosSaleItemPrice::class, 'id_lgs_pengeluaran_detail');
    }

    public function recordedPosSalePrice(): ?float
    {
        return $this->relationLoaded('posSalePrice') ? $this->posSalePrice?->unit_price : null;
    }

    /** @return HasOne<GoodsIssueItemPrice, $this> */
    public function goodsIssuePrice(): HasOne
    {
        return $this->hasOne(GoodsIssueItemPrice::class, 'id_lgs_pengeluaran_detail');
    }

    public function recordedGoodsIssuePrice(): ?float
    {
        return $this->relationLoaded('goodsIssuePrice') ? $this->goodsIssuePrice?->unit_price : null;
    }

    /**
     * Satukan aturan harga satuan di daftar, detail, ringkasan, dan ekspor CSV:
     * prioritaskan harga_jual pada baris lgs_log_stok (> 0) lalu ref_obat.harga_jual (> 0).
     */
    public function resolveUnitPrice(): float
    {
        $stockLog = $this->relationLoaded('stockLog') ? $this->stockLog : null;
        $unitPrice = $stockLog !== null ? (float) $stockLog->harga_jual : 0.0;

        if ($unitPrice <= 0.0 && $stockLog !== null && $stockLog->relationLoaded('fakturDetail')) {
            $fakturDetail = $stockLog->fakturDetail;
            $medicine = $fakturDetail !== null && $fakturDetail->relationLoaded('medicine')
                ? $fakturDetail->medicine
                : null;

            if ($medicine !== null) {
                $unitPrice = (float) ($medicine->harga_jual ?? 0.0);
            }
        }

        return max(0.0, $unitPrice);
    }
}
