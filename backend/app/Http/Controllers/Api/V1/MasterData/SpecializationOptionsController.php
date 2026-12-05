<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Doctor\ListSpecializationOptionsRequest;
use App\Models\MasterData\Specialization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class SpecializationOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListSpecializationOptionsRequest $request): JsonResponse
    {
        $query = Specialization::query()
            ->orderBy('nama_spesialisasi')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $query->where('status', $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive);
        } elseif (! $request->has('is_active')) {
            $query->where('status', ActiveFlag::Active);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama_spesialisasi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $specializations = $query->paginate(ListRequest::MAX_PER_PAGE, ['id', 'kode', 'nama_spesialisasi', 'title', 'status'])
            ->through(static fn (Specialization $spec): array => [
                'id' => $spec->id,
                'code' => ($spec->kode === null || $spec->kode === '') ? null : $spec->kode,
                'name' => $spec->nama_spesialisasi,
                'title' => $spec->title,
                'is_active' => $spec->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $specializations->items(),
            'meta' => [
                'current_page' => $specializations->currentPage(),
                'last_page' => $specializations->lastPage(),
            ],
        ]);
    }
}
