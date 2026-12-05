<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Village\ListVillageOptionsRequest;
use App\Models\MasterData\Village;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class VillageOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListVillageOptionsRequest $request): JsonResponse
    {
        $query = Village::query()
            ->with(['district:id,id_kabupaten,nama', 'district.regency:id,nama'])
            ->where('status', 1)
            ->orderBy('nama')
            ->orderBy('id');

        $districtId = $request->validated('district_id');
        if ($districtId !== null) {
            $query->where('id_kecamatan', $districtId);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode_kelurahan'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('district', function (Builder $district) use ($grammar, $pattern, $escape): void {
                        $district->whereRaw($grammar->wrap($district->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $villages = $query->paginate(ListRequest::MAX_PER_PAGE, ['id', 'kode_kelurahan', 'id_kecamatan', 'nama'])
            ->through(static fn (Village $village): array => [
                'id' => $village->id,
                'code' => ($village->kode_kelurahan === null || $village->kode_kelurahan === '') ? null : $village->kode_kelurahan,
                'name' => $village->nama,
                'district_id' => $village->id_kecamatan,
                'district_name' => $village->district?->nama,
                'regency_id' => $village->district?->id_kabupaten,
                'regency_name' => $village->district?->regency?->nama,
            ]);

        return response()->json([
            'data' => $villages->items(),
            'meta' => [
                'current_page' => $villages->currentPage(),
                'last_page' => $villages->lastPage(),
            ],
        ]);
    }
}
