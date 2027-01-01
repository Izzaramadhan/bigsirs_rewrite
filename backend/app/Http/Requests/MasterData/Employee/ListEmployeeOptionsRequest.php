<?php

namespace App\Http\Requests\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class ListEmployeeOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        $isActive = $this->query('is_active');
        match ($isActive) {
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
            'position_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'role' => ['sometimes', 'nullable', 'string', Rule::in(['pharmacist', 'assistant_pharmacist'])],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'master_person_index.nama'];
    }

    protected function searchColumns(): array
    {
        return ['master_person_index.nama', 'ref_pegawai.nip'];
    }

    protected function searchRelations(): array
    {
        return [
            'position' => ['jabatan'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('ref_pegawai.status', $active ? ActiveFlag::Active : ActiveFlag::Inactive));

        $positionId = $this->validated('position_id');
        if ($positionId !== null) {
            $query->where('ref_pegawai.id_jabatan', $positionId);
        }

        $role = $this->validated('role');
        if ($role === 'pharmacist') {
            $query->whereHas('position', static function (Builder $pos): void {
                $pos->where('status', ActiveFlag::Active->value)
                    ->where(static function (Builder $match): void {
                        $match->whereIn('kode', ['APT', 'JBT-APT'])
                            ->orWhereRaw("LOWER(jabatan) LIKE '%apoteker%'");
                    })
                    ->whereRaw("LOWER(jabatan) NOT LIKE '%asisten%'")
                    ->whereNotIn('kode', ['AA', 'JBT-AA']);
            });
        } elseif ($role === 'assistant_pharmacist') {
            $query->whereHas('position', static function (Builder $pos): void {
                $pos->where('status', ActiveFlag::Active->value)
                    ->where(static function (Builder $match): void {
                        $match->whereIn('kode', ['AA', 'JBT-AA', 'TTK'])
                            ->orWhereRaw("LOWER(jabatan) LIKE '%asisten apoteker%'")
                            ->orWhereRaw("LOWER(jabatan) LIKE '%teknis kefarmasian%'");
                    });
            });
        }
    }
}
