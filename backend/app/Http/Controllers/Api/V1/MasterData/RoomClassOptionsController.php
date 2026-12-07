<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\RoomClass\ListRoomClassOptionsRequest;
use App\Models\MasterData\RoomClass;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class RoomClassOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListRoomClassOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = RoomClass::query()
            ->select(['id', 'kode', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                $where->where('status', $flag);
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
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
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $roomClasses = $query->paginate($perPage)
            ->through(static fn (RoomClass $roomClass): array => [
                'id' => $roomClass->id,
                'code' => ($roomClass->kode === null || $roomClass->kode === '') ? null : $roomClass->kode,
                'name' => $roomClass->nama,
                'description' => ($roomClass->deskripsi === null || $roomClass->deskripsi === '') ? null : $roomClass->deskripsi,
                'is_active' => $roomClass->isActive(),
            ]);

        return response()->json([
            'data' => $roomClasses->items(),
            'meta' => [
                'current_page' => $roomClasses->currentPage(),
                'last_page' => $roomClasses->lastPage(),
                'per_page' => $roomClasses->perPage(),
                'total' => $roomClasses->total(),
            ],
        ]);
    }
}
