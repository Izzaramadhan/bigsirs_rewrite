<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Bed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class BedOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Bed $bed */
        $bed = $this->resource;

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
    }
}
