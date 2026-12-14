<?php

namespace App\Http\Resources\Examination;

use App\Actions\Examination\AllergyResolver;
use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\MidwiferyAssessment;
use App\Models\Examination\NursingExamination;
use App\Models\Examination\Odontogram;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\Position;
use App\Models\Registration\Patient;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExaminationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Visit $visit */
        $visit = $this->resource;

        $admissionLoaded = $this->whenLoaded('admission');
        $admission = $admissionLoaded instanceof Admission ? $admissionLoaded : null;

        $patient = $admission !== null && $admission->relationLoaded('patient') && $admission->patient instanceof Patient
            ? $admission->patient
            : null;
        $person = $patient !== null && $patient->relationLoaded('person') && $patient->person instanceof MasterPersonIndex
            ? $patient->person
            : null;
        $guarantor = $admission !== null && $admission->relationLoaded('guarantor') && $admission->guarantor instanceof Guarantor
            ? $admission->guarantor
            : null;

        $polyclinicLoaded = $this->whenLoaded('polyclinic');
        $polyclinic = $polyclinicLoaded instanceof Polyclinic ? $polyclinicLoaded : null;

        $doctorLoaded = $this->whenLoaded('doctor');
        $doctor = $doctorLoaded instanceof Doctor ? $doctorLoaded : null;
        $doctorPerson = $doctor !== null && $doctor->relationLoaded('person') && $doctor->person instanceof MasterPersonIndex
            ? $doctor->person
            : null;

        $nurseLoaded = $this->whenLoaded('nurse');
        $nurse = $nurseLoaded instanceof Employee ? $nurseLoaded : null;
        $nursePerson = $nurse !== null && $nurse->relationLoaded('person') && $nurse->person instanceof MasterPersonIndex
            ? $nurse->person
            : null;
        $nursePosition = $nurse !== null && $nurse->relationLoaded('position') && $nurse->position instanceof Position
            ? $nurse->position
            : null;

        $queueLoaded = $this->whenLoaded('queue');
        $queue = $queueLoaded instanceof Queue && $queueLoaded->status === ActiveFlag::Active
            ? $queueLoaded
            : null;
        if (
            $queue === null
            && $admission !== null
            && $admission->relationLoaded('queue')
            && $admission->queue instanceof Queue
            && $admission->queue->status === ActiveFlag::Active
            && ((int) $admission->queue->id_visit === (int) $visit->id || (int) $admission->queue->id_visit === 0)
        ) {
            $queue = $admission->queue;
        }

        $displayTime = ($admission !== null ? $admission->waktu_admisi : null) ?? $visit->waktu_mulai_periksa ?? $visit->created_at;
        $visitDate = $displayTime->format('Y-m-d');
        $visitTime = $displayTime->format('H:i:s');
        $visitClock = $displayTime->format('H:i').' WIB';

        $birthDate = null;
        $age = null;
        if ($person?->tgl_lahir instanceof CarbonInterface) {
            $birthDate = $person->tgl_lahir->format('Y-m-d');
            $age = $person->tgl_lahir->age;
        }

        $rawServiceStatus = (string) ($visit->status_dilayani ?? 'Tidak');
        $statusLabel = match (strtolower($rawServiceStatus)) {
            'ya' => 'Selesai',
            'proses' => 'Sedang Diperiksa',
            default => 'Menunggu',
        };

        $guarantorName = $guarantor !== null ? $guarantor->jenis_asuransi : 'UMUM';
        $guarantorType = $guarantor?->type instanceof GuarantorType
            ? $guarantor->type->value
            : ($guarantor !== null ? $guarantor->jenis_asuransi : 'UMUM');

        $resolvedAllergy = AllergyResolver::resolve(
            $visit->relationLoaded('clinicalExamination') && $visit->clinicalExamination instanceof ClinicalExamination
                ? $visit->clinicalExamination
                : null,
            $patient,
            $person,
        );
        $patientAllergyNote = $resolvedAllergy['note'];

        $poliName = $polyclinic->nama ?? 'Poli Umum';
        $docName = $doctorPerson?->nama;
        $nurseName = $nursePerson?->nama;

        $data = [
            'id' => $visit->id,
            'visit_id' => $visit->id,
            'admission_id' => $visit->id_admisi,
            'patient_id' => $patient?->id,
            'medical_record_number' => $patient?->no_rm,
            'patient_name' => $person?->nama,
            'nik' => $person?->no_ktp,
            'gender' => $person?->gender,
            'birth_place' => $person?->tempat_lahir,
            'birth_date' => $birthDate,
            'age' => $age,
            'phone' => $person?->no_hp,
            'address' => $person?->alamat,
            'blood_type' => ($person !== null ? $person->gol_darah : null) ?? '-',
            'polyclinic_id' => $polyclinic !== null ? $polyclinic->id : $visit->id_poliklinik,
            'polyclinic' => $poliName,
            'doctor_id' => $doctor !== null ? $doctor->id : ($visit->id_dokter > 0 ? $visit->id_dokter : null),
            'doctor' => $docName,
            'nurse_id' => $nurse !== null ? $nurse->id : ($visit->id_perawat > 0 ? $visit->id_perawat : null),
            'nurse_name' => $nurseName,
            'guarantor_id' => $guarantor?->id,
            'guarantor' => $guarantorName,
            'guarantor_type' => $guarantorType,
            'queue_number' => ($queue !== null ? $queue->no_antrian : null) ?? '—',
            'queue_called' => $queue !== null && (string) $queue->status_panggil === '1',
            'queue_call_status' => ($queue !== null && (string) $queue->status_panggil === '1') ? 'Dipanggil' : 'Menunggu',
            'admission_date' => $visitDate,
            'admission_time' => $visitTime,
            'visit_date' => $visitDate,
            'visit_time' => $visitClock,
            'started_at' => $visit->waktu_mulai_periksa?->format('Y-m-d H:i:s'),
            'completed_at' => $visit->waktu_selesai_periksa?->format('Y-m-d H:i:s'),
            'billing_status' => $visit->cek_lunas_visit ?? 'belum bayar',
            'is_billed' => $visit->cek_billing ?? 'Tidak',
            'status' => $statusLabel,
            'service_status' => $rawServiceStatus,
            'service_locked' => $visit->isServiceLocked(),
            'complaint' => ($admission !== null ? ($admission->alasan_datang ?? $admission->keterangan) : null) ?? '',
            'created_at' => $visit->created_at->format('Y-m-d H:i:s'),
            'patient' => [
                'id' => $patient?->id,
                'medical_record_number' => $patient?->no_rm,
                'name' => $person?->nama,
                'nik' => $person?->no_ktp,
                'gender' => $person?->gender,
                'birth_place' => $person?->tempat_lahir,
                'birth_date' => $birthDate,
                'address' => $person?->alamat,
                'phone' => $person?->no_hp,
                'blood_type' => ($person !== null ? $person->gol_darah : null) ?? '-',
                'allergy_status' => ($patient !== null ? $patient->alergi : null) ?? 'tidak',
                'allergy_note' => $patient?->ket_alergi,
            ],
            'polyclinic_info' => [
                'id' => $polyclinic !== null ? $polyclinic->id : $visit->id_poliklinik,
                'name' => $poliName,
            ],
            'doctor_info' => [
                'id' => $doctor !== null ? $doctor->id : ($visit->id_dokter > 0 ? $visit->id_dokter : null),
                'name' => $docName,
            ],
            'nurse_info' => [
                'id' => $nurse !== null ? $nurse->id : ($visit->id_perawat > 0 ? $visit->id_perawat : null),
                'name' => $nurseName,
                'position' => $nursePosition?->jabatan,
            ],
            'guarantor_info' => [
                'id' => $guarantor?->id,
                'name' => $guarantorName,
                'type' => $guarantorType,
            ],
            'allergy_note' => $patientAllergyNote,
            'has_allergy' => $resolvedAllergy['has_allergy'],
            'allergy_info' => [
                'has_allergy' => $resolvedAllergy['has_allergy'],
                'status' => $resolvedAllergy['status'],
                'source' => $resolvedAllergy['source'],
                'drug_allergy' => $resolvedAllergy['drug_allergy'],
                'food_allergy' => $resolvedAllergy['food_allergy'],
                'other_allergy' => $resolvedAllergy['other_allergy'],
            ],
        ];

        $vitalsLoaded = $this->whenLoaded('vitalSign');
        if ($visit->relationLoaded('vitalSign')) {
            $vital = $vitalsLoaded instanceof VitalSign ? $vitalsLoaded : null;
            $data['vitals'] = $vital !== null ? [
                'systole' => $vital->sistole > 0 ? (string) (int) $vital->sistole : '',
                'diastole' => $vital->diastole > 0 ? (string) (int) $vital->diastole : '',
                'blood_pressure' => ($vital->sistole > 0 && $vital->diastole > 0)
                    ? ((int) $vital->sistole.'/'.(int) $vital->diastole)
                    : ($vital->nilai_tensi ?? ''),
                'heart_rate' => $vital->nadi > 0 ? (string) $vital->nadi : '',
                'temperature' => $vital->suhu > 0 ? (string) $vital->suhu : '',
                'respiratory_rate' => $vital->pernafasan > 0 ? (string) $vital->pernafasan : '',
                'spo2' => $vital->spo2 > 0 ? (string) $vital->spo2 : '',
                'weight' => $vital->berat_badan > 0 ? (string) $vital->berat_badan : '',
                'height' => $vital->tinggi_badan > 0 ? (string) $vital->tinggi_badan : '',
                'waist_circumference' => $vital->lingkar_pinggang !== null && $vital->lingkar_pinggang > 0 ? (string) $vital->lingkar_pinggang : '',
                'gcs' => $vital->skor_gcs !== null ? (string) $vital->skor_gcs : '',
                'imt' => $vital->imt !== '-' ? $vital->imt : '',
                'blood_type' => $vital->gol_darah !== '-' ? $vital->gol_darah : (($person !== null ? $person->gol_darah : null) ?? '-'),
            ] : null;
        }

        if ($visit->relationLoaded('clinicalExamination')) {
            $clinicalLoaded = $this->whenLoaded('clinicalExamination');
            $exam = $clinicalLoaded instanceof ClinicalExamination ? $clinicalLoaded : null;

            $data['clinical_examination'] = $exam !== null ? [
                'anamnesa' => $exam->subjek_keluhan !== '' ? $exam->subjek_keluhan : ($exam->subjektif ?? ''),
                'riwayat_alergi' => $exam->ket_riwayat_alergi_obat_makanan,
                'pemeriksaan_fisik' => $exam->pemeriksaan_fisik !== '' ? $exam->pemeriksaan_fisik : $exam->keadaan_umum,
                'assessment' => $exam->ket_diagnosis_mulut,
            ] : null;
            $data['clinical_note'] = $exam !== null ? ($exam->subjek_keluhan !== '' ? $exam->subjek_keluhan : ($exam->subjektif ?? '')) : '';

            $data['allergy_note'] = $resolvedAllergy['note'];
            $data['has_allergy'] = $resolvedAllergy['has_allergy'];

            $data['soap'] = $exam !== null ? [
                'subjective' => $exam->subjektif ?? ($exam->subjek_keluhan !== '' ? $exam->subjek_keluhan : ''),
                'objective' => $exam->objektif ?? $exam->pemeriksaan_fisik,
                'assessment' => $exam->ket_diagnosis_mulut,
                'plan' => $exam->planning ?? ($exam->instruksi_pulang ?? ''),
            ] : null;

            $data['physical'] = $exam !== null ? [
                'general' => $exam->keadaan_umum,
                'consciousness' => $exam->kesadaran,
                'smoking_status' => $exam->status_merokok,
                'head' => $exam->kepala ?? '',
                'head_neck' => $exam->kepala ?? '',
                'neck' => $exam->leher ?? '',
                'chest' => $exam->thorax ?? '',
                'thorax' => $exam->thorax ?? '',
                'abdomen' => $exam->abdomen ?? '',
                'extremities' => $exam->ekstremitas_all ?? '',
                'localis' => $exam->ket_lain,
                'other' => $exam->ket_lain,
            ] : null;

            $nursingLoaded = $visit->relationLoaded('nursingExamination') ? $this->whenLoaded('nursingExamination') : null;
            $nursingExam = $nursingLoaded instanceof NursingExamination ? $nursingLoaded : null;

            $data['dokter'] = [
                'chief_complaint' => $exam !== null ? $exam->subjek_keluhan : '',
                'ppa_instruction' => $exam !== null ? $exam->advice : '',
                'dpjp_id' => $doctor !== null ? $doctor->id : ($visit->id_dokter > 0 ? $visit->id_dokter : null),
                'dpjp' => $docName ?? '',
            ];

            $data['nursing'] = [
                'nurse_id' => $nurse !== null ? $nurse->id : ($visit->id_perawat > 0 ? $visit->id_perawat : null),
                'nurse_name' => $nurseName ?? '',
                'chief_complaint' => $nursingExam !== null ? $nursingExam->ket_diagnosis_keperawatan : '',
                'smoking' => $nursingExam !== null && $exam !== null ? $exam->status_merokok : '',
                'general_condition' => $nursingExam !== null && $exam !== null ? $exam->kesadaran : '',
                'physical_exam_note' => $nursingExam !== null ? ($nursingExam->implementasi ?? '') : '',
                'advice' => $nursingExam !== null ? $nursingExam->ket_rencana_intervensi : '',
                'implementasi' => $nursingExam !== null ? ($nursingExam->implementasi ?? '') : '',
                'completed_at' => $nursingExam?->waktu_selesai_general_asesmen?->format('Y-m-d H:i:s'),
            ];
        }

        if ($visit->relationLoaded('midwiferyAssessment')) {
            $midwifery = $visit->midwiferyAssessment instanceof MidwiferyAssessment ? $visit->midwiferyAssessment : null;
            $data['midwifery'] = $midwifery !== null ? $midwifery->toPayloadArray() : null;
        }

        if ($visit->relationLoaded('diagnoses')) {
            $data['diagnoses'] = PatientDiagnosisResource::collection($this->whenLoaded('diagnoses'))->resolve();
        }

        if ($visit->relationLoaded('icd9Procedures')) {
            $data['icd9_procedures'] = PatientIcd9Resource::collection($this->whenLoaded('icd9Procedures'))->resolve();
        }

        if ($visit->relationLoaded('odontograms')) {
            $odontograms = $this->whenLoaded('odontograms');
            $data['odontograms'] = collect(is_iterable($odontograms) ? $odontograms : [])
                ->filter(static fn ($odo): bool => $odo instanceof Odontogram && (int) $odo->status === 1)
                ->map(static fn (Odontogram $odo): array => [
                    'id' => $odo->id,
                    'no_gigi' => $odo->no_gigi,
                    'kategori_gigi' => $odo->kategori_gigi,
                    'asesmen' => $odo->asesmen,
                ])
                ->values()
                ->all();
        }

        if ($visit->relationLoaded('procedureOrders')) {
            $data['procedures'] = ProcedureOrderResource::collection($this->whenLoaded('procedureOrders'))->resolve();
        }

        if ($visit->relationLoaded('prescriptionOrders')) {
            $data['prescriptions'] = PrescriptionOrderResource::collection($this->whenLoaded('prescriptionOrders'))->resolve();
        }

        if ($visit->relationLoaded('labOrders')) {
            $data['lab_orders'] = LabOrderResource::collection($this->whenLoaded('labOrders'))->resolve();
        }

        if ($visit->relationLoaded('radiologyOrders')) {
            $data['radiology_orders'] = RadiologyOrderResource::collection($this->whenLoaded('radiologyOrders'))->resolve();
        }

        if ($visit->relationLoaded('surgerySchedules')) {
            $data['surgery_schedules'] = SurgeryScheduleResource::collection($this->whenLoaded('surgerySchedules'))->resolve();
        }

        if ($visit->relationLoaded('vkProcedureLogs')) {
            $data['vk_logs'] = VkProcedureLogResource::collection($this->whenLoaded('vkProcedureLogs'))->resolve();
        }

        if ($visit->relationLoaded('surgeryReports')) {
            $data['surgery_reports'] = SurgeryReportResource::collection($this->whenLoaded('surgeryReports'))->resolve();
        }

        $followUpLoaded = $visit->relationLoaded('followUpHandling') ? $this->whenLoaded('followUpHandling') : null;
        $followUp = $followUpLoaded instanceof FollowUpHandling ? $followUpLoaded : null;
        $clinicalForResume = $visit->relationLoaded('clinicalExamination') && $visit->clinicalExamination instanceof ClinicalExamination
            ? $visit->clinicalExamination
            : null;
        $docForResume = $visit->relationLoaded('doctor') ? $visit->doctor : null;
        $nurseForResume = $visit->relationLoaded('nurse') ? $visit->nurse : null;

        $docPerson = $docForResume?->person;
        $nursePerson = $nurseForResume?->person;

        $verifiedAt = $clinicalForResume?->verifiedDpjpAt()?->format('Y-m-d H:i:s');
        $isCompleted = strtolower((string) ($visit->status_dilayani ?? 'tidak')) === 'ya';

        $data['resume'] = [
            'follow_up_handling_id' => $visit->id_penanganan_lanjutan,
            'follow_up_handling_name' => $followUp !== null ? (string) ($followUp->nama ?? '') : '',
            'doctor_id' => $visit->id_dokter > 0 ? $visit->id_dokter : null,
            'doctor_name' => $docPerson !== null ? (string) ($docPerson->nama ?? '') : '',
            'paramedic_id' => $visit->id_perawat > 0 ? $visit->id_perawat : null,
            'paramedic_name' => $nursePerson !== null ? (string) ($nursePerson->nama ?? '') : '',
            'final_condition' => (string) ($visit->kondisi_akhir_pasien ?? ''),
            'discharge_transport' => (string) ($visit->transportasi_pasien_pulang ?? ''),
            'discharge_transport_other' => (string) ($visit->transportasi_pasien_pulang_lain ?? ''),
            'discharge_education' => (string) ($visit->edukasi_pasien_pulang ?? ''),
            'discharge_instruction' => $clinicalForResume !== null ? (string) ($clinicalForResume->instruksi_pulang ?? '') : '',
            'internal_referral_reason' => (string) ($visit->alasan_rujuk_internal ?? ''),
            'control_letter_consent' => (string) ($visit->persetujuan_surat_kontrol ?? 'tidak'),
            'verified_at' => $verifiedAt,
            'completed_at' => $visit->waktu_selesai_periksa?->format('Y-m-d H:i:s'),
            'is_finalized' => $isCompleted && $verifiedAt !== null,
        ];

        return $data;
    }
}
