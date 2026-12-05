<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Polyclinic\ListPolyclinicOptionsRequest;
use App\Models\MasterData\Polyclinic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class PolyclinicOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListPolyclinicOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Polyclinic::query()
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

        $perPage = $request->has('per_page') ? $request->integer('per_page') : ListRequest::MAX_PER_PAGE;

        $polyclinics = $query->paginate($perPage, ['id', 'kode', 'nama', 'jenis', 'status'])
            ->through(static fn (Polyclinic $polyclinic): array => [
                'id' => $polyclinic->id,
                'code' => ($polyclinic->kode === null || $polyclinic->kode === '') ? null : $polyclinic->kode,
                'name' => $polyclinic->nama,
                'service_type' => $polyclinic->jenis?->value,
                'is_active' => $polyclinic->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $polyclinics->items(),
            'meta' => [
                'current_page' => $polyclinics->currentPage(),
                'last_page' => $polyclinics->lastPage(),
                'per_page' => $polyclinics->perPage(),
                'total' => $polyclinics->total(),
            ],
        ]);
    }
}
