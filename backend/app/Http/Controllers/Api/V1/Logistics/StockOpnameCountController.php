<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\StockOpname\SaveStockOpnameCount;
use App\Http\Requests\Logistics\StockOpname\ApplyStockOpnameCountRequest;
use App\Http\Requests\Logistics\StockOpname\ListStockOpnameCountsRequest;
use App\Http\Requests\Logistics\StockOpname\SaveStockOpnameCountRequest;
use App\Http\Resources\Logistics\StockOpnameCountResource;
use App\Models\Logistics\StockOpnameCount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class StockOpnameCountController
{
    public function index(ListStockOpnameCountsRequest $request): AnonymousResourceCollection
    {
        return StockOpnameCountResource::collection(
            $request->paginate(StockOpnameCount::query()->with(StockOpnameCountResource::RELATIONS))
        );
    }

    public function show(StockOpnameCount $count): StockOpnameCountResource
    {
        return StockOpnameCountResource::make($count->load(StockOpnameCountResource::RELATIONS));
    }

    public function store(SaveStockOpnameCountRequest $request, SaveStockOpnameCount $save): JsonResponse
    {
        $count = $save->create((int) $request->validated('stock_id'), $request->toColumns());

        return $this->show($count)->response()->setStatusCode(201);
    }

    public function update(SaveStockOpnameCountRequest $request, StockOpnameCount $count, SaveStockOpnameCount $save): StockOpnameCountResource
    {
        return $this->show($save->update($count->id, (int) $request->validated('version'), $request->toColumns()));
    }

    public function apply(ApplyStockOpnameCountRequest $request, StockOpnameCount $count, SaveStockOpnameCount $save): StockOpnameCountResource
    {
        return $this->show($save->apply($count->id, (int) $request->validated('version')));
    }

    public function destroy(StockOpnameCount $count, SaveStockOpnameCount $save): Response
    {
        $save->delete($count->id);

        return response()->noContent();
    }
}
