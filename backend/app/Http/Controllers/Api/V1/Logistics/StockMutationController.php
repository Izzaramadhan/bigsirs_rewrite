<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\Mutation\ExportStockMutationsCsv;
use App\Actions\Logistics\Mutation\GetStockMutationSummary;
use App\Actions\Logistics\Mutation\SaveStockMutation;
use App\Http\Requests\Logistics\Mutation\ListStockMutationsRequest;
use App\Http\Requests\Logistics\Mutation\ReasonStockMutationRequest;
use App\Http\Requests\Logistics\Mutation\StoreStockMutationRequest;
use App\Http\Resources\Logistics\StockMutationResource;
use App\Models\Logistics\StockMutation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StockMutationController
{
    public function index(ListStockMutationsRequest $request): AnonymousResourceCollection
    {
        return StockMutationResource::collection(
            $request->paginate(StockMutation::query()->where('status', 1)->with(SaveStockMutation::RELATIONS))
        );
    }

    public function summary(ListStockMutationsRequest $request, GetStockMutationSummary $getSummary): JsonResponse
    {
        return response()->json([
            'data' => $getSummary->handle($request),
        ]);
    }

    public function show(StockMutation $mutation): StockMutationResource
    {
        abort_if($mutation->status !== 1, 404);

        return StockMutationResource::make($mutation->load(SaveStockMutation::RELATIONS));
    }

    public function store(StoreStockMutationRequest $request, SaveStockMutation $save): JsonResponse
    {
        $result = $save->handleIdempotent(
            $request->toColumns(),
            $request->itemInputs(),
            (int) ($request->user()->id ?? 0),
            $request->idempotencyKey(),
            $request->idempotencyFingerprint(),
        );

        $response = StockMutationResource::make($result['mutation'])
            ->response()
            ->setStatusCode($result['replayed'] ? 200 : 201);

        if ($result['replayed']) {
            $response->header('Idempotent-Replayed', 'true');
        }

        return $response;
    }

    public function update(StoreStockMutationRequest $request, StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->update($mutation->id, $request->toColumns(), $request->itemInputs()));
    }

    public function destroy(StockMutation $mutation, SaveStockMutation $save): Response
    {
        $save->delete($mutation->id);

        return response()->noContent();
    }

    public function submit(StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->submit($mutation->id));
    }

    public function approve(StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->approve($mutation->id));
    }

    public function reject(ReasonStockMutationRequest $request, StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->reject($mutation->id, (string) $request->validated('reason')));
    }

    public function ship(StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->ship($mutation->id));
    }

    public function receive(StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->receive($mutation->id));
    }

    public function cancel(ReasonStockMutationRequest $request, StockMutation $mutation, SaveStockMutation $save): StockMutationResource
    {
        return StockMutationResource::make($save->cancel($mutation->id, (string) $request->validated('reason')));
    }

    public function reverse(ReasonStockMutationRequest $request, StockMutation $mutation, SaveStockMutation $save): JsonResponse
    {
        $result = $save->reverse($mutation->id, (string) $request->validated('reason'));

        return StockMutationResource::make($result['reversal'])
            ->response()
            ->setStatusCode($result['replayed'] ? 200 : 201);
    }

    public function export(ListStockMutationsRequest $request, ExportStockMutationsCsv $export): StreamedResponse
    {
        return $export->handle($request);
    }
}
