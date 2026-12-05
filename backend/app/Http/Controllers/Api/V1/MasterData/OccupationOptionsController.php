<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Occupation\ListOccupationOptionsRequest;
use App\Models\MasterData\Occupation;
use Illuminate\Http\JsonResponse;

final class OccupationOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListOccupationOptionsRequest $request): JsonResponse
    {
        $query = Occupation::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('pekerjaan')
            ->orderBy('id');

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->whereRaw($grammar->wrap($query->qualifyColumn('pekerjaan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
        }

        $occupations = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'pekerjaan']);

        return response()->json(['data' => $occupations->map(static fn (Occupation $occupation): array => [
            'id' => $occupation->id,
            'name' => $occupation->pekerjaan,
        ])]);
    }
}
