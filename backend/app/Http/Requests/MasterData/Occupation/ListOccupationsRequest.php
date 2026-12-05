<?php

namespace App\Http\Requests\MasterData\Occupation;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;

final class ListOccupationsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true' => $this->merge(['is_active' => true]),
            'false' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    protected function sorts(): array
    {
        return [
            'name' => 'pekerjaan',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function searchColumns(): array
    {
        return ['pekerjaan'];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
        ];
    }
}
