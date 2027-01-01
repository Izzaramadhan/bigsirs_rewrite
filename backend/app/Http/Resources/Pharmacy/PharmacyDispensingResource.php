<?php

namespace App\Http\Resources\Pharmacy;

use App\Models\Examination\PrescriptionOrder;
use App\Models\MasterData\Employee;
use App\Models\Pharmacy\PharmacyExaminationState;
use App\Support\Pharmacy\PharmacyStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource status dan hasil pencatatan Penyerahan Obat per order resep (`trx_resep`).
 */
final class PharmacyDispensingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /**
         * @var array{
         *     order: PrescriptionOrder,
         *     access: array<string, mixed>,
         *     idempotent_replay?: bool
         * } $payload
         */
        $payload = $this->resource;
        $order = $payload['order'];
        $access = $payload['access'];

        $examState = $order->examinationState instanceof PharmacyExaminationState
            ? $order->examinationState
            : null;
        $staff = $order->dispensingStaffEmployee instanceof Employee
            ? $order->dispensingStaffEmployee
            : null;

        $patient = $order->visit?->admission?->patient;
        $person = $patient?->person;

        $rawStatus = (string) ($order->status_resep ?? '');
        $rawDispensing = (string) ($order->penyerahan_obat ?? '');
        $staffId = $order->petugas_penyerahan_obat !== null && (int) $order->petugas_penyerahan_obat > 0
            ? (int) $order->petugas_penyerahan_obat
            : null;
        $staffName = $staffId !== null && $staff?->person?->nama !== null
            ? (string) $staff->person->nama
            : null;

        $dispensedAt = $examState?->dispensed_at?->format('Y-m-d H:i:s');

        return [
            'id' => (string) $order->id,
            'order_id' => (int) $order->id,
            'visit_id' => (int) $order->id_visit,
            'version' => $examState !== null ? (int) $examState->version : 1,
            'idempotent_replay' => ! empty($payload['idempotent_replay']),
            'status_code' => $rawStatus !== '' ? $rawStatus : null,
            'status' => PharmacyStatus::prescriptionLabel($rawStatus),
            'dispensing_status_code' => $rawDispensing !== '' ? $rawDispensing : null,
            'dispensing_status' => PharmacyStatus::dispensingLabel($rawDispensing),
            'dispensing_staff_id' => $staffId,
            'dispensing_staff_name' => $staffName,
            'dispensed_at' => $dispensedAt,
            'can_dispense' => (bool) ($access['can_dispense'] ?? false),
            'can_write' => (bool) ($access['can_write'] ?? false),
            'blocked_reason' => $access['blocked_reason'] ?? null,
            'medical_record_number' => $patient?->no_rm !== null ? (string) $patient->no_rm : null,
            'patient_name' => $person?->nama !== null ? (string) $person->nama : null,
        ];
    }
}
