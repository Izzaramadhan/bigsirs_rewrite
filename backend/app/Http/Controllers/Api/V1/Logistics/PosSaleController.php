<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\PosSale\ExportPosSalesCsv;
use App\Actions\Logistics\PosSale\GetPosSaleSummary;
use App\Actions\Logistics\PosSale\QueryPosSales;
use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use App\Http\Resources\Logistics\PosSaleResource;
use App\Models\Logistics\GoodsIssue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PosSaleController
{
    public function index(ListPosSalesRequest $request, QueryPosSales $queryAction): AnonymousResourceCollection
    {
        return PosSaleResource::collection(
            $request->paginate($queryAction->handle())
        );
    }

    public function summary(ListPosSalesRequest $request, GetPosSaleSummary $summaryAction): JsonResponse
    {
        return response()->json([
            'data' => $summaryAction->handle($request),
        ]);
    }

    public function show(GoodsIssue $posSale): PosSaleResource
    {
        abort_if(! $posSale->isPosSale() || $posSale->status !== 1, 404);

        $posSale->load(QueryPosSales::relations());

        return PosSaleResource::make($posSale);
    }

    public function export(ListPosSalesRequest $request, ExportPosSalesCsv $exportAction): StreamedResponse
    {
        return $exportAction->handle($request);
    }
}
