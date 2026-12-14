<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\GoodsIssue\ExportGoodsIssuesCsv;
use App\Actions\Logistics\GoodsIssue\GetGoodsIssueSummary;
use App\Actions\Logistics\GoodsIssue\QueryGoodsIssues;
use App\Actions\Logistics\GoodsIssue\SaveGoodsIssue;
use App\Http\Requests\Logistics\GoodsIssue\CancelGoodsIssueRequest;
use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use App\Http\Requests\Logistics\GoodsIssue\SaveGoodsIssueItemRequest;
use App\Http\Requests\Logistics\GoodsIssue\SaveGoodsIssueRequest;
use App\Http\Resources\Logistics\GoodsIssueDetailResource;
use App\Http\Resources\Logistics\GoodsIssueResource;
use App\Models\Logistics\GoodsIssue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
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

        $goodsIssue->load([...QueryGoodsIssues::relations(), 'items.goodsIssuePrice', 'goodsIssueState.recipientEmployee.person']);

        return GoodsIssueResource::make($goodsIssue);
    }

    public function export(ListGoodsIssuesRequest $request, ExportGoodsIssuesCsv $exportAction): StreamedResponse
    {
        return $exportAction->handle($request);
    }

    public function store(SaveGoodsIssueRequest $request, SaveGoodsIssue $save): JsonResponse
    {
        return $this->show($save->create($request->toColumns(), $request->recipientInputs()))->response()->setStatusCode(201);
    }

    public function update(SaveGoodsIssueRequest $request, GoodsIssue $goodsIssue, SaveGoodsIssue $save): GoodsIssueResource
    {
        return $this->show($save->update($goodsIssue->id, $request->toColumns(), $request->recipientInputs()));
    }

    public function destroy(GoodsIssue $goodsIssue, SaveGoodsIssue $save): Response
    {
        $save->delete($goodsIssue->id);

        return response()->noContent();
    }

    public function finalize(GoodsIssue $goodsIssue, SaveGoodsIssue $save): GoodsIssueResource
    {
        return $this->show($save->finalize($goodsIssue->id));
    }

    public function cancel(CancelGoodsIssueRequest $request, GoodsIssue $goodsIssue, SaveGoodsIssue $save): GoodsIssueResource
    {
        return $this->show($save->cancel($goodsIssue->id, (string) $request->validated('reason')));
    }

    public function addItem(SaveGoodsIssueItemRequest $request, GoodsIssue $goodsIssue, SaveGoodsIssue $save): JsonResponse
    {
        $item = $save->addItem(
            $goodsIssue->id,
            (int) $request->validated('warehouse_stock_id'),
            (int) $request->validated('quantity'),
            $request->has('warehouse_id') ? (int) $request->validated('warehouse_id') : null,
        );

        return GoodsIssueDetailResource::make($item->load(['goodsIssuePrice', ...QueryGoodsIssues::ITEM_RELATIONS]))->response()->setStatusCode(201);
    }

    public function updateItem(SaveGoodsIssueItemRequest $request, GoodsIssue $goodsIssue, int $item, SaveGoodsIssue $save): GoodsIssueDetailResource
    {
        $detail = $save->updateItem($goodsIssue->id, $item, (int) $request->validated('quantity'));

        return GoodsIssueDetailResource::make($detail->load(['goodsIssuePrice', ...QueryGoodsIssues::ITEM_RELATIONS]));
    }

    public function deleteItem(GoodsIssue $goodsIssue, int $item, SaveGoodsIssue $save): Response
    {
        $save->deleteItem($goodsIssue->id, $item);

        return response()->noContent();
    }
}
