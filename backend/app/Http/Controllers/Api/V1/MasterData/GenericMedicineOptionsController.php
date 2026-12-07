<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Medicine\ListMedicineOptionsRequest;
use App\Models\MasterData\GenericMedicine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class GenericMedicineOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicineOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = GenericMedicine::query()
            ->select(['id', 'nama_objek', 'sediaan', 'status'])
            ->orderBy('nama_objek')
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

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama_objek'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('sediaan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $generics = $query->paginate($perPage)
            ->through(static fn (GenericMedicine $generic): array => [
                'id' => $generic->id,
                'name' => $generic->nama_objek,
                'dosage_form' => ($generic->sediaan === null || $generic->sediaan === '') ? null : $generic->sediaan,
                'is_active' => $generic->isActive(),
            ]);

        return response()->json([
            'data' => $generics->items(),
            'meta' => [
                'current_page' => $generics->currentPage(),
                'last_page' => $generics->lastPage(),
                'per_page' => $generics->perPage(),
                'total' => $generics->total(),
            ],
        ]);
    }
}
