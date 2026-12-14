<?php

namespace App\Models\Logistics;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_lgs_pengeluaran_detail
 * @property float $unit_price
 */
#[Table('lgs_goods_issue_item_prices', key: 'id_lgs_pengeluaran_detail', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable(['id_lgs_pengeluaran_detail', 'unit_price'])]
final class GoodsIssueItemPrice extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['unit_price' => 'float'];
    }
}
