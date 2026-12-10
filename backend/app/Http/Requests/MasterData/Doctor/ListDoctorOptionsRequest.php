<?php

namespace App\Http\Requests\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Http\Requests\LookupRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListDoctorOptionsRequest extends LookupRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        $isActive = $this->query('is_active');
        match ($isActive) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

        if ($this->query('polyclinic_id') === null && $this->query('id_poliklinik') !== null) {
            $merge['polyclinic_id'] = $this->query('id_poliklinik');
        }
        if ($this->query('date') === null && $this->query('admission_date') !== null) {
            $merge['date'] = $this->query('admission_date');
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'specialization_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'polyclinic_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'date' => ['sometimes', 'nullable', 'string', 'max:40'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
            'ids' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^\d+(,\d+)*$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    public function polyclinicId(): ?int
    {
        $raw = $this->validated('polyclinic_id');

        return is_numeric($raw) && (int) $raw > 0 ? (int) $raw : null;
    }

    public function scheduleDate(): ?string
    {
        $raw = $this->validated('date');

        return is_string($raw) && trim($raw) !== '' ? trim($raw) : null;
    }

    protected function sorts(): array
    {
        return ['name' => 'master_person_index.nama'];
    }

    protected function searchColumns(): array
    {
        return ['master_person_index.nama', 'ref_dokter.no_str', 'ref_dokter.sip', 'ref_dokter.kode_dpjp'];
    }

    protected function searchRelations(): array
    {
        return [
            'specialization' => ['nama_spesialisasi'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $this->filterStatus($query, static fn (Builder $status, bool $active) => $status->where('ref_dokter.status', $active ? ActiveFlag::Active : ActiveFlag::Inactive));

        $specializationId = $this->validated('specialization_id');
        if ($specializationId !== null) {
            $query->where('ref_dokter.id_spesialisasi', $specializationId);
        }
    }
}
