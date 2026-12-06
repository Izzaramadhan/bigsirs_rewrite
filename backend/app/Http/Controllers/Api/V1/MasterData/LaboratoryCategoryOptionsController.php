<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\LaboratoryCategory\ListLaboratoryCategoryOptionsRequest;
use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class LaboratoryCategoryOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListLaboratoryCategoryOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = LaboratoryCategory::query()
            ->select(['id', 'nama', 'deskripsi', 'tipe', 'loinc_code', 'snomed_code', 'status'])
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

        $type = $request->validated('type');
        if (is_string($type) && $type !== '') {
            $query->where('tipe', $type);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('tipe'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('loinc_code'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('snomed_code'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $categories = $query->paginate($perPage)
            ->through(static fn (LaboratoryCategory $category): array => [
                'id' => $category->id,
                'name' => $category->nama,
                'description' => ($category->deskripsi === null || $category->deskripsi === '') ? null : $category->deskripsi,
                'type' => ($category->tipe === null || $category->tipe === '') ? null : $category->tipe,
                'loinc_code' => ($category->loinc_code === null || $category->loinc_code === '') ? null : $category->loinc_code,
                'snomed_code' => ($category->snomed_code === null || $category->snomed_code === '') ? null : $category->snomed_code,
                'is_active' => $category->isActive(),
            ]);

        return response()->json([
            'data' => $categories->items(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
            ],
        ]);
    }
}
