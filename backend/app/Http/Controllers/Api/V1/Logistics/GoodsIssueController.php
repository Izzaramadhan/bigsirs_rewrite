<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\GoodsIssue\ExportGoodsIssuesCsv;
use App\Actions\Logistics\GoodsIssue\GetGoodsIssueSummary;
use App\Actions\Logistics\GoodsIssue\QueryGoodsIssues;
use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use App\Http\Resources\Logistics\GoodsIssueResource;
use App\Models\Logistics\GoodsIssue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class GoodsIssueController
{
    public function index(ListGoodsIssuesRequest $request, QueryGoodsIssues $queryAction): AnonymousResourceCollection
    {
        return GoodsIssueResource::collection(
            $request->paginate($queryAction->handle())
        );
    }

    public function summary(ListGoodsIssuesRequest $request, GetGoodsIssueSummary $summaryAction): JsonResponse
    {
        return response()->json([
            'data' => $summaryAction->handle($request),
        ]);
    }

    public function show(GoodsIssue $goodsIssue): GoodsIssueResource
    {
        abort_if(! $goodsIssue->isPengeluaran() || $goodsIssue->status !== 1, 404);

        $goodsIssue->load(QueryGoodsIssues::relations());

        return GoodsIssueResource::make($goodsIssue);
    }

    public function export(ListGoodsIssuesRequest $request, ExportGoodsIssuesCsv $exportAction): StreamedResponse
    {
        return $exportAction->handle($request);
    }
}
