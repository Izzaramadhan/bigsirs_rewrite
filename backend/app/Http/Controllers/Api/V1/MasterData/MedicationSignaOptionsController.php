<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\MedicationSigna\ListMedicationSignaOptionsRequest;
use App\Models\MasterData\MedicationSigna;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class MedicationSignaOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicationSignaOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = MedicationSigna::query()
            ->select(['id', 'nama', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                if ($active) {
                    $where->where('status', 1);
                } else {
                    $where->where('status', '!=', 1)->orWhereNull('status');
                }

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

        $signas = $query->paginate($perPage)
            ->through(static fn (MedicationSigna $signa): array => [
                'id' => $signa->id,
                'name' => $signa->nama,
                'is_active' => $signa->isActive(),
            ]);

        return response()->json([
            'data' => $signas->items(),
            'meta' => [
                'current_page' => $signas->currentPage(),
                'last_page' => $signas->lastPage(),
                'per_page' => $signas->perPage(),
                'total' => $signas->total(),
            ],
        ]);
    }
}
