<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\LaboratoryItem\ListLaboratoryItemOptionsRequest;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class LaboratoryItemOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListLaboratoryItemOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = LaboratoryItem::query()
            ->select(['id', 'nama', 'standar_normal', 'satuan', 'status'])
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

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('standar_normal'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('satuan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage)
            ->through(static fn (LaboratoryItem $item): array => [
                'id' => $item->id,
                'name' => $item->nama,
                'reference_value' => ($item->standar_normal === null || $item->standar_normal === '') ? null : $item->standar_normal,
                'unit' => ($item->satuan === null || $item->satuan === '') ? null : $item->satuan,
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
