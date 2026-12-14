<?php

namespace App\Models\Billing;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tautan eksplisit antara baris `trx_billing_detail` dengan sumber order klinis / biaya tambahan.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_billing
 * @property int $id_billing_detail
 * @property string $source_table
 * @property int|null $source_id
 * @property int|null $source_group_id
 * @property bool $excluded_from_bill
 * @property string|null $exclusion_scope
 * @property string|null $charge_reason
 * @property CarbonInterface|null $confirmed_at
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read BillingDetail|null $detail
 */
#[Table('billing_item_links', timestamps: false)]
#[Fillable([
    'id_visit', 'id_billing', 'id_billing_detail', 'source_table', 'source_id',
    'source_group_id', 'excluded_from_bill', 'exclusion_scope', 'charge_reason',
    'confirmed_at', 'created_by', 'created_at', 'updated_at',
])]
final class BillingItemLink extends Model
{
    public const string EXCLUSION_ITEM = 'item';

    public const string EXCLUSION_BILL = 'bill';

    /** @var array<string, mixed> */
    protected $attributes = [
        'excluded_from_bill' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_billing' => 'integer',
            'id_billing_detail' => 'integer',
            'source_id' => 'integer',
            'source_group_id' => 'integer',
            'excluded_from_bill' => 'boolean',
            'confirmed_at' => 'datetime',
            'created_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<BillingDetail, $this> */
    public function detail(): BelongsTo
    {
        return $this->belongsTo(BillingDetail::class, 'id_billing_detail');
    }
}
