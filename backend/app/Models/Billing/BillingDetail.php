<?php

namespace App\Models\Billing;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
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
 * Rincian item tagihan (`trx_billing_detail`). Memakai trigger BEFORE INSERT INSERTJASPELTDK di MySQL.
 *
 * @property int $id
 * @property int|null $id_billing
 * @property string|null $jenis
 * @property int|null $ref_id
 * @property string|null $kode
 * @property string|null $nama
 * @property float|null $harga
 * @property int|null $jumlah_item
 * @property float|null $total
 * @property string|null $status_lunas
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $deleted_at
 * @property int $status
 * @property int|null $id_user
 * @property int|null $diskon
 * @property int $sub_total
 * @property int|null $id_visit
 * @property string|null $cara_bayar
 * @property int|null $ref_id_trx_tindakan
 * @property int|null $id_billing_detail_diskon
 * @property int|null $harga_jaspel
 * @property string|null $koas
 * @property int|null $ref_id_trx_lab
 * @property int|null $id_trx_resep
 * @property string|null $kode_billing
 * @property-read Billing|null $billing
 * @property-read Visit|null $visit
 * @property-read BillingDetailDiscount|null $discountRecord
 */
#[Table('trx_billing_detail', timestamps: false)]
#[Fillable([
    'id_billing', 'jenis', 'ref_id', 'kode', 'nama', 'harga', 'jumlah_item',
    'total', 'status_lunas', 'status', 'diskon', 'sub_total', 'id_visit',
    'cara_bayar', 'ref_id_trx_tindakan', 'id_billing_detail_diskon',
    'harga_jaspel', 'koas', 'ref_id_trx_lab', 'id_trx_resep', 'kode_billing',
    'created_at',
])]
final class BillingDetail extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 1,
        'sub_total' => 0,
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
            'ref_id' => 'integer',
            'harga' => 'float',
            'jumlah_item' => 'integer',
            'total' => 'float',
            'status' => 'integer',
            'id_user' => 'integer',
            'diskon' => 'integer',
            'sub_total' => 'integer',
            'id_visit' => 'integer',
            'ref_id_trx_tindakan' => 'integer',
            'id_billing_detail_diskon' => 'integer',
            'harga_jaspel' => 'integer',
            'ref_id_trx_lab' => 'integer',
            'id_trx_resep' => 'integer',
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

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<BillingDetailDiscount, $this> */
    public function discountRecord(): BelongsTo
    {
        return $this->belongsTo(BillingDetailDiscount::class, 'id_billing_detail_diskon');
    }

    /** @return HasOne<BillingItemLink, $this> */
    public function itemLink(): HasOne
    {
        return $this->hasOne(BillingItemLink::class, 'id_billing_detail');
    }
}
