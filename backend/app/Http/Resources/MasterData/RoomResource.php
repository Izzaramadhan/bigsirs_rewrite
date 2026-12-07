<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Room */
final class RoomResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $classPayload = fn (): ?array => $this->formatRoomClassPayload();

        return [
            'id' => $this->id,
            'ward_id' => $this->id_bangsal,
            'ward' => $this->whenLoaded('ward', fn (): ?array => $this->formatWardPayload()),
            'ward_display_name' => $this->whenLoaded('ward', fn (): ?string => $this->formatWardDisplayName()),
            'room_class_id' => $this->id_kelas,
            'class_id' => $this->id_kelas,
            'room_class' => $this->whenLoaded('roomClass', $classPayload),
            'class' => $this->whenLoaded('roomClass', $classPayload),
            'display_name' => $this->whenLoaded('ward', fn (): string => $this->formatDisplayName()),
            'room_table_display_name' => $this->whenLoaded('ward', fn (): string => $this->formatTableDisplayName()),
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** @return array<string, mixed>|null */
    private function formatWardPayload(): ?array
    {
        if ($this->ward === null) {
            return null;
        }

        $data = [
            'id' => $this->ward->id,
            'floor_id' => $this->ward->id_lantai,
            'code' => ($this->ward->kode === null || $this->ward->kode === '') ? null : $this->ward->kode,
            'name' => $this->ward->nama,
            'is_active' => $this->ward->isActive(),
        ];

        if ($this->ward->relationLoaded('floor')) {
            $floor = $this->ward->floor;
            $floorData = $floor === null ? null : [
                'id' => $floor->id,
                'building_id' => $floor->id_gedung,
                'name' => $floor->nama,
                'is_active' => $floor->isActive(),
            ];

            if ($floor !== null && $floor->relationLoaded('building')) {
                $floorData['building'] = $floor->building === null ? null : [
                    'id' => $floor->building->id,
                    'name' => $floor->building->nama,
                    'is_active' => $floor->building->isActive(),
                ];
            }

            $data['floor'] = $floorData;
        }

        return $data;
    }

    /** @return array<string, mixed>|null */
    private function formatRoomClassPayload(): ?array
    {
        if ($this->roomClass === null) {
            return null;
        }

        return [
            'id' => $this->roomClass->id,
            'code' => ($this->roomClass->kode === null || $this->roomClass->kode === '') ? null : $this->roomClass->kode,
            'name' => $this->roomClass->nama,
            'is_active' => $this->roomClass->isActive(),
        ];
    }

    private function formatWardDisplayName(): ?string
    {
        if ($this->ward === null) {
            return null;
        }

        $floor = $this->ward->relationLoaded('floor') ? $this->ward->floor : null;
        $buildingName = ($floor !== null && $floor->relationLoaded('building')) ? $floor->building?->nama : null;
        $floorDisplay = $floor ? ($buildingName ? "{$floor->nama} - {$buildingName}" : $floor->nama) : null;

        return $floorDisplay ? "{$this->ward->nama} ({$floorDisplay})" : (string) $this->ward->nama;
    }

    private function formatTableDisplayName(): string
    {
        $roomName = (string) $this->nama;
        $wardName = $this->ward?->nama;

        return $wardName ? "{$roomName} - {$wardName}" : $roomName;
    }

    private function formatDisplayName(): string
    {
        $roomName = (string) $this->nama;
        $wardName = $this->ward?->nama ?: 'Tanpa Bangsal';
        $className = $this->relationLoaded('roomClass')
            ? ($this->roomClass?->nama ?: '(Kelas Belum Ditentukan)')
            : '(Kelas Belum Ditentukan)';

        return "{$roomName} - {$wardName} - {$className}";
    }
}
