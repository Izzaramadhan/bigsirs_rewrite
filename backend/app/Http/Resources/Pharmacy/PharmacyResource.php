<?php

namespace App\Http\Resources\Pharmacy;

use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Examination\PrescriptionOrder;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\Registration\Patient;
use App\Support\Pharmacy\PharmacyStatus;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PharmacyResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PrescriptionOrder $order */
        $order = $this->resource;

        $visit = $order->relationLoaded('visit') && $order->visit instanceof Visit
            ? $order->visit
            : null;
        $admission = $visit !== null && $visit->relationLoaded('admission') && $visit->admission instanceof Admission
            ? $visit->admission
            : null;
        $patient = $admission !== null && $admission->relationLoaded('patient') && $admission->patient instanceof Patient
            ? $admission->patient
            : null;
        $person = $patient !== null && $patient->relationLoaded('person') && $patient->person instanceof MasterPersonIndex
            ? $patient->person
            : null;
        $guarantor = $admission !== null && $admission->relationLoaded('guarantor') && $admission->guarantor instanceof Guarantor
            ? $admission->guarantor
            : null;
        $polyclinic = $visit !== null && $visit->relationLoaded('polyclinic') && $visit->polyclinic instanceof Polyclinic
            ? $visit->polyclinic
            : null;

        $senderDoctor = $order->relationLoaded('senderDoctor') && $order->senderDoctor instanceof Doctor
            ? $order->senderDoctor
            : null;
        $senderDoctorPerson = $senderDoctor !== null && $senderDoctor->relationLoaded('person') && $senderDoctor->person instanceof MasterPersonIndex
            ? $senderDoctor->person
            : null;

        $rawQueueNumber = $order->getAttribute('active_queue_number');
        if ($rawQueueNumber === null && $visit !== null && $visit->relationLoaded('queue') && $visit->queue instanceof Queue) {
            $rawQueueNumber = $visit->queue->no_antrian;
        }
        $queueNumber = $rawQueueNumber !== null && trim((string) $rawQueueNumber) !== ''
            ? trim((string) $rawQueueNumber)
            : null;

        $admissionTime = $admission !== null ? ($admission->waktu_admisi ?? $admission->created_at) : null;
        $orderTime = $order->created_at;
        $birthDate = $person?->tgl_lahir instanceof CarbonInterface ? $person->tgl_lahir->format('Y-m-d') : null;

        $rawStatus = (string) ($order->status_resep ?? '');
        $rawDispensing = (string) $order->penyerahan_obat;

        $hasSenderDoctor = $order->dokter_pengirim !== null && (int) $order->dokter_pengirim > 0;

        return [
            'id' => (string) $order->id,
            'order_id' => (int) $order->id,
            'visit_id' => (int) $order->id_visit,
            'admission_id' => $visit !== null ? (int) $visit->id_admisi : 0,
            'queue_number' => $queueNumber,
            'admission_at' => $admissionTime?->format('Y-m-d H:i:s'),
            'admission_date' => $admissionTime?->format('Y-m-d'),
            'admission_time' => $admissionTime?->format('H:i:s'),
            'order_at' => $orderTime->format('Y-m-d H:i:s'),
            'order_date' => $orderTime->format('Y-m-d'),
            'order_time' => $orderTime->format('H:i:s'),
            'patient_id' => $patient?->id,
            'medical_record_number' => $patient?->no_rm !== null ? (string) $patient->no_rm : null,
            'patient_name' => $person?->nama !== null ? (string) $person->nama : null,
            'gender' => $person?->gender !== null ? (string) $person->gender : null,
            'birth_date' => $birthDate,
            'guarantor_id' => $guarantor?->id,
            'guarantor' => $guarantor?->jenis_asuransi !== null ? (string) $guarantor->jenis_asuransi : null,
            'polyclinic_id' => $polyclinic !== null ? $polyclinic->id : $visit?->id_poliklinik,
            'polyclinic' => $polyclinic?->nama !== null ? (string) $polyclinic->nama : null,
            'doctor_id' => $hasSenderDoctor ? (int) $order->dokter_pengirim : null,
            'doctor' => $hasSenderDoctor ? ($senderDoctorPerson?->nama !== null ? (string) $senderDoctorPerson->nama : null) : null,
            'dispensing_status_code' => $rawDispensing !== '' ? $rawDispensing : null,
            'dispensing_status' => PharmacyStatus::dispensingLabel($rawDispensing),
            'status_code' => $rawStatus !== '' ? $rawStatus : null,
            'status' => PharmacyStatus::prescriptionLabel($rawStatus),
        ];
    }
}
