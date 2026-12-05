<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Icd9Cm\ListIcd9CmOptionsRequest;
use App\Models\MasterData\Icd9Cm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class Icd9CmOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListIcd9CmOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Icd9Cm::query()
            ->orderBy('kode')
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
                $where->whereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage, ['id', 'kode', 'nama', 'kode_inacbg', 'status'])
            ->through(static fn (Icd9Cm $icd9): array => [
                'id' => $icd9->id,
                'code' => $icd9->kode,
                'name' => $icd9->nama,
                'inacbg_code' => ($icd9->kode_inacbg === null || $icd9->kode_inacbg === '') ? null : $icd9->kode_inacbg,
                'is_active' => $icd9->status === 1,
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
