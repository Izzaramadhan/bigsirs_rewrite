<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\PosSale\ExportPosSalesCsv;
use App\Actions\Logistics\PosSale\GetPosSaleSummary;
use App\Actions\Logistics\PosSale\QueryPosSales;
use App\Actions\Logistics\PosSale\SavePosSale;
use App\Http\Requests\Logistics\PosSale\CancelPosSaleRequest;
use App\Http\Requests\Logistics\PosSale\FinalizePosSaleRequest;
use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use App\Http\Requests\Logistics\PosSale\SavePosSaleItemRequest;
use App\Http\Requests\Logistics\PosSale\SavePosSaleRequest;
use App\Http\Resources\Logistics\PosSaleDetailResource;
use App\Http\Resources\Logistics\PosSaleResource;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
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

        $posSale->load([...QueryPosSales::relations(), 'posSaleState.customer.position']);

        return PosSaleResource::make($posSale);
    }

    public function export(ListPosSalesRequest $request, ExportPosSalesCsv $exportAction): StreamedResponse
    {
        return $exportAction->handle($request);
    }

    public function store(SavePosSaleRequest $request, SavePosSale $save): JsonResponse
    {
        $user = $request->user();
        $sale = $save->create(
            (string) $request->validated('transaction_date'),
            $request->integer('customer_id'),
            $user instanceof User ? ($user->id_pegawai ?? 0) : 0,
        );

        return $this->show($sale)->response()->setStatusCode(201);
    }

    public function update(SavePosSaleRequest $request, GoodsIssue $posSale, SavePosSale $save): PosSaleResource
    {
        return $this->show($save->update($posSale->id, (string) $request->validated('transaction_date'), $request->integer('customer_id')));
    }

    public function destroy(GoodsIssue $posSale, SavePosSale $save): Response
    {
        $save->delete($posSale->id);

        return response()->noContent();
    }

    public function finalize(FinalizePosSaleRequest $request, GoodsIssue $posSale, SavePosSale $save): PosSaleResource
    {
        $paidAmount = $request->has('paid_amount') && $request->input('paid_amount') !== null
            ? round((float) $request->validated('paid_amount'), 2)
            : null;

        return $this->show($save->finalize(
            $posSale->id,
            (string) $request->validated('payment_method'),
            $paidAmount,
        ));
    }

    public function cancel(CancelPosSaleRequest $request, GoodsIssue $posSale, SavePosSale $save): PosSaleResource
    {
        return $this->show($save->cancel($posSale->id, (string) $request->validated('reason')));
    }

    public function addItem(SavePosSaleItemRequest $request, GoodsIssue $posSale, SavePosSale $save): JsonResponse
    {
        $item = $save->addItem($posSale->id, (int) $request->validated('warehouse_stock_id'), (int) $request->validated('quantity'));

        return $this->itemResource($item)->response()->setStatusCode(201);
    }

    public function updateItem(SavePosSaleItemRequest $request, GoodsIssue $posSale, int $item, SavePosSale $save): PosSaleDetailResource
    {
        return $this->itemResource($save->updateItem($posSale->id, $item, (int) $request->validated('quantity')));
    }

    public function deleteItem(GoodsIssue $posSale, int $item, SavePosSale $save): Response
    {
        $save->deleteItem($posSale->id, $item);

        return response()->noContent();
    }

    private function itemResource(GoodsIssueDetail $item): PosSaleDetailResource
    {
        return PosSaleDetailResource::make($item->load(['posSalePrice', 'stockLog.warehouse', 'stockLog.fakturDetail.medicine.unit']));
    }
}
