<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RoomOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Room $room */
        $room = $this->resource;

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
    }
}
