<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\DietType\ListDietTypeOptionsRequest;
use App\Models\MasterData\DietType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class DietTypeOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListDietTypeOptionsRequest $request): JsonResponse
    {
        $query = DietType::query()
            ->where('status', ActiveFlag::Active)
            ->orderBy('nama')
            ->orderBy('id');

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $dietTypes = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'nama', 'deskripsi']);

        return response()->json(['data' => $dietTypes->map(static fn (DietType $dietType): array => [
            'id' => $dietType->id,
            'name' => $dietType->nama,
            'description' => ($dietType->deskripsi === null || $dietType->deskripsi === '') ? null : $dietType->deskripsi,
        ])]);
    }
}
