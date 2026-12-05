<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\ServiceType\ListServiceTypeOptionsRequest;
use App\Models\MasterData\ServiceType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class ServiceTypeOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListServiceTypeOptionsRequest $request): JsonResponse
    {
        $query = ServiceType::query()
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
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('tipe'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $serviceTypes = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'nama', 'tipe']);

        return response()->json(['data' => $serviceTypes->map(static fn (ServiceType $serviceType): array => [
            'id' => $serviceType->id,
            'name' => (string) ($serviceType->nama ?? ''),
            'type' => ($serviceType->tipe === null || $serviceType->tipe === '') ? null : $serviceType->tipe,
        ])]);
    }
}
