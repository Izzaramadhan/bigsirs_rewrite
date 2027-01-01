<?php

namespace App\Http\Resources\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Support\Pharmacy\PharmacyStatus;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource lengkap untuk halaman Pemeriksaan Farmasi (`GET`/`PUT`/`POST` pemeriksaan).
 */
final class PharmacyExaminationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /**
         * @var array{
         *     order: PrescriptionOrder,
         *     access: array<string, mixed>,
         *     allergy: array{status: string, text: string},
         *     sep_number: string|null,
         *     address: string|null,
         *     idempotent_replay?: bool
         * } $payload
         */
        $payload = $this->resource;
        $order = $payload['order'];
        $access = $payload['access'];

        $visit = $order->visit;
        $admission = $visit?->admission;
        $patient = $admission?->patient;
        $person = $patient?->person;
        $guarantor = $admission?->guarantor;
        $polyclinic = $visit?->polyclinic;
        $senderDoctor = $order->senderDoctor;
        $pharmacist = $order->pharmacistEmployee;
        $assistant = $order->assistantPharmacistEmployee;
        $examState = $order->examinationState;

        $singleItems = [];
        $compoundsMap = [];
        $missingPrice = false;
        $singleSum = 0;

        foreach ($order->details as $detail) {
            if ((int) $detail->status !== 1) {
                continue;
            }

            $stockLog = $detail->stockLog;
            $invDetail = $stockLog?->invoiceDetail;
            $medicine = $invDetail?->medicine;
            $warehouse = $stockLog?->warehouse;
            $unit = $medicine?->unit;

            $pricing = PharmacyOrderFinder::resolveUnitPrice($stockLog);
            $unitPrice = $pricing['unit_price'];
            $hasValidPrice = $pricing['has_valid_price'];

            $doctorQty = max(0, (int) $detail->jml_item);
            $pharmacyQty = $detail->jml_item_farmasi !== null ? max(0, (int) $detail->jml_item_farmasi) : 0;
            $hasPharmacyCheck = (string) $detail->cek_farmasi === '1' || $pharmacyQty > 0;
            $effectiveQty = $hasPharmacyCheck ? $pharmacyQty : $doctorQty;

            $lineSubtotal = $hasValidPrice ? (int) $unitPrice * $effectiveQty : null;

            $compound = $detail->compound;
            if ($compound instanceof PrescriptionCompound) {
                if (! isset($compoundsMap[$compound->id])) {
                    $cmpDoctorQty = max(0, (int) $compound->jml_item);
                    $cmpPharmacyQty = $compound->jml_item_farmasi !== null ? max(0, (int) $compound->jml_item_farmasi) : 0;
                    $cmpChecked = (string) $compound->cek_farmasi === '1' || $cmpPharmacyQty > 0;

                    $compoundsMap[$compound->id] = [
                        'id' => $compound->id,
                        'name' => (string) $compound->name,
                        'doctor_qty' => $cmpDoctorQty,
                        'pharmacy_qty' => $cmpPharmacyQty,
                        'qty' => $cmpChecked ? $cmpPharmacyQty : max(1, $cmpDoctorQty),
                        'signa' => (string) ($compound->signa ?: $detail->signa ?: ''),
                        'usage_rule' => (string) ($compound->aturan_pakai ?: $detail->aturan_pakai ?: ''),
                        'notes' => (string) ($compound->catatan ?: $detail->catatan),
                        'stored_price' => $compound->harga !== null ? (int) $compound->harga : null,
                        'total_price' => 0,
                        'has_missing_price' => false,
                        'warehouse_id' => $stockLog?->id_gudang,
                        'warehouse_name' => $warehouse !== null ? (string) ($warehouse->nama ?? '') : 'Gudang Utama',
                        'can_delete' => trim((string) ($detail->ihs_id ?? '')) === ''
                            && ! PharmacyOrderFinder::hasDetailBillingReference($order->id, (int) $detail->id, (int) $compound->id),
                        'ingredients' => [],
                    ];
                }

                if (! $hasValidPrice) {
                    $compoundsMap[$compound->id]['has_missing_price'] = true;
                } else {
                    $compoundsMap[$compound->id]['total_price'] += (int) $lineSubtotal;
                }

                if (trim((string) ($detail->ihs_id ?? '')) !== ''
                    || PharmacyOrderFinder::hasDetailBillingReference($order->id, (int) $detail->id, (int) $compound->id)) {
                    $compoundsMap[$compound->id]['can_delete'] = false;
                }

                $compoundsMap[$compound->id]['ingredients'][] = [
                    'id' => $detail->id,
                    'stock_log_id' => $detail->id_lgs_log_stok,
                    'medicine_id' => $medicine?->id,
                    'code' => $medicine !== null ? (string) ($medicine->kode ?? '') : '',
                    'name' => $medicine !== null ? (string) ($medicine->nama ?? 'Obat Racikan') : 'Obat Racikan',
                    'unit_id' => $detail->id_satuan ?? $medicine?->id_satuan_obat,
                    'unit' => $unit !== null ? (string) ($unit->nama ?? 'Unit') : 'Unit',
                    'warehouse_id' => $stockLog?->id_gudang,
                    'warehouse_name' => $warehouse !== null ? (string) ($warehouse->nama ?? '') : 'Gudang Utama',
                    'available_stock' => $stockLog !== null ? (int) $stockLog->qty : 0,
                    'doctor_qty' => $doctorQty,
                    'pharmacy_qty' => $pharmacyQty,
                    'qty' => $effectiveQty,
                    'price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'notes' => (string) $detail->catatan,
                ];

                continue;
            }

            if (! $hasValidPrice) {
                $missingPrice = true;
            } else {
                $singleSum += (int) $lineSubtotal;
            }

            $detailBlocked = trim((string) ($detail->ihs_id ?? '')) !== ''
                || PharmacyOrderFinder::hasDetailBillingReference($order->id, (int) $detail->id, null);

            $singleItems[] = [
                'id' => $detail->id,
                'stock_log_id' => $detail->id_lgs_log_stok,
                'medicine_id' => $medicine?->id,
                'code' => $medicine !== null ? (string) ($medicine->kode ?? '') : '',
                'medicine_name' => $medicine !== null ? (string) ($medicine->nama ?? 'Obat Resep') : 'Obat Resep',
                'strength' => '',
                'unit_id' => $detail->id_satuan ?? $medicine?->id_satuan_obat,
                'unit' => $unit !== null ? (string) ($unit->nama ?? 'Tablet') : 'Tablet',
                'warehouse_id' => $stockLog?->id_gudang,
                'warehouse_name' => $warehouse !== null ? (string) ($warehouse->nama ?? '') : 'Gudang Utama',
                'available_stock' => $stockLog !== null ? (int) $stockLog->qty : 0,
                'doctor_qty' => $doctorQty,
                'pharmacy_qty' => $pharmacyQty,
                'qty' => $effectiveQty,
                'price' => $unitPrice,
                'subtotal' => $lineSubtotal,
                'signa' => (string) ($detail->signa ?? ''),
                'usage_rule' => (string) ($detail->aturan_pakai ?? ''),
                'notes' => (string) $detail->catatan,
                'order_date' => ($detail->created_at ?? $order->created_at)->format('Y-m-d'),
                'type' => (string) ($detail->jenis ?? 'satuan'),
                'is_bpjs' => $guarantor !== null && stripos((string) $guarantor->jenis_asuransi, 'bpjs') !== false,
                'is_chronic' => (string) $detail->obat_kronis === '1',
                'is_cancelled' => (int) $detail->approve === 0,
                'has_integration' => trim((string) ($detail->ihs_id ?? '')) !== '',
                'can_delete' => ! $detailBlocked && $access['can_edit'],
            ];
        }

        $compounds = [];
        $compoundSum = 0;
        foreach ($compoundsMap as $cmp) {
            if ($cmp['has_missing_price'] && ! isset($cmp['stored_price'])) {
                $missingPrice = true;
                $resolvedPrice = null;
            } elseif ($cmp['has_missing_price'] && isset($cmp['stored_price'])) {
                $resolvedPrice = (int) $cmp['stored_price'];
                $compoundSum += $resolvedPrice;
            } else {
                $resolvedPrice = (int) $cmp['total_price'];
                $compoundSum += $resolvedPrice;
            }

            unset($cmp['has_missing_price'], $cmp['stored_price']);
            $cmp['total_price'] = $resolvedPrice;
            $cmp['can_delete'] = $cmp['can_delete'] && $access['can_edit'];
            $compounds[] = $cmp;
        }

        $orderTime = $order->created_at;
        $admissionTime = $admission !== null ? ($admission->waktu_admisi ?? $admission->created_at) : null;
        $birthDate = $person?->tgl_lahir instanceof CarbonInterface ? $person->tgl_lahir->format('Y-m-d') : null;
        $admissionBpjs = $admission !== null ? (string) ($admission->no_bpjs ?? '') : '';
        $patientBpjs = $patient !== null ? (string) ($patient->no_bpjs ?? '') : '';
        $memberNumber = trim($admissionBpjs !== '' ? $admissionBpjs : $patientBpjs);

        $rawStatus = (string) ($order->status_resep ?? '');
        $rawDispensing = (string) $order->penyerahan_obat;
        $hasSenderDoctor = $order->dokter_pengirim !== null && (int) $order->dokter_pengirim > 0;

        return [
            'id' => (string) $order->id,
            'order_id' => (int) $order->id,
            'visit_id' => (int) $order->id_visit,
            'admission_id' => $visit !== null ? (int) $visit->id_admisi : 0,
            'version' => $examState !== null ? (int) $examState->version : 1,
            'idempotent_replay' => ! empty($payload['idempotent_replay']),
            'status_code' => $rawStatus !== '' ? $rawStatus : null,
            'status' => PharmacyStatus::prescriptionLabel($rawStatus),
            'dispensing_status_code' => $rawDispensing !== '' ? $rawDispensing : null,
            'dispensing_status' => PharmacyStatus::dispensingLabel($rawDispensing),
            'can_edit' => $access['can_edit'],
            'can_write' => $access['can_write'],
            'can_complete' => $access['can_complete'],
            'can_edit_doctor' => $access['can_edit_doctor'],
            'is_read_only' => $access['is_read_only'],
            'edit_block_reason' => $access['edit_block_reason'],
            'billing_locked' => $access['billing_locked'],
            'has_integration' => $access['has_integration'],
            'patient' => [
                'id' => $patient?->id,
                'medical_record_number' => $patient?->no_rm !== null ? (string) $patient->no_rm : null,
                'name' => $person?->nama !== null ? (string) $person->nama : null,
                'gender' => $person?->gender !== null ? (string) $person->gender : null,
                'birth_place' => $person?->tempat_lahir !== null && trim((string) $person->tempat_lahir) !== ''
                    ? (string) $person->tempat_lahir
                    : null,
                'birth_date' => $birthDate,
                'address' => $payload['address'],
                'guarantor' => $guarantor?->jenis_asuransi !== null ? (string) $guarantor->jenis_asuransi : null,
                'member_number' => $memberNumber !== '' ? $memberNumber : null,
                'sep_number' => $payload['sep_number'],
            ],
            'allergy' => [
                'status' => $payload['allergy']['status'],
                'text' => $payload['allergy']['text'],
            ],
            'header' => [
                'clinic_id' => $polyclinic !== null ? $polyclinic->id : $visit?->id_poliklinik,
                'clinic' => $polyclinic?->nama !== null ? (string) $polyclinic->nama : null,
                'admission_at' => $admissionTime?->format('Y-m-d H:i:s'),
                'order_at' => $orderTime->format('Y-m-d H:i:s'),
                'order_date' => $orderTime->format('Y-m-d'),
                'order_time' => $orderTime->format('H:i:s'),
                'doctor_id' => $hasSenderDoctor ? (int) $order->dokter_pengirim : null,
                'doctor' => $hasSenderDoctor ? ($senderDoctor?->person?->nama !== null ? (string) $senderDoctor->person->nama : null) : null,
                'pharmacist_id' => $order->apoteker !== null && (int) $order->apoteker > 0 ? (int) $order->apoteker : null,
                'pharmacist_name' => $pharmacist?->person?->nama !== null ? (string) $pharmacist->person->nama : null,
                'assistant_pharmacist_id' => $order->asisten_apoteker !== null && (int) $order->asisten_apoteker > 0
                    ? (int) $order->asisten_apoteker
                    : null,
                'assistant_pharmacist_name' => $assistant?->person?->nama !== null ? (string) $assistant->person->nama : null,
            ],
            'items' => $singleItems,
            'compounds' => $compounds,
            'total_calculable' => ! $missingPrice,
            'grand_total' => $singleSum + $compoundSum,
            'usage_rule_options' => PharmacyOrderFinder::USAGE_RULE_OPTIONS,
        ];
    }
}
