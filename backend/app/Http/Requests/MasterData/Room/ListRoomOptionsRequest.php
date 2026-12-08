<?php

namespace App\Http\Requests\MasterData\Room;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Models\MasterData\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListRoomOptionsRequest extends LookupRequest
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
            'room_class_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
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
        return ['nama', 'kode', 'deskripsi'];
    }

    protected function searchRelations(): array
    {
        return [
            'ward' => ['nama'],
            'ward.floor' => ['nama'],
            'ward.floor.building' => ['nama'],
            'roomClass' => ['nama'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static function (Builder $status, bool $active): void {
            if ($active) {
                /** @var Builder<Room> $status */
                Room::constrainOperationalActive($status);
            } else {
                $status->where('status', ActiveFlag::Inactive);
            }
        });

        $wardId = $this->validated('ward_id');
        if ($wardId !== null && $wardId !== '') {
            $query->where('id_bangsal', (int) $wardId);
        }

        $roomClassId = $this->validated('room_class_id');
        if ($roomClassId !== null && $roomClassId !== '') {
            $query->where('id_kelas', (int) $roomClassId);
        }

        $floorId = $this->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->whereHas('ward', static function (Builder $ward) use ($floorId): void {
                $ward->where('id_lantai', (int) $floorId);
            });
        }

        $buildingId = $this->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('ward.floor', static function (Builder $floor) use ($buildingId): void {
                $floor->where('id_gedung', (int) $buildingId);
            });
        }
    }
}
