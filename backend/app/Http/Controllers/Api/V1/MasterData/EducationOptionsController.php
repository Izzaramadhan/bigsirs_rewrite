<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Education\ListEducationOptionsRequest;
use App\Models\MasterData\Education;
use Illuminate\Http\JsonResponse;

final class EducationOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListEducationOptionsRequest $request): JsonResponse
    {
        $query = Education::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('pendidikan')
            ->orderBy('id');

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->whereRaw($grammar->wrap($query->qualifyColumn('pendidikan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
        }

        $educations = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'pendidikan']);

        return response()->json(['data' => $educations->map(static fn (Education $education): array => [
            'id' => $education->id,
            'name' => $education->pendidikan,
        ])]);
    }
}
