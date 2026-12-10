<?php

namespace App\Models\Billing;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan diskon & pembayaran checklist per tagihan (`trx_billing_detail_diskon`).
 *
 * @property int $id
 * @property int|null $id_billing
 * @property int|null $diskon_total
 * @property int|null $harga_total
 * @property int|null $total_bayar
 * @property int|null $sisa_bayar
 * @property string|null $catatan
 * @property string|null $status
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int|null $id_user
 * @property int|null $checklist_ke
 * @property string|null $cara_bayar
 * @property CarbonInterface|null $tgl_transaksi
 * @property string|null $no_invoice
 * @property-read Billing|null $billing
 */
#[Table('trx_billing_detail_diskon', timestamps: false)]
#[Fillable([
    'id_billing', 'diskon_total', 'harga_total', 'total_bayar', 'sisa_bayar',
    'catatan', 'status', 'checklist_ke', 'cara_bayar', 'tgl_transaksi',
    'no_invoice', 'created_at',
])]
final class BillingDetailDiscount extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => '1',
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_billing' => 'integer',
            'diskon_total' => 'integer',
            'harga_total' => 'integer',
            'total_bayar' => 'integer',
            'sisa_bayar' => 'integer',
            'id_user' => 'integer',
            'checklist_ke' => 'integer',
            'tgl_transaksi' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Billing, $this> */
    public function billing(): BelongsTo
    {
        return $this->belongsTo(Billing::class, 'id_billing');
    }
}
