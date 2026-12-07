<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\RadiologyGroup\ListRadiologyGroupOptionsRequest;
use App\Models\MasterData\RadiologyGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class RadiologyGroupOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListRadiologyGroupOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = RadiologyGroup::query()
            ->with([
                'category:id,nama,status',
                'type:id,nama,status',
            ])
            ->select([
                'id',
                'id_kategori_rad',
                'id_tipe_rad',
                'id_ref_jenis_kegiatan',
                'nama',
                'harga',
                'harga_interpretasi',
                'status',
            ])
            ->orderBy('nama')
            ->orderBy('id');

        foreach ([
            'category_id' => 'id_kategori_rad',
            'type_id' => 'id_tipe_rad',
            'activity_type_id' => 'id_ref_jenis_kegiatan',
        ] as $param => $column) {
            if ($request->filled($param)) {
                $filterId = $request->integer($param);
                $query->where(function (Builder $where) use ($column, $filterId, $selectedIds): void {
                    $where->where($column, $filterId);

                    if ($selectedIds !== []) {
                        $where->orWhereIn('id', $selectedIds);
                    }
                });
            }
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

        $groups = $query->paginate($perPage)
            ->through(static fn (RadiologyGroup $group): array => [
                'id' => $group->id,
                'name' => $group->nama,
                'radiology_category_id' => $group->id_kategori_rad,
                'radiology_type_id' => $group->id_tipe_rad,
                'activity_type_id' => $group->id_ref_jenis_kegiatan,
                'price' => $group->harga,
                'interpretation_price' => $group->harga_interpretasi,
                'category' => ($group->category === null || ! $group->category->exists) ? null : [
                    'id' => $group->category->id,
                    'name' => $group->category->nama,
                    'is_active' => $group->category->isActive(),
                ],
                'type' => ($group->type === null || ! $group->type->exists) ? null : [
                    'id' => $group->type->id,
                    'name' => $group->type->nama,
                    'is_active' => $group->type->isActive(),
                ],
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
