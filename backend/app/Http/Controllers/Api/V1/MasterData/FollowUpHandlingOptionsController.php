<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\FollowUpHandling\ListFollowUpHandlingOptionsRequest;
use App\Models\MasterData\FollowUpHandling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class FollowUpHandlingOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListFollowUpHandlingOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = FollowUpHandling::query()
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

            $query->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage, ['id', 'nama', 'kode_inacbg', 'status'])
            ->through(static fn (FollowUpHandling $handling): array => [
                'id' => $handling->id,
                'name' => $handling->nama,
                'inacbg_code' => $handling->kode_inacbg,
                'is_active' => $handling->isActive(),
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
