<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Models\MasterData\Province;
use Illuminate\Http\JsonResponse;

final class ProvinceOptionsController
{
    public function __invoke(): JsonResponse
    {
        $provinces = Province::query()->where('status', 1)->orderBy('nama')->orderBy('id')
            ->get(['id', 'nama', 'kode_provinsi']);

        return response()->json(['data' => $provinces->map(static fn (Province $province): array => [
            'id' => $province->id,
            'code' => $province->kode_provinsi,
            'name' => $province->nama,
        ])]);
    }
}
