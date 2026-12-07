<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Room\ListRoomOptionsRequest;
use App\Models\MasterData\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class RoomOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListRoomOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Room::query()
            ->with([
                'ward:id,id_lantai,kode,nama',
                'ward.floor:id,id_gedung,nama',
                'ward.floor.building:id,nama',
                'roomClass:id,kode,nama',
            ])
            ->select(['id', 'id_bangsal', 'id_kelas', 'kode', 'nama', 'deskripsi', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                if ($flag === ActiveFlag::Active) {
                    $where->where(static fn (Builder $active) => Room::constrainOperationalActive($active));
                } else {
                    $where->where('status', ActiveFlag::Inactive);
                }
                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where(static fn (Builder $active) => Room::constrainOperationalActive($active))
                    ->orWhereIn('id', $selectedIds);
            });
        } else {
            Room::constrainOperationalActive($query);
        }

        $wardId = $request->validated('ward_id');
        if ($wardId !== null && $wardId !== '') {
            $query->where('id_bangsal', (int) $wardId);
        }

        $roomClassId = $request->validated('room_class_id');
        if ($roomClassId !== null && $roomClassId !== '') {
            $query->where('id_kelas', (int) $roomClassId);
        }

        $floorId = $request->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->whereHas('ward', static function (Builder $ward) use ($floorId): void {
                $ward->where('id_lantai', (int) $floorId);
            });
        }

        $buildingId = $request->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('ward.floor', static function (Builder $floor) use ($buildingId): void {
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
                    ->orWhereHas('ward', static function (Builder $ward) use ($grammar, $pattern, $escape): void {
                        $ward->where(static function (Builder $wardWhere) use ($ward, $grammar, $pattern, $escape): void {
                            $wardWhere->whereRaw($grammar->wrap($ward->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereHas('floor', static function (Builder $floor) use ($grammar, $pattern, $escape): void {
                                    $floor->where(static function (Builder $floorWhere) use ($floor, $grammar, $pattern, $escape): void {
                                        $floorWhere->whereRaw($grammar->wrap($floor->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                            ->orWhereHas('building', static function (Builder $building) use ($grammar, $pattern, $escape): void {
                                                $building->whereRaw($grammar->wrap($building->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                            });
                                    });
                                });
                        });
                    })
                    ->orWhereHas('roomClass', static function (Builder $roomClass) use ($grammar, $pattern, $escape): void {
                        $roomClass->whereRaw($grammar->wrap($roomClass->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $rooms = $query->paginate($perPage)
            ->through(static function (Room $room): array {
                $ward = $room->ward;
                $floor = $ward?->floor;
                $building = $floor?->building;
                $roomClass = $room->roomClass;

                $floorDisplay = $floor ? ($building?->nama ? "{$floor->nama} - {$building->nama}" : (string) $floor->nama) : null;
                $wardDisplay = $ward ? ($floorDisplay ? "{$ward->nama} ({$floorDisplay})" : (string) $ward->nama) : null;
                $tableDisplayName = $ward?->nama ? "{$room->nama} - {$ward->nama}" : (string) $room->nama;
                $displayName = sprintf(
                    '%s - %s - %s',
                    (string) $room->nama,
                    $ward?->nama ?: 'Tanpa Bangsal',
                    $roomClass?->nama ?: '(Kelas Belum Ditentukan)',
                );

                return [
                    'id' => $room->id,
                    'ward_id' => $room->id_bangsal,
                    'room_class_id' => $room->id_kelas,
                    'class_id' => $room->id_kelas,
                    'ward' => $ward === null ? null : [
                        'id' => $ward->id,
                        'floor_id' => $ward->id_lantai,
                        'name' => $ward->nama,
                        'floor' => $floor === null ? null : [
                            'id' => $floor->id,
                            'building_id' => $floor->id_gedung,
                            'name' => $floor->nama,
                            'building' => $building === null ? null : [
                                'id' => $building->id,
                                'name' => $building->nama,
                            ],
                        ],
                    ],
                    'room_class' => $roomClass === null ? null : [
                        'id' => $roomClass->id,
                        'code' => ($roomClass->kode === null || $roomClass->kode === '') ? null : $roomClass->kode,
                        'name' => $roomClass->nama,
                    ],
                    'ward_display_name' => $wardDisplay,
                    'room_table_display_name' => $tableDisplayName,
                    'display_name' => $displayName,
                    'code' => ($room->kode === null || $room->kode === '') ? null : $room->kode,
                    'name' => $room->nama,
                    'description' => ($room->deskripsi === null || $room->deskripsi === '') ? null : $room->deskripsi,
                    'is_active' => $room->isActive(),
                ];
            });

        return response()->json([
            'data' => $rooms->items(),
            'meta' => [
                'current_page' => $rooms->currentPage(),
                'last_page' => $rooms->lastPage(),
                'per_page' => $rooms->perPage(),
                'total' => $rooms->total(),
            ],
        ]);
    }
}
