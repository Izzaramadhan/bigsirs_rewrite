<?php

namespace App\Http\Requests\MasterData\Bed;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Models\MasterData\Bed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class ListBedOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_active')) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

        if (! $this->query->has('room_class_id') && $this->query->has('class_id')) {
            $merge['room_class_id'] = $this->query('class_id');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'building_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'floor_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'ward_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'room_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'room_class_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'availability' => ['sometimes', 'nullable', 'string', Rule::in(['kosong', 'terpakai'])],
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'nama'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'deskripsi'];
    }

    protected function searchRelations(): array
    {
        return [
            'room' => ['nama', 'kode'],
            'room.ward' => ['nama'],
            'room.roomClass' => ['nama'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static function (Builder $status, bool $active): void {
            if ($active) {
                /** @var Builder<Bed> $status */
                Bed::constrainOperationalActive($status);
            } else {
                $status->where('status', ActiveFlag::Inactive);
            }
        });

        $roomId = $this->validated('room_id');
        if ($roomId !== null && $roomId !== '') {
            $query->where('id_kamar', (int) $roomId);
        }

        $availability = $this->validated('availability');
        if (is_string($availability) && $availability !== '') {
            /** @var Builder<Bed> $query */
            Bed::applyAvailabilityFilter($query, $availability);
        }

        $roomClassId = $this->validated('room_class_id');
        if ($roomClassId !== null && $roomClassId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($roomClassId): void {
                $room->where('id_kelas', (int) $roomClassId);
            });
        }

        $wardId = $this->validated('ward_id');
        if ($wardId !== null && $wardId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($wardId): void {
                $room->where('id_bangsal', (int) $wardId);
            });
        }

        $floorId = $this->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->whereHas('room.ward', static function (Builder $ward) use ($floorId): void {
                $ward->where('id_lantai', (int) $floorId);
            });
        }

        $buildingId = $this->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('room.ward.floor', static function (Builder $floor) use ($buildingId): void {
                $floor->where('id_gedung', (int) $buildingId);
            });
        }
    }
}
