<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Bed\ListBedOptionsRequest;
use App\Models\MasterData\Bed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class BedOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListBedOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Bed::query()
            ->with([
                'room:id,id_bangsal,id_kelas,kode,nama',
                'room.ward:id,id_lantai,kode,nama',
                'room.ward.floor:id,id_gedung,nama',
                'room.ward.floor.building:id,nama',
                'room.roomClass:id,kode,nama',
            ])
            ->select(['id', 'id_kamar', 'nama', 'deskripsi', 'tersedia', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        Bed::selectHasActiveRanapFlag($query);

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                if ($flag === ActiveFlag::Active) {
                    $where->where(static fn (Builder $active) => Bed::constrainOperationalActive($active));
                } else {
                    $where->where('status', ActiveFlag::Inactive);
                }
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where(static fn (Builder $active) => Bed::constrainOperationalActive($active))
                    ->orWhereIn('id', $selectedIds);
            });
        } else {
            Bed::constrainOperationalActive($query);
        }

        $roomId = $request->validated('room_id');
        if ($roomId !== null && $roomId !== '') {
            $query->where('id_kamar', (int) $roomId);
        }

        $availability = $request->validated('availability');
        if (is_string($availability) && $availability !== '') {
            Bed::applyAvailabilityFilter($query, $availability);
        }

        $roomClassId = $request->validated('room_class_id');
        if ($roomClassId !== null && $roomClassId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($roomClassId): void {
                $room->where('id_kelas', (int) $roomClassId);
            });
        }

        $wardId = $request->validated('ward_id');
        if ($wardId !== null && $wardId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($wardId): void {
                $room->where('id_bangsal', (int) $wardId);
            });
        }

        $floorId = $request->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->whereHas('room.ward', static function (Builder $ward) use ($floorId): void {
                $ward->where('id_lantai', (int) $floorId);
            });
        }

        $buildingId = $request->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('room.ward.floor', static function (Builder $floor) use ($buildingId): void {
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
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('room', static function (Builder $room) use ($grammar, $pattern, $escape): void {
                        $room->where(static function (Builder $roomWhere) use ($room, $grammar, $pattern, $escape): void {
                            $roomWhere->whereRaw($grammar->wrap($room->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereRaw($grammar->wrap($room->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereHas('ward', static function (Builder $ward) use ($grammar, $pattern, $escape): void {
                                    $ward->whereRaw($grammar->wrap($ward->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                })
                                ->orWhereHas('roomClass', static function (Builder $roomClass) use ($grammar, $pattern, $escape): void {
                                    $roomClass->whereRaw($grammar->wrap($roomClass->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                });
                        });
                    });
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $beds = $query->paginate($perPage)
            ->through(static function (Bed $bed): array {
                $room = $bed->room;
                $ward = $room?->ward;
                $roomClass = $room?->roomClass;
                $roomTableDisplay = $room ? ($ward?->nama ? "{$room->nama} - {$ward->nama}" : (string) $room->nama) : null;
                $displayName = $roomTableDisplay ? "{$bed->nama} ({$roomTableDisplay})" : (string) $bed->nama;

                return [
                    'id' => $bed->id,
                    'room_id' => $bed->id_kamar,
                    'room' => $room === null ? null : [
                        'id' => $room->id,
                        'ward_id' => $room->id_bangsal,
                        'room_class_id' => $room->id_kelas,
                        'name' => $room->nama,
                        'ward' => $ward === null ? null : [
                            'id' => $ward->id,
                            'name' => $ward->nama,
                        ],
                        'room_class' => $roomClass === null ? null : [
                            'id' => $roomClass->id,
                            'name' => $roomClass->nama,
                        ],
                    ],
                    'room_table_display_name' => $roomTableDisplay,
                    'display_name' => $displayName,
                    'name' => $bed->nama,
                    'description' => ($bed->deskripsi === null || $bed->deskripsi === '') ? null : $bed->deskripsi,
                    'availability' => $bed->effectiveAvailability(),
                    'is_active' => $bed->isActive(),
                ];
            });

        return response()->json([
            'data' => $beds->items(),
            'meta' => [
                'current_page' => $beds->currentPage(),
                'last_page' => $beds->lastPage(),
                'per_page' => $beds->perPage(),
                'total' => $beds->total(),
            ],
        ]);
    }
}
