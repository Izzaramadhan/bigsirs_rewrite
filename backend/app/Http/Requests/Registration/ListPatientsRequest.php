<?php

namespace App\Http\Requests\Registration;

use App\Http\Requests\ListRequest;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListPatientsRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->exists('search') && $this->exists('q')) {
            $this->merge(['search' => $this->input('q')]);
        }
    }

    protected function sorts(): array
    {
        return [
            'registered_at' => 'ref_pasien.created_at',
            'medical_record_number' => 'ref_pasien.no_rm',
            'name' => 'master_person_index.nama',
        ];
    }

    protected function defaultSort(): array
    {
        return ['registered_at', 'desc'];
    }

    /** @return array<string, array<int, string>> */
    protected function filterRules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'birth_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'guarantor_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
        ];
    }

    protected function applyFilters(Builder $query): void
    {
        $query->select('ref_pasien.*')
            ->join('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->where(function (Builder $sub): void {
                NotDeletedScope::constrain(
                    $sub->getQuery(),
                    'master_person_index.deleted_at',
                    (new MasterPersonIndex)->deletedMarker(),
                );
            });

        $search = $this->validated('search');
        if (is_string($search) && trim($search) !== '') {
            self::applyPatientKeywordFilter($query, $search);
        }

        $birthDate = $this->validated('birth_date');
        if (is_string($birthDate) && $birthDate !== '') {
            $query->whereDate('master_person_index.tgl_lahir', $birthDate);
        }

        $guarantorId = $this->validated('guarantor_id');
        if ($guarantorId !== null) {
            $query->where('ref_pasien.id_jenis_asuransi', (int) $guarantorId);
        }

        $isActive = $this->validated('is_active');
        if ($isActive === null || $this->boolean('is_active')) {
            $query->where('ref_pasien.status', '1');
        } else {
            $query->where('ref_pasien.status', '0');
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    public static function applyPatientKeywordFilter(Builder $query, string $keyword): void
    {
        $normalized = preg_replace('/\s+/u', ' ', trim($keyword)) ?? trim($keyword);
        $likeTerm = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($normalized, 'UTF-8')).'%';
        $strippedRm = preg_replace('/^rm-?/i', '', $normalized) ?? $normalized;
        $strippedRm = str_replace('-', '', $strippedRm);
        $likeStrippedRm = $strippedRm !== ''
            ? '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($strippedRm, 'UTF-8')).'%'
            : null;

        $query->where(function (Builder $sub) use ($likeTerm, $likeStrippedRm): void {
            $sub->whereRaw("LOWER(ref_pasien.no_rm) LIKE ? ESCAPE '!'", [$likeTerm])
                ->orWhereRaw("LOWER(master_person_index.nama) LIKE ? ESCAPE '!'", [$likeTerm])
                ->orWhereRaw("CAST(master_person_index.no_ktp AS CHAR) LIKE ? ESCAPE '!'", [$likeTerm]);

            if ($likeStrippedRm !== null) {
                $sub->orWhereRaw("LOWER(REPLACE(ref_pasien.no_rm, '-', '')) LIKE ? ESCAPE '!'", [$likeStrippedRm]);
            }
        });
    }
}
