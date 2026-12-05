<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\ProcedureCategory\ListProcedureCategoryOptionsRequest;
use App\Models\MasterData\ProcedureCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class ProcedureCategoryOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListProcedureCategoryOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = ProcedureCategory::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $status = $request->boolean('is_active') ? 1 : 0;
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($status, $selectedIds): void {
                    $where->where('status', $status)->orWhereIn('id', $selectedIds);
                });
            } else {
                $query->where('status', $status);
            }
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

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $categories = $query->paginate($perPage)
            ->through(static fn (ProcedureCategory $category): array => [
                'id' => $category->id,
                'code' => ($category->kode === null || $category->kode === '') ? null : $category->kode,
                'name' => $category->nama,
                'description' => $category->deskripsi === '' ? null : $category->deskripsi,
                'is_active' => $category->status === 1,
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
