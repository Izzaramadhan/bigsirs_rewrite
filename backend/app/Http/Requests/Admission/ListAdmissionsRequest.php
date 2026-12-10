<?php

namespace App\Http\Requests\Admission;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListAdmissionsRequest extends ListRequest
{
    private const array STATUS_MAP = [
        'menunggu' => 'Tidak',
        'tidak' => 'Tidak',
        'sedang diperiksa' => 'Proses',
        'proses' => 'Proses',
        'selesai' => 'Ya',
        'ya' => 'Ya',
    ];

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->query('search') === null && $this->query('q') !== null) {
            $merge['search'] = $this->query('q');
        }

        if ($this->query('guarantor_id') === null && $this->query('guarantor') !== null) {
            $rawGuarantor = (string) $this->query('guarantor');
            if ($rawGuarantor !== '' && strtolower($rawGuarantor) !== 'all' && ctype_digit($rawGuarantor)) {
                $merge['guarantor_id'] = (int) $rawGuarantor;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    protected function sorts(): array
    {
        return [
            'waktu' => 'trx_admisi.waktu_admisi',
            'admission_datetime' => 'trx_admisi.waktu_admisi',
            'nama' => 'master_person_index.nama',
            'patient_name' => 'master_person_index.nama',
            'guarantor' => 'ref_jenis_asuransi.jenis_asuransi',
            'asuransi' => 'ref_jenis_asuransi.jenis_asuransi',
            'created_at' => 'trx_admisi.created_at',
            'id' => 'trx_admisi.id',
        ];
    }

    protected function defaultSort(): array
    {
        return ['waktu', 'desc'];
    }

    protected function searchColumns(): array
    {
        return [
            'master_person_index.nama',
            'master_person_index.no_ktp',
            'ref_pasien.no_rm',
            'trx_admisi.kode_booking',
        ];
    }

    protected function searchRelations(): array
    {
        return [
            'queue' => ['no_antrian'],
            'latestVisit.polyclinic' => ['nama', 'kode'],
            'latestVisit.doctor.person' => ['nama'],
        ];
    }

    protected function filterRules(): array
    {
        return [
            'guarantor_id' => ['nullable', 'integer', 'min:1'],
            'polyclinic_id' => ['nullable', 'integer', 'min:1'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $guarantorId = $this->validated('guarantor_id');
        if ($guarantorId !== null) {
            $query->where('trx_admisi.id_jenis_asuransi', (int) $guarantorId);
        }

        $date = $this->validated('date');
        if (is_string($date) && $date !== '') {
            $query->whereDate('trx_admisi.waktu_admisi', $date);
        }

        $dateFrom = $this->validated('date_from');
        if (is_string($dateFrom) && $dateFrom !== '') {
            $query->whereDate('trx_admisi.waktu_admisi', '>=', $dateFrom);
        }

        $dateTo = $this->validated('date_to');
        if (is_string($dateTo) && $dateTo !== '') {
            $query->whereDate('trx_admisi.waktu_admisi', '<=', $dateTo);
        }

        $polyclinicId = $this->validated('polyclinic_id');
        $doctorId = $this->validated('doctor_id');
        $rawStatus = $this->validated('status');
        $mappedStatus = null;
        if (is_string($rawStatus) && trim($rawStatus) !== '' && strtolower(trim($rawStatus)) !== 'all') {
            $mappedStatus = self::STATUS_MAP[strtolower(trim($rawStatus))] ?? null;
            if ($mappedStatus === null) {
                $query->whereRaw('1 = 0');

                return;
            }
        }

        if ($polyclinicId !== null || $doctorId !== null || $mappedStatus !== null) {
            $query->whereHas('latestVisit', function (Builder $visit) use ($polyclinicId, $doctorId, $mappedStatus): void {
                if ($polyclinicId !== null) {
                    $visit->where('id_poliklinik', (int) $polyclinicId);
                }
                if ($doctorId !== null) {
                    $visit->where('id_dokter', (int) $doctorId);
                }
                if ($mappedStatus !== null) {
                    $visit->whereRaw('LOWER(status_dilayani) = ?', [strtolower($mappedStatus)]);
                }
            });
        }
    }
}
