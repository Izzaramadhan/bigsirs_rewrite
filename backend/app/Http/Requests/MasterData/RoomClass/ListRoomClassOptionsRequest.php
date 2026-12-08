<?php

namespace App\Http\Requests\MasterData\RoomClass;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListRoomClassOptionsRequest extends LookupRequest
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

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive));
    }
}
