<?php

namespace App\Http\Requests\Examination;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListExaminationsRequest extends ListRequest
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

        if ($this->query('sort') === null && $this->query('sort_by') !== null) {
            $merge['sort'] = $this->query('sort_by');
        }

        if ($this->query('direction') === null && $this->query('sort_direction') !== null) {
            $merge['direction'] = $this->query('sort_direction');
        }

        if ($this->query('polyclinic_id') === null && $this->query('polyclinic') !== null) {
            $rawPolyclinic = trim((string) $this->query('polyclinic'));
            if ($rawPolyclinic !== '' && ! in_array(strtolower($rawPolyclinic), ['all', 'semua poliklinik'], true)) {
                if (ctype_digit($rawPolyclinic)) {
                    $merge['polyclinic_id'] = (int) $rawPolyclinic;
                } else {
                    $merge['polyclinic'] = $rawPolyclinic;
                }
            }
        }

        if ($this->query('doctor_id') === null && $this->query('doctor') !== null) {
            $rawDoctor = trim((string) $this->query('doctor'));
            if ($rawDoctor !== '' && ! in_array(strtolower($rawDoctor), ['all', 'semua dokter pemeriksa'], true)) {
                if (ctype_digit($rawDoctor)) {
                    $merge['doctor_id'] = (int) $rawDoctor;
                } else {
                    $merge['doctor'] = $rawDoctor;
                }
            }
        }

        if ($this->query('guarantor_id') === null && $this->query('guarantor') !== null) {
            $rawGuarantor = trim((string) $this->query('guarantor'));
            if ($rawGuarantor !== '' && ! in_array(strtolower($rawGuarantor), ['all', 'semua penjamin'], true)) {
                if (ctype_digit($rawGuarantor)) {
                    $merge['guarantor_id'] = (int) $rawGuarantor;
                } else {
                    $merge['guarantor'] = $rawGuarantor;
                }
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    protected function sorts(): array
    {
        return [
            'antrian' => 'trx_antrian.no_antrian',
            'queue_number' => 'trx_antrian.no_antrian',
            'waktu' => 'trx_admisi.waktu_admisi',
            'waktu_mulai_periksa' => 'trx_visit.waktu_mulai_periksa',
            'nama' => 'master_person_index.nama',
            'patient_name' => 'master_person_index.nama',
            'klinik' => 'ref_poliklinik.nama',
            'id_poliklinik' => 'trx_visit.id_poliklinik',
            'dokter' => 'doctor_person.nama',
            'created_at' => 'trx_visit.created_at',
            'status_dilayani' => 'trx_visit.status_dilayani',
            'id' => 'trx_visit.id',
        ];
    }

    /** @return array{0: string, 1: string} */
    protected function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    /** @return array<int, string> */
    protected function searchColumns(): array
    {
        return [
            'master_person_index.nama',
            'master_person_index.no_ktp',
            'ref_pasien.no_rm',
            'trx_antrian.no_antrian',
            'trx_admisi.kode_booking',
        ];
    }

    /** @return array<string, array<int, string>> */
    protected function filterRules(): array
    {
        return [
            'polyclinic_id' => ['nullable', 'integer', 'min:1'],
            'polyclinic' => ['nullable', 'string', 'max:150'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
            'doctor' => ['nullable', 'string', 'max:150'],
            'guarantor_id' => ['nullable', 'integer', 'min:1'],
            'guarantor' => ['nullable', 'string', 'max:150'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @param Builder<covariant Model> $query */
    protected function applyFilters(Builder $query): void
    {
        $polyclinicId = $this->validated('polyclinic_id');
        if ($polyclinicId !== null) {
            $query->where('trx_visit.id_poliklinik', (int) $polyclinicId);
        } elseif (($polyclinic = trim((string) $this->validated('polyclinic'))) !== '') {
            if (! in_array(strtolower($polyclinic), ['all', 'semua poliklinik'], true)) {
                $query->where('ref_poliklinik.nama', $polyclinic);
            }
        }

        $doctorId = $this->validated('doctor_id');
        if ($doctorId !== null) {
            $query->where('trx_visit.id_dokter', (int) $doctorId);
        } elseif (($doctor = trim((string) $this->validated('doctor'))) !== '') {
            if (! in_array(strtolower($doctor), ['all', 'semua dokter pemeriksa'], true)) {
                $like = '%'.mb_strtolower($doctor, 'UTF-8').'%';
                $query->whereRaw('LOWER(doctor_person.nama) LIKE ?', [$like]);
            }
        }

        $guarantorId = $this->validated('guarantor_id');
        if ($guarantorId !== null) {
            $query->where('trx_admisi.id_jenis_asuransi', (int) $guarantorId);
        } elseif (($guarantor = trim((string) $this->validated('guarantor'))) !== '') {
            if (! in_array(strtolower($guarantor), ['all', 'semua penjamin'], true)) {
                $query->where('ref_jenis_asuransi.jenis_asuransi', $guarantor);
            }
        }

        $date = $this->validated('date');
        $dateFrom = $this->validated('date_from');
        $dateTo = $this->validated('date_to');

        if (is_string($dateFrom) && $dateFrom !== '' && is_string($dateTo) && $dateTo !== '') {
            $query->where('trx_admisi.waktu_admisi', '>=', $dateFrom.' 00:00:00')
                ->where('trx_admisi.waktu_admisi', '<=', $dateTo.' 23:59:59');
        } elseif (is_string($dateFrom) && $dateFrom !== '') {
            $query->where('trx_admisi.waktu_admisi', '>=', $dateFrom.' 00:00:00');
        } elseif (is_string($dateTo) && $dateTo !== '') {
            $query->where('trx_admisi.waktu_admisi', '<=', $dateTo.' 23:59:59');
        } elseif (is_string($date) && $date !== '') {
            $query->where('trx_admisi.waktu_admisi', '>=', $date.' 00:00:00')
                ->where('trx_admisi.waktu_admisi', '<=', $date.' 23:59:59');
        }

        $status = $this->validated('status');
        if (is_string($status) && $status !== '') {
            $normalized = strtolower(trim($status));
            if (! in_array($normalized, ['all', 'semua status'], true) && isset(self::STATUS_MAP[$normalized])) {
                $query->where('trx_visit.status_dilayani', self::STATUS_MAP[$normalized]);
            }
        }
    }
}
