<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\RadiologyItem\ListRadiologyItemOptionsRequest;
use App\Models\MasterData\RadiologyItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class RadiologyItemOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListRadiologyItemOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = RadiologyItem::query()
            ->with('group:id,nama,status')
            ->select(['id', 'id_kelompok_item_rad', 'nama', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->filled('radiology_item_group_id')) {
            $groupId = $request->integer('radiology_item_group_id');
            $query->where(function (Builder $where) use ($groupId, $selectedIds): void {
                $where->where('id_kelompok_item_rad', $groupId);

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        }

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                $where->where('status', $active ? 1 : 0);

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', 1)->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', 1);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage)
            ->through(static fn (RadiologyItem $item): array => [
                'id' => $item->id,
                'name' => $item->nama,
                'radiology_item_group_id' => $item->id_kelompok_item_rad,
                'group' => ($item->group === null || ! $item->group->exists) ? null : [
                    'id' => $item->group->id,
                    'name' => $item->group->nama,
                    'is_active' => $item->group->isActive(),
                ],
                'is_active' => $item->isActive(),
            ]);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    }
}
