<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\Mutation\ExportStockMutationsCsv;
use App\Actions\Logistics\Mutation\GetStockMutationSummary;
use App\Actions\Logistics\Mutation\SaveStockMutation;
use App\Http\Requests\Logistics\Mutation\ListStockMutationsRequest;
use App\Http\Requests\Logistics\Mutation\StoreStockMutationRequest;
use App\Http\Resources\Logistics\StockMutationResource;
use App\Models\Logistics\StockMutation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StockMutationController
{
    public function index(ListStockMutationsRequest $request): AnonymousResourceCollection
    {
        return StockMutationResource::collection(
            $request->paginate(StockMutation::query()->with(SaveStockMutation::RELATIONS))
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

    public function export(ListStockMutationsRequest $request, ExportStockMutationsCsv $export): StreamedResponse
    {
        return $export->handle($request);
    }
}
