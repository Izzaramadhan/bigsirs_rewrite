<?php

namespace App\Http\Resources\MasterData;

use App\Models\MasterData\Bed;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Bed */
final class BedResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_id' => $this->id_kamar,
            'room' => $this->whenLoaded('room', fn (): ?array => $this->formatRoomPayload()),
            'room_table_display_name' => $this->whenLoaded('room', fn (): ?string => $this->formatRoomTableDisplayName()),
            'display_name' => $this->whenLoaded('room', fn (): string => $this->formatDisplayName()),
            'name' => $this->nama,
            'description' => ($this->deskripsi === null || $this->deskripsi === '') ? null : $this->deskripsi,
            'availability' => $this->effectiveAvailability(),
            'is_active' => $this->isActive(),
            'status' => $this->status->value,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** @return array<string, mixed>|null */
    private function formatRoomPayload(): ?array
    {
        if ($this->room === null) {
            return null;
        }

        $data = [
            'id' => $this->room->id,
            'ward_id' => $this->room->id_bangsal,
            'room_class_id' => $this->room->id_kelas,
            'class_id' => $this->room->id_kelas,
            'code' => ($this->room->kode === null || $this->room->kode === '') ? null : $this->room->kode,
            'name' => $this->room->nama,
            'is_active' => $this->room->isActive(),
        ];

        if ($this->room->relationLoaded('ward')) {
            $ward = $this->room->ward;
            $wardData = $ward === null ? null : [
                'id' => $ward->id,
                'floor_id' => $ward->id_lantai,
                'code' => ($ward->kode === null || $ward->kode === '') ? null : $ward->kode,
                'name' => $ward->nama,
                'is_active' => $ward->isActive(),
            ];

            if ($ward !== null && $ward->relationLoaded('floor')) {
                $floor = $ward->floor;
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

                $wardData['floor'] = $floorData;
            }

            $data['ward'] = $wardData;
        }

        if ($this->room->relationLoaded('roomClass')) {
            $roomClass = $this->room->roomClass;
            $classPayload = $roomClass === null ? null : [
                'id' => $roomClass->id,
                'code' => ($roomClass->kode === null || $roomClass->kode === '') ? null : $roomClass->kode,
                'name' => $roomClass->nama,
                'is_active' => $roomClass->isActive(),
            ];
            $data['room_class'] = $classPayload;
            $data['class'] = $classPayload;
        }

        return $data;
    }

    private function formatRoomTableDisplayName(): ?string
    {
        if ($this->room === null) {
            return null;
        }

        $wardName = $this->room->relationLoaded('ward') ? $this->room->ward?->nama : null;

        return $wardName ? "{$this->room->nama} - {$wardName}" : (string) $this->room->nama;
    }

    private function formatDisplayName(): string
    {
        $bedName = (string) $this->nama;
        $roomTable = $this->formatRoomTableDisplayName();

        return $roomTable ? "{$bedName} ({$roomTable})" : $bedName;
    }
}
