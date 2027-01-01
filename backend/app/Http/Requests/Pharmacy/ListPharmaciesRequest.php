<?php

namespace App\Http\Requests\Pharmacy;

use App\Http\Requests\ListRequest;
use App\Support\Pharmacy\PharmacyStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class ListPharmaciesRequest extends ListRequest
{
    public const int PHARMACY_DEFAULT_PER_PAGE = 10;

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->query('search') === null && $this->query('q') !== null) {
            $merge['search'] = $this->query('q');
        }

        if ($this->query('sort') === null && $this->query('sort_by') !== null) {
            $merge['sort'] = $this->query('sort_by');
        }

        if ($this->query('direction') === null && $this->query('sort_direction') !== null) {
            $merge['direction'] = $this->query('sort_direction');
        }

        if ($this->query('polyclinic_id') !== null) {
            $rawPoly = trim((string) $this->query('polyclinic_id'));
            if ($rawPoly === '' || in_array(strtolower($rawPoly), ['all', 'semua', 'semua klinik', 'semua poliklinik'], true)) {
                $merge['polyclinic_id'] = null;
            }
        }

        if ($this->query('status') !== null) {
            $merge['status'] = PharmacyStatus::normalizeFilterCode($this->query('status'));
        }

        if (! $this->exists('date_from') && ! $this->exists('date_to')) {
            $today = CarbonImmutable::now((string) config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            $merge['date_from'] = $today;
            $merge['date_to'] = $today;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['per_page'] = ['sometimes', 'integer', Rule::in([10, 25, 50, 100])];

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'date_to.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal mulai.',
            'per_page.in' => 'Jumlah data per halaman harus salah satu dari 10, 25, 50, atau 100.',
            'sort.in' => 'Kolom pengurutan yang dipilih tidak valid.',
            'direction.in' => 'Arah pengurutan harus asc atau desc.',
            'status.in' => 'Status resep yang dipilih tidak valid.',
        ];
    }

    public function perPage(): int
    {
        return $this->has('per_page') ? $this->integer('per_page') : self::PHARMACY_DEFAULT_PER_PAGE;
    }

    /** @return array<string, string> */
    protected function sorts(): array
    {
        return [
            'order_at' => 'trx_resep.created_at',
            'orderAt' => 'trx_resep.created_at',
            'admission_at' => 'trx_admisi.waktu_admisi',
            'admissionAt' => 'trx_admisi.waktu_admisi',
            'queue_number' => 'trx_antrian.no_antrian',
            'queueNumber' => 'trx_antrian.no_antrian',
            'patient_name' => 'patient_person.nama',
            'patientName' => 'patient_person.nama',
            'clinic' => 'ref_poliklinik.nama',
            'doctor' => 'sender_doctor_person.nama',
            'dispensing_status' => 'trx_resep.penyerahan_obat',
            'dispensingStatus' => 'trx_resep.penyerahan_obat',
            'status' => 'trx_resep.status_resep',
            'prescriptionStatus' => 'trx_resep.status_resep',
            'id' => 'trx_resep.id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['order_at', 'desc'];
    }

    /** @return array<int, string> */
    protected function searchColumns(): array
    {
        return [];
    }

    /** @return array<string, array<int, mixed>> */
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'status' => ['nullable', 'string', Rule::in(array_keys(PharmacyStatus::PRESCRIPTION_LABELS))],
            'polyclinic_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string|\Closure(Builder<covariant Model>, mixed): void> */
    protected function filters(): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return [
            'search' => static function (Builder $query, mixed $value): void {
                $normalized = preg_replace('/\s+/u', ' ', trim((string) $value)) ?? trim((string) $value);
                if ($normalized === '') {
                    return;
                }

                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($normalized, 'UTF-8'));
                $likeTerm = '%'.$escaped.'%';

                $strippedRm = preg_replace('/^rm-?/i', '', $normalized) ?? $normalized;
                $strippedRm = str_replace('-', '', $strippedRm);
                $likeStrippedRm = $strippedRm !== ''
                    ? '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($strippedRm, 'UTF-8')).'%'
                    : null;

                $query->where(static function (Builder $sub) use ($likeTerm, $likeStrippedRm): void {
                    $sub->whereRaw("LOWER(ref_pasien.no_rm) LIKE ? ESCAPE '!'", [$likeTerm])
                        ->orWhereRaw("LOWER(patient_person.nama) LIKE ? ESCAPE '!'", [$likeTerm])
                        ->orWhereRaw("CAST(patient_person.no_ktp AS CHAR) LIKE ? ESCAPE '!'", [$likeTerm]);

                    if ($likeStrippedRm !== null) {
                        $sub->orWhereRaw("LOWER(REPLACE(ref_pasien.no_rm, '-', '')) LIKE ? ESCAPE '!'", [$likeStrippedRm]);
                    }
                });
            },
            'date_from' => static function (Builder $query, mixed $value): void {
                $query->whereRaw(
                    'COALESCE(trx_admisi.waktu_admisi, trx_admisi.created_at) >= ?',
                    [((string) $value).' 00:00:00'],
                );
            },
            'date_to' => static function (Builder $query, mixed $value) use ($timezone): void {
                $endDate = CarbonImmutable::createFromFormat('Y-m-d', (string) $value, $timezone);
                if (! $endDate instanceof CarbonImmutable) {
                    return;
                }
                $nextDayStart = $endDate->addDay()->format('Y-m-d').' 00:00:00';
                $query->whereRaw(
                    'COALESCE(trx_admisi.waktu_admisi, trx_admisi.created_at) < ?',
                    [$nextDayStart],
                );
            },
            'status' => static function (Builder $query, mixed $value): void {
                $query->where('trx_resep.status_resep', (string) $value);
            },
            'polyclinic_id' => 'trx_visit.id_poliklinik',
        ];
    }
}
