<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_lgs_faktur_detail
 * @property int $id_gudang
 * @property int $qty
 * @property CarbonInterface $tanggal_transaksi
 * @property float $harga_jual
 * @property CarbonInterface $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property int $id_user
 * @property int $status
 * @property-read InvoiceDetail|null $invoiceDetail
 * @property-read InvoiceDetail|null $fakturDetail
 * @property-read Warehouse|null $warehouse
 * @property-read User|null $editor
 */
#[Table('lgs_log_stok', timestamps: false)]
#[Fillable([
    'id_lgs_faktur_detail',
    'id_gudang',
    'qty',
    'tanggal_transaksi',
    'harga_jual',
    'status',
])]
final class StockLog extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const OPNAME_MENU_LINK = 'logistik/stok_opname/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_lgs_faktur_detail' => 'integer',
            'id_gudang' => 'integer',
            'qty' => 'integer',
            'tanggal_transaksi' => 'datetime',
            'harga_jual' => 'float',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kolom updated_at pada lgs_log_stok bertipe DATE di skema SIMRS asli.
     *
     * @return array<string, mixed>
     */
    public function editorColumns(): array
    {
        return [
            'id_user' => Editor::id(),
            'updated_at' => $this->freshTimestamp()->toDateString(),
        ];
    }

    /**
     * Kolom deleted_at pada lgs_log_stok bertipe DATE di skema SIMRS asli.
     *
     * @return array<string, mixed>
     */
    public function softDeleteColumns(): array
    {
        return [
            $this->getDeletedAtColumn() => $this->freshTimestamp()->toDateString(),
            ...$this->editorColumns(),
        ];
    }

    /** @return BelongsTo<InvoiceDetail, $this> */
    public function invoiceDetail(): BelongsTo
    {
        return $this->belongsTo(InvoiceDetail::class, 'id_lgs_faktur_detail')->withDeleted();
    }

    /** @return BelongsTo<InvoiceDetail, $this> */
    public function fakturDetail(): BelongsTo
    {
        return $this->invoiceDetail();
    }

    public function posSaleUnitPrice(): float
    {
        $detail = $this->relationLoaded('fakturDetail') ? $this->fakturDetail : null;
        $medicine = $detail !== null && $detail->relationLoaded('medicine') ? $detail->medicine : null;

        return round($this->harga_jual > 0 ? $this->harga_jual : max(0, $medicine->harga_jual ?? 0), 2);
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'id_gudang')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }
}
