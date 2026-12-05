<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\TariffType\ListTariffTypeOptionsRequest;
use App\Http\Resources\MasterData\TariffTypeResource;
use App\Models\MasterData\TariffType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class TariffTypeOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListTariffTypeOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = TariffType::query()
            ->with('components.component:id,kode,nama,status')
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status', 'created_at', 'updated_at'])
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

        $tariffTypes = $query->paginate($perPage);

        return response()->json([
            'data' => TariffTypeResource::collection($tariffTypes->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $tariffTypes->currentPage(),
                'last_page' => $tariffTypes->lastPage(),
                'per_page' => $tariffTypes->perPage(),
                'total' => $tariffTypes->total(),
            ],
        ]);
    }
}
