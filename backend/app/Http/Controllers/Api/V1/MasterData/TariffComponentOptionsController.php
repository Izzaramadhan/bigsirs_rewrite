<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\TariffComponent\ListTariffComponentOptionsRequest;
use App\Models\MasterData\TariffComponent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class TariffComponentOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListTariffComponentOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = TariffComponent::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                    $where->where('status', $flag)->orWhereIn('id', $selectedIds);
                });
            } else {
                $query->where('status', $flag);
            }
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', ActiveFlag::Active)->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', ActiveFlag::Active);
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

        $components = $query->paginate($perPage)
            ->through(static fn (TariffComponent $component): array => [
                'id' => $component->id,
                'code' => ($component->kode === null || $component->kode === '') ? null : $component->kode,
                'name' => $component->nama,
                'description' => ($component->deskripsi === null || $component->deskripsi === '') ? null : $component->deskripsi,
                'is_active' => $component->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $components->items(),
            'meta' => [
                'current_page' => $components->currentPage(),
                'last_page' => $components->lastPage(),
                'per_page' => $components->perPage(),
                'total' => $components->total(),
            ],
        ]);
    }
}
