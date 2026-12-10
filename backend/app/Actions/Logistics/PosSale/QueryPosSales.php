<?php

namespace App\Actions\Logistics\PosSale;

use App\Actions\Logistics\GoodsIssue\QueryGoodsIssues;
use App\Models\Logistics\GoodsIssue;
use Illuminate\Database\Eloquent\Builder;

final class QueryPosSales
{
    /**
     * @return array<int|string, mixed>
     */
    public static function relations(): array
    {
        return [...QueryGoodsIssues::relations(), 'posSaleState', 'items.posSalePrice'];
    }

    /**
     * @return Builder<GoodsIssue>
     */
    public function handle(): Builder
    {
        return GoodsIssue::query()
            ->posSale()
            ->where('status', 1)
            ->with(self::relations());
    }
}
