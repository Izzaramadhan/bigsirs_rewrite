<?php

namespace App\Actions\Logistics\StockOpname;

use App\Http\Requests\Logistics\StockOpname\ListStockOpnamesRequest;
use App\Models\Logistics\StockLog;
use Illuminate\Database\Eloquent\Builder;

final class QueryStockOpnames
{
    /** @var array<int, string> */
    public const RELATIONS = [
        'warehouse:id,kode,nama',
        'editor:id,nama',
        'fakturDetail:id,id_lgs_faktur,id_obat,harga_beli,ed,batch,status',
        'fakturDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
        'fakturDetail.medicine.unit:id,nama',
    ];

    /**
     * @return Builder<StockLog>
     */
    public function handle(ListStockOpnamesRequest $request): Builder
    {
        $query = StockLog::query()
            ->with(self::RELATIONS)
            ->where('status', 1)
            ->whereHas('fakturDetail', static function (Builder $detail): void {
                $detail->where('status', 1);
            });

        if ($request->shouldHideZeroStock()) {
            $query->where('qty', '>', 0);
        }

        return $query;
    }
}
