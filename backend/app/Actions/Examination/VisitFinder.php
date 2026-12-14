<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Examination\PatientDiagnosis;
use App\Models\MasterData\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

final class VisitFinder
{
    /** @return array<int, string> */
    public static function listRelations(): array
    {
        return [
            'polyclinic:id,kode,nama,status',
            'doctor:id,id_mpi,id_spesialisasi,status',
            'doctor.person:id,nama',
            'nurse:id,id_mpi,nip,id_jabatan,status',
            'nurse.person:id,nama',
            'nurse.position:id,kode,jabatan',
            'admission:id,id_pasien,id_jenis_asuransi,waktu_admisi,keterangan,alasan_datang,status,deleted_at',
            'admission.patient:id,id_mpi,id_jenis_asuransi,no_rm,alergi,ket_alergi,status,deleted_at',
            'admission.patient.person:id,nama,no_ktp,gender,tempat_lahir,tgl_lahir,alamat,no_hp,gol_darah,alergi_obat,alergi_makanan,alergi_lainnya',
            'admission.guarantor:id,jenis_asuransi,type',
            'queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
            'admission.queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
        ];
    }

    /** @return array<int, string> */
    public static function detailRelations(): array
    {
        return [
            ...self::listRelations(),
            'vitalSign',
            'clinicalExamination',
            'nursingExamination',
            'midwiferyAssessment',
            'midwiferyAssessment.midwife:id,id_mpi,nip,id_jabatan,status',
            'midwiferyAssessment.midwife.person:id,nama',
            'followUpHandling:id,nama,kode_inacbg,status',
            'diagnoses.icd10:id,code,nama,status',
            'diagnoses.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'icd9Procedures.icd9:id,kode,nama,status',
            'icd9Procedures.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'odontograms:id,id_visit,no_gigi,kategori_gigi,asesmen,status',
            'procedureOrders.procedure:id,kode,nama,satuan,harga,status',
            'procedureOrders.odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'procedureOrders.medicalFees.actor:id,id_mpi,id_jabatan,status',
            'procedureOrders.medicalFees.actor.person:id,nama',
            'procedureOrders.medicalFees.actor.position:id,jabatan',
            'procedureOrders.billingDetails:id,ref_id_trx_tindakan,status',
            ...array_map(static fn (string $rel): string => 'prescriptionOrders.'.$rel, SavePrescriptionOrder::relations()),
            ...array_map(static fn (string $rel): string => 'labOrders.'.$rel, SaveLabOrder::relations()),
            ...array_map(static fn (string $rel): string => 'radiologyOrders.'.$rel, SaveRadiologyOrder::relations()),
            ...array_map(static fn (string $rel): string => 'surgerySchedules.'.$rel, SaveSurgerySchedule::relations()),
            ...array_map(static fn (string $rel): string => 'vkProcedureLogs.'.$rel, SaveVkProcedureLog::relations()),
            ...array_map(static fn (string $rel): string => 'surgeryReports.'.$rel, SaveSurgeryReport::relations()),
        ];
    }

    /**
     * @param  array<int, string>  $with
     */
    public function findOrFail(int $visitId, array $with = [], bool $lock = false): Visit
    {
        if (! in_array('admission', $with, true) && ! collect($with)->contains(static fn (string $rel): bool => str_starts_with($rel, 'admission.'))) {
            $with[] = 'admission';
        }

        $query = Visit::query()
            ->whereKey($visitId)
            ->where('status', 1)
            ->where('id_admisi', '>', 0)
            ->whereHas('admission', static function (Builder $admissionQuery): void {
                $admissionQuery->where('status', ActiveFlag::Active->value);
            })
            ->with($with);

        if ($lock) {
            $query->lockForUpdate();
        }

        $visit = $query->first();

        if (! $visit instanceof Visit || $visit->admission === null) {
            throw (new ModelNotFoundException)->setModel(Visit::class, [$visitId]);
        }

        return $visit;
    }

    public function assertServiceEditable(Visit $visit): void
    {
        if (! $visit->isServiceLocked()) {
            return;
        }

        throw ValidationException::withMessages([
            'status' => ['Pelayanan kunjungan sudah selesai atau terkunci oleh farmasi/billing, catatan tidak dapat diubah.'],
        ]);
    }

    /**
     * Pastikan data wajib klinis sebelum kunjungan diselesaikan (BR-18, AC-PRK-06, AC-RSM-02).
     */
    public function assertReadyToComplete(Visit $visit): void
    {
        $missing = [];
        $errors = [];

        $hasPrimaryDiagnosis = PatientDiagnosis::query()
            ->where('id_visit', $visit->id)
            ->where('status', ActiveFlag::Active->value)
            ->whereRaw("LOWER(kategori) = 'primer'")
            ->exists();

        if (! $hasPrimaryDiagnosis) {
            $missing[] = 'Diagnosis Utama (ICD-10 Primer)';
            $errors['diagnosis'] = ['Minimal satu diagnosis utama (Primer) wajib diisi sebelum pemeriksaan diselesaikan.'];
        }

        if ((int) ($visit->id_penanganan_lanjutan ?? 0) <= 0) {
            $missing[] = 'Penanganan Lanjutan';
            $errors['follow_up_handling_id'] = ['Penanganan lanjutan wajib dipilih sebelum pemeriksaan diselesaikan.'];
        }

        if ((int) ($visit->id_dokter ?? 0) <= 0) {
            $missing[] = 'Dokter Pemeriksa (DPJP)';
            $errors['doctor_id'] = ['Dokter pemeriksa (DPJP) wajib diisi sebelum pemeriksaan diselesaikan.'];
        }

        if ($missing !== []) {
            $errors['status'] = ['Pemeriksaan belum dapat diselesaikan. Data wajib belum lengkap: '.implode(', ', $missing).'.'];

            throw ValidationException::withMessages($errors);
        }
    }

    public static function hasActiveStaffForRole(string $rolePattern): bool
    {
        return Employee::query()
            ->where('status', ActiveFlag::Active->value)
            ->whereHas('position', static function (Builder $posQuery) use ($rolePattern): void {
                $posQuery->where('status', ActiveFlag::Active->value)
                    ->where(static function (Builder $nameQuery) use ($rolePattern): void {
                        foreach (explode('|', $rolePattern) as $keyword) {
                            $nameQuery->orWhereRaw('LOWER(jabatan) LIKE ?', ['%'.strtolower(trim($keyword)).'%']);
                        }
                    });
            })
            ->exists();
    }
}
