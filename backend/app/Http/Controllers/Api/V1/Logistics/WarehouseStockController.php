<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Enums\ActiveFlag;
use App\Http\Requests\Logistics\Mutation\ListWarehouseStocksRequest;
use App\Http\Resources\Logistics\WarehouseStockResource;
use App\Models\Logistics\StockLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class WarehouseStockController
{
    public function __invoke(ListWarehouseStocksRequest $request): AnonymousResourceCollection
    {
        $baseQuery = StockLog::query()
            ->select('lgs_log_stok.*')
            ->leftJoin('lgs_faktur_detail as fd', 'fd.id', '=', 'lgs_log_stok.id_lgs_faktur_detail')
            ->with([
                'warehouse:id,kode,nama',
                'fakturDetail:id,id_obat,harga_beli,ed,batch',
                'fakturDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
                'fakturDetail.medicine.unit:id,nama',
            ])
            ->where('lgs_log_stok.qty', '>', 0)
            ->where('lgs_log_stok.status', 1)
            ->whereHas('warehouse', static function (Builder $warehouse): void {
                $warehouse->where('status', ActiveFlag::Active->value);
            })
            ->whereHas('fakturDetail', static function (Builder $detail): void {
                $detail->where('status', 1)
                    ->whereHas('medicine', static function (Builder $medicine): void {
                        $medicine->where('status', '1');
                    });
            });

        $filtered = $request->applySearchAndFilters($baseQuery)
            ->orderByRaw("CASE WHEN fd.ed IS NULL OR fd.ed < '1000-01-01' THEN 1 ELSE 0 END")
            ->orderBy('fd.ed')
            ->orderBy('lgs_log_stok.id');

        return WarehouseStockResource::collection(
            $filtered->paginate($request->perPage())->withQueryString()
        );
    }
}
