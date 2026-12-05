<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Position\ListPositionOptionsRequest;
use App\Models\MasterData\Position;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class PositionOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListPositionOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Position::query()
            ->select(['id', 'kode', 'jabatan', 'deskripsi', 'status'])
            ->orderBy('jabatan')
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
                $where->whereRaw($grammar->wrap($query->qualifyColumn('jabatan'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $positions = $query->paginate($perPage)
            ->through(static fn (Position $position): array => [
                'id' => $position->id,
                'code' => $position->kode,
                'name' => $position->jabatan,
                'description' => $position->deskripsi,
                'is_active' => $position->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $positions->items(),
            'meta' => [
                'current_page' => $positions->currentPage(),
                'last_page' => $positions->lastPage(),
                'per_page' => $positions->perPage(),
                'total' => $positions->total(),
            ],
        ]);
    }
}
