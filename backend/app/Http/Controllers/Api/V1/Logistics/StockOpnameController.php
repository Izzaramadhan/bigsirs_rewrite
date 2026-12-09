<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\StockOpname\ExportStockOpnamesCsv;
use App\Actions\Logistics\StockOpname\QueryStockOpnames;
use App\Http\Requests\Logistics\StockOpname\ListStockOpnamesRequest;
use App\Http\Resources\Logistics\StockOpnameResource;
use App\Models\Logistics\StockLog;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StockOpnameController
{
    public function index(ListStockOpnamesRequest $request, QueryStockOpnames $queryAction): AnonymousResourceCollection
    {
        return StockOpnameResource::collection(
            $request->paginate($queryAction->handle($request))
        );
    }

    public function show(StockLog $stockOpname): StockOpnameResource
    {
        abort_if($stockOpname->status !== 1, 404);

        $stockOpname->load(QueryStockOpnames::RELATIONS);
        $detail = $stockOpname->fakturDetail;
        abort_if($detail === null || $detail->status !== 1, 404);

        return StockOpnameResource::make($stockOpname);
    }

    public function export(ListStockOpnamesRequest $request, ExportStockOpnamesCsv $export): StreamedResponse
    {
        return $export->handle($request);
    }
}
