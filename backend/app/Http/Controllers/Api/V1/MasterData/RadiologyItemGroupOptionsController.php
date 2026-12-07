<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\RadiologyItemGroup\ListRadiologyItemGroupOptionsRequest;
use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class RadiologyItemGroupOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListRadiologyItemGroupOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = RadiologyItemGroup::query()
            ->select(['id', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                $where->where('status', $active ? '1' : '0');

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', '1')->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', '1');
        }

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

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $groups = $query->paginate($perPage)
            ->through(static fn (RadiologyItemGroup $group): array => [
                'id' => $group->id,
                'name' => $group->nama,
                'description' => ($group->deskripsi === null || $group->deskripsi === '') ? null : $group->deskripsi,
                'is_active' => $group->isActive(),
            ]);

        return response()->json([
            'data' => $groups->items(),
            'meta' => [
                'current_page' => $groups->currentPage(),
                'last_page' => $groups->lastPage(),
                'per_page' => $groups->perPage(),
                'total' => $groups->total(),
            ],
        ]);
    }
}
