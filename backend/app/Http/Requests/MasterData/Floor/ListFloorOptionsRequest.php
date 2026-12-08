<?php

namespace App\Http\Requests\MasterData\Floor;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use App\Models\MasterData\Floor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListFloorOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true', '1' => $this->merge(['is_active' => true]),
            'false', '0' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'building_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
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
            'building' => ['nama'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static function (Builder $status, bool $active): void {
            if ($active) {
                /** @var Builder<Floor> $status */
                Floor::constrainOperationalActive($status);
            } else {
                $status->where('status', ActiveFlag::Inactive);
            }
        });

        $buildingId = $this->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->where('id_gedung', (int) $buildingId);
        }
    }
}
