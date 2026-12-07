<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Medicine\ListMedicineOptionsRequest;
use App\Models\MasterData\MedicineClassification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class MedicineClassificationOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicineOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = MedicineClassification::query()
            ->select(['id', 'name', 'description', 'status'])
            ->orderBy('name')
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
                $where->whereRaw($grammar->wrap($query->qualifyColumn('name'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('description'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $classifications = $query->paginate($perPage)
            ->through(static fn (MedicineClassification $classification): array => [
                'id' => $classification->id,
                'name' => $classification->name,
                'description' => ($classification->description === null || $classification->description === '') ? null : $classification->description,
                'is_active' => $classification->isActive(),
            ]);

        return response()->json([
            'data' => $classifications->items(),
            'meta' => [
                'current_page' => $classifications->currentPage(),
                'last_page' => $classifications->lastPage(),
                'per_page' => $classifications->perPage(),
                'total' => $classifications->total(),
            ],
        ]);
    }
}
