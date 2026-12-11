<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\NursingExamination;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveClinicalAssessment
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @param array<string, mixed> $columns */
    public function handle(int $visitId, array $columns): ClinicalExamination
    {
        return DB::transaction(function () use ($visitId, $columns): ClinicalExamination {
            $visit = $this->finder->findOrFail($visitId, ['admission.patient.person'], lock: true);
            $this->finder->assertServiceEditable($visit);

            return $this->writeForVisit($visit, $columns);
        });
    }

    /**
     * Memisahkan kepemilikan kolom per peran agar simpan Dokter lalu Perawat (dan sebaliknya)
     * tidak saling menimpa kolom masing-masing di visit yang sama.
     *
     * @param  array<string, mixed>  $columns
     */
    public function writeForVisit(Visit $visit, array $columns): ClinicalExamination
    {
        $role = (string) ($columns['role'] ?? 'dokter');

        if ($role === 'perawat') {
            if (! VisitFinder::hasActiveStaffForRole('perawat|ners|keperawatan')) {
                throw ValidationException::withMessages([
                    'nurse_id' => ['Belum ada pegawai berjabatan perawat yang aktif di master pegawai.'],
                ]);
            }

            if (! empty($columns['nurse_id'])) {
                $employee = Employee::query()
                    ->with('position:id,jabatan,status')
                    ->whereKey((int) $columns['nurse_id'])
                    ->where('status', ActiveFlag::Active->value)
                    ->lockForUpdate()
                    ->first();

                $positionName = $employee?->position !== null ? $employee->position->jabatan : '';
                if (! $employee instanceof Employee || preg_match('/perawat|ners|keperawatan/i', $positionName) !== 1) {
                    throw ValidationException::withMessages([
                        'nurse_id' => ['Pegawai yang dipilih bukan perawat aktif pada master pegawai.'],
                    ]);
                }

                $visit->id_perawat = $employee->id;
                $visit->save();
            } elseif ((int) $visit->id_perawat <= 0) {
                throw ValidationException::withMessages([
                    'nurse_id' => ['Perawat pemeriksa wajib dipilih sebelum menyimpan asesmen perawat.'],
                ]);
            }
        }

        if ($role === 'dokter' && ! empty($columns['has_doctor_id']) && $columns['doctor_id'] !== null) {
            $doctor = Doctor::query()
                ->whereKey((int) $columns['doctor_id'])
                ->where('status', ActiveFlag::Active->value)
                ->lockForUpdate()
                ->first();

            if (! $doctor instanceof Doctor) {
                throw ValidationException::withMessages([
                    'doctor_id' => ['Dokter penanggung jawab (DPJP) tidak ditemukan atau tidak aktif.'],
                ]);
            }

            $visit->id_dokter = $doctor->id;
            $visit->save();
        }

        $clinical = ClinicalExamination::query()
            ->where('id_visit', $visit->id)
            ->where('status', 1)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $attributes = [
            'id_visit' => $visit->id,
            'status' => 1,
        ];

        $doctorColumns = [
            'subjek_keluhan',
            'subjektif',
            'objektif',
            'ket_diagnosis_mulut',
            'planning',
            'advice',
            'kepala',
            'leher',
            'thorax',
            'abdomen',
            'ekstremitas_all',
            'ket_lain',
        ];

        if ($role === 'dokter') {
            foreach ($doctorColumns as $col) {
                if (array_key_exists($col, $columns) && $columns[$col] !== null) {
                    $attributes[$col] = $columns[$col];
                }
            }
            if (! empty($columns['has_keadaan_umum']) && $columns['keadaan_umum'] !== null) {
                $attributes['keadaan_umum'] = $columns['keadaan_umum'];
            }
            if (! empty($columns['has_pemeriksaan_fisik']) && $columns['pemeriksaan_fisik'] !== null) {
                $attributes['pemeriksaan_fisik'] = $columns['pemeriksaan_fisik'];
            }
            $attributes['waktu_verifikasi_dpjp'] = now('Asia/Jakarta');
        } else {
            // Perawat hanya menulis status_merokok & kesadaran di trx_pemeriksaan
            // (tidak menimpa subjek_keluhan/SOAP/advice milik Dokter).
            if (! empty($columns['has_status_merokok']) && $columns['status_merokok'] !== null) {
                $attributes['status_merokok'] = $columns['status_merokok'];
            }
            if (! empty($columns['has_kesadaran']) && $columns['kesadaran'] !== null) {
                $attributes['kesadaran'] = $columns['kesadaran'];
            }
        }

        if (! empty($columns['has_allergy'])) {
            $note = (string) $columns['allergy_note'];
            $isEmpty = $note === '' || strtolower($note) === 'tidak ada' || $note === '-';
            $attributes['riwayat_alergi_obat_makanan'] = $isEmpty ? 'Tidak' : 'Ada';
            $attributes['ket_riwayat_alergi_obat_makanan'] = $isEmpty ? '' : $note;

            $patient = $visit->admission?->patient;
            if ($patient instanceof Patient) {
                $patient->alergi = $isEmpty ? 'tidak' : 'ada';
                $patient->ket_alergi = $isEmpty ? '' : $note;
                $patient->save();

                $person = $patient->person;
                if ($person instanceof MasterPersonIndex) {
                    $person->alergi_lainnya = $isEmpty ? '' : $note;
                    $person->save();
                }
            }
        }

        if ($clinical instanceof ClinicalExamination) {
            $clinical->fill($attributes);
            $clinical->save();
        } else {
            $clinical = ClinicalExamination::create([
                ...$attributes,
                'created_at' => now('Asia/Jakarta'),
            ]);
        }

        if ($role === 'perawat') {
            $nursing = NursingExamination::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $nursingComplaint = ! empty($columns['has_chief_complaint']) && $columns['subjek_keluhan'] !== null
                ? (string) $columns['subjek_keluhan']
                : ($nursing instanceof NursingExamination ? $nursing->ket_diagnosis_keperawatan : '');

            $nursingNote = null;
            if (! empty($columns['has_nursing_notes']) && $columns['nursing_notes'] !== null) {
                $nursingNote = trim((string) $columns['nursing_notes']);
            } elseif (! empty($columns['has_pemeriksaan_fisik']) && $columns['pemeriksaan_fisik'] !== null) {
                $nursingNote = trim((string) $columns['pemeriksaan_fisik']);
            }

            $nursingAdvice = ! empty($columns['has_advice']) && $columns['advice'] !== null
                ? (string) $columns['advice']
                : ($nursing instanceof NursingExamination ? $nursing->ket_rencana_intervensi : '');

            $nursingData = [
                'id_visit' => $visit->id,
                'id_dpjp' => $visit->id_dokter > 0 ? $visit->id_dokter : null,
                'ket_diagnosis_keperawatan' => $nursingComplaint,
                'implementasi' => $nursingNote ?? ($nursing instanceof NursingExamination ? $nursing->implementasi : ''),
                'ket_rencana_intervensi' => $nursingAdvice,
                'waktu_selesai_general_asesmen' => now('Asia/Jakarta'),
                'status' => 1,
            ];

            if ($nursing instanceof NursingExamination) {
                $nursing->fill($nursingData);
                $nursing->save();
            } else {
                NursingExamination::create([
                    ...$nursingData,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }
        }

        return $clinical;
    }
}
