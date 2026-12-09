<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Medicine;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_lgs_faktur
 * @property int $id_obat
 * @property int $qty
 * @property float $harga_beli
 * @property string|null $diskon
 * @property string $ed
 * @property string $batch
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int $id_user
 * @property int|null $status
 * @property int|null $qty_send
 * @property int|null $repackaged_status
 * @property-read Invoice $invoice
 * @property-read Medicine|null $medicine
 * @property-read StockLog|null $stockLog
 */
#[Table('lgs_faktur_detail', timestamps: false)]
#[Fillable([
    'id_lgs_faktur',
    'id_obat',
    'qty',
    'harga_beli',
    'diskon',
    'ed',
    'batch',
    'status',
    'qty_send',
    'repackaged_status',
])]
final class InvoiceDetail extends Model implements MarksDeletedRows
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
            'id_lgs_faktur' => 'integer',
            'id_obat' => 'integer',
            'qty' => 'integer',
            'harga_beli' => 'float',
            'qty_send' => 'integer',
            'repackaged_status' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'id_lgs_faktur');
    }

    /** @return BelongsTo<Medicine, $this> */
    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'id_obat')->withDeleted();
    }

    /** @return HasOne<StockLog, $this> */
    public function stockLog(): HasOne
    {
        return $this->hasOne(StockLog::class, 'id_lgs_faktur_detail')->orderBy('id');
    }

    /** @return HasMany<StockLog, $this> */
    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class, 'id_lgs_faktur_detail');
    }

    public function parsedDiscount(): float
    {
        if ($this->diskon === null) {
            return 0.0;
        }

        $normalized = str_replace(',', '.', trim((string) $this->diskon));

        return is_numeric($normalized) ? max(0.0, (float) $normalized) : 0.0;
    }

    /**
     * Data lama SIMRS sesekali menyimpan diskon pecahan desimal (mis. '0,5' untuk 50%)
     * ketika header lgs_faktur.diskon bernilai 0, sedangkan penulisan baru menyimpan nominal rupiah.
     *
     * @return array{discount_type: 'nominal'|'percentage', discount: float, discount_amount: float, subtotal: float}
     */
    public function discountBreakdown(?float $headerDiscount = null): array
    {
        $gross = (float) $this->qty * (float) $this->harga_beli;
        $raw = $this->parsedDiscount();

        if (($headerDiscount === null || $headerDiscount === 0.0) && $raw > 0.0 && $raw < 1.0) {
            $discountAmount = round(min($gross, $gross * $raw), 2);

            return [
                'discount_type' => 'percentage',
                'discount' => round($raw * 100, 4),
                'discount_amount' => $discountAmount,
                'subtotal' => round(max(0.0, $gross - $discountAmount), 2),
            ];
        }

        $discountAmount = round(min($gross, $raw), 2);

        return [
            'discount_type' => 'nominal',
            'discount' => $discountAmount,
            'discount_amount' => $discountAmount,
            'subtotal' => round(max(0.0, $gross - $discountAmount), 2),
        ];
    }
}
