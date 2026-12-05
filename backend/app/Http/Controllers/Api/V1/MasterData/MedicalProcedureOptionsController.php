<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\MedicalProcedure\ListMedicalProcedureOptionsRequest;
use App\Http\Resources\MasterData\MedicalProcedureResource;
use App\Models\MasterData\MedicalProcedure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class MedicalProcedureOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicalProcedureOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();

        $query = MedicalProcedure::query()
            ->with([
                'category:id,kode,nama,status',
                'primaryTariffType:id,kode,nama,status',
                'icd9Cm:id,kode,nama,status',
                'tariffComponents.tariffTypeComponent.tariffType:id,kode,nama,status',
                'tariffComponents.tariffTypeComponent.component:id,kode,nama,status',
            ])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_visible') && $request->validated('is_visible') !== null) {
            $visible = $request->boolean('is_visible');
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($visible, $selectedIds): void {
                    if ($visible) {
                        $where->where('status', '1');
                    } else {
                        $where->where('status', '!=', '1');
                    }
                    $where->orWhereIn('id', $selectedIds);
                });
            } elseif ($visible) {
                $query->where('status', '1');
            } else {
                $query->where('status', '!=', '1');
            }
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', '1')->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', '1');
        }

        if ($request->filled('category_id')) {
            $query->where('id_kategori', $request->integer('category_id'));
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('icd9_code'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $procedures = $query->paginate($perPage);

        return response()->json([
            'data' => MedicalProcedureResource::collection($procedures->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $procedures->currentPage(),
                'last_page' => $procedures->lastPage(),
                'per_page' => $procedures->perPage(),
                'total' => $procedures->total(),
            ],
        ]);
    }
}
