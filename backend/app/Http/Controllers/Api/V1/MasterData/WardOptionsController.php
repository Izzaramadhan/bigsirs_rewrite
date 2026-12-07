<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Ward\ListWardOptionsRequest;
use App\Models\MasterData\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class WardOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListWardOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Ward::query()
            ->with(['floor:id,id_gedung,nama', 'floor.building:id,nama'])
            ->select(['id', 'id_lantai', 'kode', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                if ($flag === ActiveFlag::Active) {
                    $where->where(static fn (Builder $active) => Ward::constrainOperationalActive($active));
                } else {
                    $where->where('status', ActiveFlag::Inactive);
                }
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where(static fn (Builder $active) => Ward::constrainOperationalActive($active))
                    ->orWhereIn('id', $selectedIds);
            });
        } else {
            Ward::constrainOperationalActive($query);
        }

        $floorId = $request->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->where('id_lantai', (int) $floorId);
        }

        $buildingId = $request->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('floor', static function (Builder $floor) use ($buildingId): void {
                $floor->where('id_gedung', (int) $buildingId);
            });
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('floor', static function (Builder $floor) use ($grammar, $pattern, $escape): void {
                        $floor->where(static function (Builder $floorWhere) use ($floor, $grammar, $pattern, $escape): void {
                            $floorWhere->whereRaw($grammar->wrap($floor->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereHas('building', static function (Builder $building) use ($grammar, $pattern, $escape): void {
                                    $building->whereRaw($grammar->wrap($building->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                });
                        });
                    });
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $wards = $query->paginate($perPage)
            ->through(static function (Ward $ward): array {
                $floor = $ward->floor;
                $building = $floor?->building;
                $floorDisplay = $floor ? ($building?->nama ? "{$floor->nama} - {$building->nama}" : (string) $floor->nama) : null;
                $displayName = $floorDisplay ? "{$ward->nama} ({$floorDisplay})" : (string) $ward->nama;

                return [
                    'id' => $ward->id,
                    'floor_id' => $ward->id_lantai,
                    'building_id' => $floor?->id_gedung,
                    'floor' => $floor === null ? null : [
                        'id' => $floor->id,
                        'building_id' => $floor->id_gedung,
                        'name' => $floor->nama,
                        'building' => $building === null ? null : [
                            'id' => $building->id,
                            'name' => $building->nama,
                        ],
                    ],
                    'floor_display_name' => $floorDisplay,
                    'ward_display_name' => $displayName,
                    'display_name' => $displayName,
                    'code' => ($ward->kode === null || $ward->kode === '') ? null : $ward->kode,
                    'name' => $ward->nama,
                    'description' => ($ward->deskripsi === null || $ward->deskripsi === '') ? null : $ward->deskripsi,
                    'is_active' => $ward->isActive(),
                ];
            });

        return response()->json([
            'data' => $wards->items(),
            'meta' => [
                'current_page' => $wards->currentPage(),
                'last_page' => $wards->lastPage(),
                'per_page' => $wards->perPage(),
                'total' => $wards->total(),
            ],
        ]);
    }
}
