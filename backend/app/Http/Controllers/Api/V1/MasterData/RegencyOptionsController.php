<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\District\ListRegencyOptionsRequest;
use App\Models\MasterData\Regency;
use Illuminate\Http\JsonResponse;

final class RegencyOptionsController
{
    public function __invoke(ListRegencyOptionsRequest $request): JsonResponse
    {
        $query = Regency::query()->where('status', 1)->orderBy('nama')->orderBy('id');
        $provinceId = $request->validated('province_id');
        if ($provinceId !== null) {
            $query->where('id_provinsi', $provinceId);
        }

        return response()->json(['data' => $query->get(['id', 'nama', 'kode_kabupaten', 'id_provinsi'])
            ->map(static fn (Regency $regency): array => [
                'id' => $regency->id,
                'code' => $regency->kode_kabupaten === '' ? null : $regency->kode_kabupaten,
                'name' => $regency->nama,
                'province_id' => $regency->id_provinsi,
            ])]);
    }
}
