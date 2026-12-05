<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Village\ListDistrictOptionsRequest;
use App\Models\MasterData\District;
use Illuminate\Http\JsonResponse;

final class DistrictOptionsController
{
    public function __invoke(ListDistrictOptionsRequest $request): JsonResponse
    {
        $query = District::query()->where('status', 1)->orderBy('nama')->orderBy('id');
        $regencyId = $request->validated('regency_id');
        if ($regencyId !== null) {
            $query->where('id_kabupaten', $regencyId);
        }

        $districts = $query->paginate(ListRequest::MAX_PER_PAGE, ['id', 'nama', 'kode_kecamatan', 'id_kabupaten'])
            ->through(static fn (District $district): array => [
                'id' => $district->id,
                'code' => $district->kode_kecamatan === '' ? null : $district->kode_kecamatan,
                'name' => $district->nama,
                'regency_id' => $district->id_kabupaten,
            ]);

        return response()->json([
            'data' => $districts->items(),
            'meta' => [
                'current_page' => $districts->currentPage(),
                'last_page' => $districts->lastPage(),
            ],
        ]);
    }
}
