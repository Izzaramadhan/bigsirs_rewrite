<?php

namespace App\Http\Resources\Admission;

use App\Enums\ActiveFlag;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdmissionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Admission $admission */
        $admission = $this->resource;

        $patient = $this->whenLoaded('patient');
        $patientModel = $patient instanceof Patient ? $patient : null;
        $person = $patientModel !== null && $patientModel->relationLoaded('person') ? $patientModel->person : null;
        $personModel = $person instanceof MasterPersonIndex ? $person : null;

        $guarantor = $this->whenLoaded('guarantor');
        $guarantorModel = $guarantor instanceof Guarantor ? $guarantor : null;
        if ($guarantorModel === null && $patientModel !== null && $patientModel->relationLoaded('guarantor') && $patientModel->guarantor instanceof Guarantor) {
            $guarantorModel = $patientModel->guarantor;
        }

        $referral = $this->whenLoaded('referralSource');
        $referralModel = $referral instanceof ReferralSource ? $referral : null;

        $visit = $this->whenLoaded('latestVisit');
        $visitModel = $visit instanceof Visit ? $visit : null;

        $polyclinic = $visitModel !== null && $visitModel->relationLoaded('polyclinic') ? $visitModel->polyclinic : null;
        $polyclinicModel = $polyclinic instanceof Polyclinic ? $polyclinic : null;

        $doctor = $visitModel !== null && $visitModel->relationLoaded('doctor') ? $visitModel->doctor : null;
        $doctorModel = $doctor instanceof Doctor ? $doctor : null;
        $doctorPerson = $doctorModel !== null && $doctorModel->relationLoaded('person') ? $doctorModel->person : null;
        $doctorSpec = $doctorModel !== null && $doctorModel->relationLoaded('specialization') ? $doctorModel->specialization : null;

        $queue = $this->whenLoaded('queue');
        $queueModel = $queue instanceof Queue ? $queue : null;
        if ($queueModel === null && $visitModel !== null && $visitModel->relationLoaded('queue') && $visitModel->queue instanceof Queue) {
            $queueModel = $visitModel->queue;
        }

        $rawNik = $personModel?->no_ktp !== null ? (string) $personModel->no_ktp : null;
        $maskedNik = null;
        if ($rawNik !== null && $rawNik !== '') {
            $visible = min(4, strlen($rawNik));
            $maskedNik = substr($rawNik, 0, $visible).str_repeat('*', max(0, strlen($rawNik) - $visible));
        }

        $serviceStatusRaw = strtolower((string) ($visitModel !== null ? ($visitModel->status_dilayani ?? 'tidak') : 'tidak'));
        $statusLabel = match (true) {
            $admission->isDeleted() || $admission->status === ActiveFlag::Inactive => 'Dibatalkan',
            $serviceStatusRaw === 'ya' => 'Selesai',
            $serviceStatusRaw === 'proses' => 'Sedang Diperiksa',
            default => 'Menunggu',
        };

        $guarantorName = $guarantorModel !== null ? $guarantorModel->jenis_asuransi : 'UMUM';
        $isServiceLocked = $visitModel?->isServiceLocked() ?? false;
        $hasLockedVisitInAdmission = $isServiceLocked || (
            $admission->relationLoaded('visits') && $admission->visits->contains(
                static fn (Visit $v): bool => (int) $v->status === 1 && $v->isServiceLocked(),
            )
        );
        $canChangeClinic = $visitModel !== null ? $visitModel->canChangePolyclinic() : true;
        $canCancel = $visitModel !== null ? $visitModel->canCancel() : true;

        $visitType = match ($admission->cara_masuk) {
            'igd' => 'igd',
            default => 'rawat-jalan',
        };

        $familyName = $admission->nama_keluarga_dekat ?? $personModel?->nama_keluarga_dekat;
        $familyRel = $admission->hubungan_keluarga_dekat ?? $personModel?->hubungan_keluarga_dekat;
        $familyPhone = $admission->nohp_keluarga_dekat ?? $personModel?->nohp_keluarga_dekat;
        $familyAddress = $admission->alamat_keluarga_dekat ?? $personModel?->alamat_keluarga_dekat;

        $waktu = $admission->waktu_admisi ?? $admission->created_at;

        return [
            'id' => $admission->id,
            'admission_number' => 'ADM-'.str_pad((string) $admission->id, 6, '0', STR_PAD_LEFT),
            'visit_id' => $visitModel?->id,
            'queue_id' => $queueModel?->id,
            'queue_number' => $queueModel?->no_antrian,
            'admission_date' => $waktu->format('Y-m-d'),
            'admission_time' => $waktu->format('H:i:s'),
            'admission_datetime' => $waktu->format('Y-m-d H:i:s'),
            'patient_id' => $admission->id_pasien,
            'patient_name' => $personModel?->nama,
            'medical_record_number' => $patientModel?->no_rm,
            'nik' => $rawNik,
            'nik_masked' => $maskedNik,
            'gender' => $personModel?->gender,
            'birth_date' => $personModel?->tgl_lahir?->format('Y-m-d'),
            'phone' => $personModel?->no_hp,
            'address' => $personModel?->alamat,
            'patient' => $patientModel !== null ? [
                'id' => $patientModel->id,
                'person_id' => $patientModel->id_mpi,
                'name' => $personModel?->nama,
                'medical_record_number' => $patientModel->no_rm,
                'nik' => $rawNik,
                'nik_masked' => $maskedNik,
                'gender' => $personModel?->gender,
                'birth_date' => $personModel?->tgl_lahir?->format('Y-m-d'),
                'phone' => $personModel?->no_hp,
                'address' => $personModel?->alamat,
                'hak_kelas' => $personModel?->hak_kelas,
            ] : null,
            'polyclinic_id' => $visitModel?->id_poliklinik,
            'polyclinic_name' => $polyclinicModel?->nama,
            'polyclinic' => $polyclinicModel !== null ? [
                'id' => $polyclinicModel->id,
                'code' => ($polyclinicModel->kode === null || $polyclinicModel->kode === '') ? null : $polyclinicModel->kode,
                'name' => $polyclinicModel->nama,
                'service_type' => $polyclinicModel->jenis?->value,
            ] : null,
            'doctor_id' => $visitModel?->id_dokter,
            'doctor_name' => $doctorPerson instanceof MasterPersonIndex ? $doctorPerson->nama : null,
            'doctor' => $doctorModel !== null ? [
                'id' => $doctorModel->id,
                'name' => $doctorPerson instanceof MasterPersonIndex ? $doctorPerson->nama : null,
                'specialization_name' => $doctorSpec?->nama_spesialisasi,
            ] : null,
            'guarantor_id' => $admission->id_jenis_asuransi,
            'guarantor_name' => $guarantorName,
            'guarantor_type' => $guarantorName,
            'guarantor' => $guarantorModel !== null ? [
                'id' => $guarantorModel->id,
                'name' => $guarantorModel->jenis_asuransi,
                'type' => $guarantorModel->type?->value,
                'code' => ($guarantorModel->kode === null || $guarantorModel->kode === '') ? null : $guarantorModel->kode,
            ] : null,
            'insurance_number' => ($admission->no_bpjs === null || $admission->no_bpjs === '') ? null : $admission->no_bpjs,
            'referral_source_id' => $admission->id_asal_rujukan,
            'referral_source' => $referralModel !== null ? [
                'id' => $referralModel->id,
                'code' => $referralModel->kode,
                'name' => $referralModel->nama,
            ] : null,
            'referral_name' => ($admission->asal_rujukan === null || $admission->asal_rujukan === '') ? null : $admission->asal_rujukan,
            'visit_type' => $visitType,
            'case_type' => $visitModel?->kasus,
            'notes' => ($admission->keterangan === null || $admission->keterangan === '') ? null : $admission->keterangan,
            'kode_booking' => ($admission->kode_booking === null || $admission->kode_booking === '') ? null : $admission->kode_booking,
            'emergency_contact' => [
                'name' => ($familyName === null || $familyName === '') ? null : $familyName,
                'relationship' => ($familyRel === null || $familyRel === '') ? null : $familyRel,
                'phone' => ($familyPhone === null || $familyPhone === '') ? null : $familyPhone,
                'address' => ($familyAddress === null || $familyAddress === '') ? null : $familyAddress,
            ],
            'status' => $statusLabel,
            'service_status' => $visitModel !== null ? ($visitModel->status_dilayani ?? 'Tidak') : 'Tidak',
            'pharmacy_checked' => $visitModel !== null ? ($visitModel->cek_farmasi ?? 'Tidak') : 'Tidak',
            'billing_checked' => $visitModel !== null ? ($visitModel->cek_billing ?? 'Tidak') : 'Tidak',
            'payment_status' => $visitModel !== null ? ($visitModel->cek_lunas_visit ?? 'belum bayar') : 'belum bayar',
            'is_service_locked' => $isServiceLocked,
            'is_header_locked' => $hasLockedVisitInAdmission,
            'can_change_clinic' => $canChangeClinic,
            'cannot_change_reason' => $visitModel?->cannotChangeReason(),
            'can_cancel' => $canCancel,
            'created_at' => $admission->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
