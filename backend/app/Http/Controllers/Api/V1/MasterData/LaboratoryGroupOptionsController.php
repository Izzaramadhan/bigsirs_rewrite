<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\LaboratoryGroup\ListLaboratoryGroupOptionsRequest;
use App\Models\MasterData\LaboratoryGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class LaboratoryGroupOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListLaboratoryGroupOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = LaboratoryGroup::query()
            ->select(['id', 'nama', 'id_kategori_lab', 'harga', 'harga_jaspel', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                if ($active) {
                    $where->where('status', '1');
                } else {
                    $where->where(static function (Builder $inactive): void {
                        $inactive->where('status', '!=', '1')->orWhereNull('status');
                    });
                }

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

        if ($request->has('laboratory_category_id') && $request->validated('laboratory_category_id') !== null) {
            $categoryId = $request->integer('laboratory_category_id');
            $query->where(function (Builder $where) use ($categoryId, $selectedIds): void {
                $where->where('id_kategori_lab', $categoryId);
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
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
            ->through(static fn (LaboratoryGroup $group): array => [
                'id' => $group->id,
                'name' => $group->nama,
                'laboratory_category_id' => $group->id_kategori_lab,
                'price' => $group->harga,
                'harga_jaspel' => $group->harga_jaspel,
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
