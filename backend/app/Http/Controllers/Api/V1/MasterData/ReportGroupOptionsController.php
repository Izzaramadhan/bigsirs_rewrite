<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\ReportGroup\ListReportGroupOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\ReportGroupOptionResource;
use App\Models\MasterData\ReportGroup;
use Illuminate\Http\JsonResponse;

final class ReportGroupOptionsController
{
    public function __invoke(ListReportGroupOptionsRequest $request): JsonResponse
    {
        $query = ReportGroup::query()
            ->select(['id', 'nama', 'deskripsi', 'tipe', 'type', 'status']);

        return LookupCollection::response($request->paginate($query), ReportGroupOptionResource::class, $request);
    }
}
