<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\LetterType\ListLetterTypeOptionsRequest;
use App\Models\MasterData\LetterType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class LetterTypeOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListLetterTypeOptionsRequest $request): JsonResponse
    {
        $query = LetterType::query()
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

        $letterTypes = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'nama', 'deskripsi', 'resource']);

        return response()->json(['data' => $letterTypes->map(static fn (LetterType $letterType): array => [
            'id' => $letterType->id,
            'name' => $letterType->nama,
            'description' => ($letterType->deskripsi === null || $letterType->deskripsi === '') ? null : $letterType->deskripsi,
            'legacy_resource' => ($letterType->resource === null || $letterType->resource === '') ? null : $letterType->resource,
        ])]);
    }
}
