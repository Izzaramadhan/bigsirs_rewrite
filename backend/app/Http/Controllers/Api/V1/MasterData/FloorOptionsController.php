<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Floor\ListFloorOptionsRequest;
use App\Models\MasterData\Floor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class FloorOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListFloorOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Floor::query()
            ->with(['building:id,nama'])
            ->select(['id', 'id_gedung', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                if ($flag === ActiveFlag::Active) {
                    $where->where(static fn (Builder $active) => Floor::constrainOperationalActive($active));
                } else {
                    $where->where('status', ActiveFlag::Inactive);
                }
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where(static fn (Builder $active) => Floor::constrainOperationalActive($active))
                    ->orWhereIn('id', $selectedIds);
            });
        } else {
            Floor::constrainOperationalActive($query);
        }

        $buildingId = $request->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->where('id_gedung', (int) $buildingId);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('building', static function (Builder $building) use ($grammar, $pattern, $escape): void {
                        $building->whereRaw($grammar->wrap($building->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $floors = $query->paginate($perPage)
            ->through(static function (Floor $floor): array {
                $buildingName = $floor->building?->nama;
                $displayName = $buildingName ? "{$floor->nama} - {$buildingName}" : (string) $floor->nama;

                return [
                    'id' => $floor->id,
                    'building_id' => $floor->id_gedung,
                    'building' => $floor->building === null ? null : [
                        'id' => $floor->building->id,
                        'name' => $floor->building->nama,
                    ],
                    'building_name' => $buildingName,
                    'name' => $floor->nama,
                    'display_name' => $displayName,
                    'description' => ($floor->deskripsi === null || $floor->deskripsi === '') ? null : $floor->deskripsi,
                    'is_active' => $floor->isActive(),
                ];
            });

        return response()->json([
            'data' => $floors->items(),
            'meta' => [
                'current_page' => $floors->currentPage(),
                'last_page' => $floors->lastPage(),
                'per_page' => $floors->perPage(),
                'total' => $floors->total(),
            ],
        ]);
    }
}
