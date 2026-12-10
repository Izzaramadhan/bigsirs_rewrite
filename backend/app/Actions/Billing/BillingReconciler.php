<?php

namespace App\Actions\Billing;

use App\Enums\GuarantorType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Examination\LabOrder;
use App\Models\Examination\LabOrderItem;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\RadiologyOrder;
use Illuminate\Support\Collection;

/**
 * Merekonsiliasi tagihan kunjungan (`trx_visit`) dari `trx_billing`,
 * `trx_billing_detail`, `trx_billing_detail_diskon`, dan order klinis
 * (`trx_tindakan`, `trx_resep`, `trx_lab`, `trx_rad`) tanpa menghitung ganda.
 */
final class BillingReconciler
{
    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'polyclinic:id,kode,nama,status',
            'doctor:id,id_mpi,id_spesialisasi,status',
            'doctor.person:id,nama',
            'admission:id,id_pasien,id_jenis_asuransi,waktu_admisi,keterangan,status,deleted_at',
            'admission.patient:id,id_mpi,id_jenis_asuransi,no_rm,status,deleted_at',
            'admission.patient.person:id,nama,no_ktp,gender,tempat_lahir,tgl_lahir,alamat,no_hp',
            'admission.guarantor:id,jenis_asuransi,type',
            'queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
            'admission.queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
            'billings.discountRecords',
            'billings.details.billing:id,id_admisi,id_visit,status,deleted_at',
            'admission.billings.discountRecords',
            'admission.billings.details.billing:id,id_admisi,id_visit,status,deleted_at',
            'billingDetails.billing:id,id_admisi,id_visit,status,deleted_at',
            'procedureOrders.procedure:id,kode,nama,harga',
            'prescriptionOrders.details.compound:id,name,jml_item,jml_item_farmasi,harga',
            'prescriptionOrders.details.stockLog:id,id_lgs_faktur_detail,harga_jual',
            'prescriptionOrders.details.stockLog.invoiceDetail:id,id_obat',
            'prescriptionOrders.details.stockLog.invoiceDetail.medicine:id,kode,nama,harga_jual',
            'labOrders.details.group:id,nama,harga,diskon,harga_jaspel',
            'labOrders.details.item:id,nama',
            'radiologyOrders.details.group:id,nama,harga,harga_interpretasi',
        ];
    }

    /** @return array<string, mixed> */
    public function reconcile(Visit $visit, bool $includeItems = false): array
    {
        $admission = $visit->admission instanceof Admission ? $visit->admission : null;
        $patient = $admission?->patient;
        $person = $patient?->person;
        $guarantor = $admission?->guarantor;
        $polyclinic = $visit->polyclinic;
        $doctorPerson = $visit->doctor?->person;

        $billings = $this->resolveActiveBillings($visit);
        /** @var Billing|null $primaryBilling */
        $primaryBilling = $billings->first();

        $visitDetails = $visit->relationLoaded('billingDetails')
            ? $visit->billingDetails
            : collect();
        $headerDetails = $billings->flatMap(
            static fn (Billing $b): Collection => $b->relationLoaded('details') ? $b->details : collect(),
        );
        $rawDetails = $visitDetails->concat($headerDetails);
        $activeBillingIds = $billings->pluck('id')->all();

        $billingDetails = $rawDetails
            ->filter(static function (BillingDetail $detail) use ($activeBillingIds, $visit): bool {
                if ((int) $detail->status !== 1) {
                    return false;
                }
                if ($detail->id_visit !== null && (int) $detail->id_visit !== (int) $visit->id) {
                    return false;
                }
                if ($detail->id_billing === null) {
                    return true;
                }
                if (in_array((int) $detail->id_billing, $activeBillingIds, true)) {
                    return true;
                }

                return $detail->billing instanceof Billing && $detail->billing->isActive();
            })
            ->unique('id')
            ->values();

        $displayTime = ($primaryBilling !== null ? $primaryBilling->tgl_transaksi : null)
            ?? ($admission !== null ? $admission->waktu_admisi : null)
            ?? $visit->waktu_mulai_periksa
            ?? $visit->created_at;
        $serviceDate = $displayTime->format('Y-m-d');
        $serviceTime = $admission !== null && $admission->waktu_admisi !== null
            ? $admission->waktu_admisi->format('H:i').' WIB'
            : $displayTime->format('H:i').' WIB';

        $birthDate = $person?->tgl_lahir?->format('Y-m-d');
        $age = $person?->tgl_lahir?->age;

        $queue = $visit->queue instanceof Queue
            ? $visit->queue
            : ($admission?->queue instanceof Queue ? $admission->queue : null);
        $queueNumber = $queue?->no_antrian ?: '—';

        [$items, $reconciledStats] = $this->reconcileLineItems($visit, $billingDetails, $serviceDate);

        $discountRecords = $billings
            ->flatMap(static fn (Billing $billing): Collection => $billing->relationLoaded('discountRecords')
                ? $billing->discountRecords->where('status', '1')
                : collect())
            ->unique('id')
            ->values();

        $headerDiscount = (int) $billings->sum(static fn (Billing $b): int => max(0, (int) ($b->diskon ?? 0)));
        $discountRecordsDiscount = (int) $discountRecords->sum(
            static fn (BillingDetailDiscount $d): int => max(0, (int) ($d->diskon_total ?? 0)),
        );
        $recordedDiscount = $headerDiscount > 0 ? $headerDiscount : $discountRecordsDiscount;

        $recordedPaidAmount = (int) $billings->sum(
            static fn (Billing $b): int => max(0, (int) ($b->bayar ?? $b->total_bayar ?? 0)),
        );
        $recordedChange = (int) $billings->sum(static fn (Billing $b): int => max(0, (int) ($b->kembali ?? 0)));

        $verifiedSubtotal = $reconciledStats['verified_subtotal'];
        $remainingBalance = max(0, $verifiedSubtotal - $recordedDiscount - $recordedPaidAmount);

        $examStatusLabel = match (strtolower((string) ($visit->status_dilayani ?? 'tidak'))) {
            'ya' => 'Sudah Dilayani',
            'proses' => 'Sedang Diperiksa',
            default => 'Belum Dilayani',
        };

        $prescriptions = $visit->relationLoaded('prescriptionOrders')
            ? $visit->prescriptionOrders
            : collect();
        $pharmacyStatusLabel = 'Tidak Ada Resep';
        if ($prescriptions->isNotEmpty()) {
            $allDelivered = $prescriptions->every(
                static fn (PrescriptionOrder $rx): bool => strtolower((string) $rx->penyerahan_obat) === 'sudah',
            );
            $pharmacyStatusLabel = $allDelivered ? 'Sudah Diterima' : 'Menunggu Obat';
        } elseif (strtolower((string) ($visit->cek_farmasi ?? '')) === 'ya') {
            $pharmacyStatusLabel = 'Sudah Diterima';
        }

        $guarantorName = $guarantor->jenis_asuransi ?? 'UMUM';
        $guarantorType = $guarantor?->type instanceof GuarantorType
            ? $guarantor->type->value
            : $guarantorName;

        $payload = [
            'id' => (int) $visit->id,
            'visit_id' => (int) $visit->id,
            'detail_key' => 'visit_id',
            'admission_id' => $admission?->id,
            'patient_id' => $patient?->id,
            'billing_id' => $primaryBilling?->id,
            'invoice_number' => $primaryBilling?->no_invoice ?: null,
            'visit_number' => 'VIS-'.(int) $visit->id,
            'queue_number' => $queueNumber,
            'service_date' => $serviceDate,
            'service_time' => $serviceTime,
            'medical_record_number' => $patient?->no_rm,
            'patient_name' => $person?->nama,
            'nik' => $person?->no_ktp,
            'gender' => $person?->gender,
            'birth_place' => $person?->tempat_lahir,
            'birth_date' => $birthDate,
            'age' => $age,
            'address' => $person?->alamat,
            'polyclinic_id' => $polyclinic?->id,
            'polyclinic' => $polyclinic->nama ?? '—',
            'doctor_id' => $visit->doctor?->id,
            'doctor' => $doctorPerson->nama ?? '—',
            'guarantor_id' => $guarantor?->id,
            'guarantor' => $guarantorName,
            'guarantor_type' => $guarantorType,
            'guarantor_detail' => $guarantorName,
            'exam_status' => $examStatusLabel,
            'pharmacy_status' => $pharmacyStatusLabel,
            'status' => $this->resolveOverallStatus($primaryBilling, $visit),
            'raw_visit_cek_billing' => $visit->cek_billing ?? 'Tidak',
            'raw_visit_cek_lunas_visit' => $visit->cek_lunas_visit ?? 'belum bayar',
            'raw_billing_status_lunas' => $primaryBilling?->status_lunas,
            'verified_subtotal' => $verifiedSubtotal,
            'total_amount' => $verifiedSubtotal,
            'recorded_discount' => $recordedDiscount,
            'paid_amount' => $recordedPaidAmount,
            'change_amount' => $recordedChange,
            'remaining_balance' => $remainingBalance,
            'unpriced_item_count' => $reconciledStats['unpriced_count'],
            'item_count' => count($items),
            'read_only_mode' => true,
            'payment_enabled' => false,
            'reconciliation' => [
                'billed_detail_count' => $reconciledStats['billed_count'],
                'unbilled_source_count' => $reconciledStats['unbilled_count'],
                'deduplicated_source_count' => $reconciledStats['deduplicated_count'],
                'detail_discount_total' => $reconciledStats['detail_discount_total'],
                'header_discount' => $headerDiscount,
                'discount_record_count' => $discountRecords->count(),
                'discount_records_total' => $discountRecordsDiscount,
                'total_matches_details' => true,
            ],
        ];

        if ($includeItems) {
            $payload['items'] = $items;
            $payload['discount_records'] = $discountRecords->map(static fn (BillingDetailDiscount $record): array => [
                'id' => (int) $record->id,
                'billing_id' => $record->id_billing,
                'checklist_ke' => $record->checklist_ke,
                'no_invoice' => $record->no_invoice,
                'cara_bayar' => $record->cara_bayar,
                'harga_total' => $record->harga_total,
                'diskon_total' => $record->diskon_total,
                'total_bayar' => $record->total_bayar,
                'sisa_bayar' => $record->sisa_bayar,
                'catatan' => $record->catatan !== null ? trim($record->catatan) : null,
                'tgl_transaksi' => $record->tgl_transaksi?->format('Y-m-d H:i:s'),
            ])->values()->all();
        }

        return $payload;
    }

    /** @return Collection<int, Billing> */
    private function resolveActiveBillings(Visit $visit): Collection
    {
        $visitBillings = $visit->relationLoaded('billings') ? $visit->billings : collect();
        if ($visitBillings->isNotEmpty()) {
            return $visitBillings->filter(static fn (Billing $b): bool => $b->isActive())->values();
        }

        $admission = $visit->admission instanceof Admission ? $visit->admission : null;
        if ($admission === null || ! $admission->relationLoaded('billings')) {
            return collect();
        }

        return $admission->billings
            ->filter(static fn (Billing $b): bool => $b->isActive() && ($b->id_visit === null || $b->id_visit === $visit->id))
            ->values();
    }

    /**
     * @param  Collection<int, BillingDetail>  $billingDetails
     * @return array{
     *     0: list<array<string, mixed>>,
     *     1: array{verified_subtotal: int, unpriced_count: int, billed_count: int, unbilled_count: int, deduplicated_count: int, detail_discount_total: int}
     * }
     */
    private function reconcileLineItems(Visit $visit, Collection $billingDetails, string $serviceDate): array
    {
        $items = [];
        $coveredProcedureIds = [];
        $legacyProcedureSlots = [];
        $coveredLabIds = [];
        $legacyLabGroupSlots = [];
        $coveredRadDetailIds = [];
        $legacyRadGroupSlots = [];
        $coveredRxIds = [];
        $legacyRxItemSlots = [];
        $legacyCompoundSlots = [];

        $billedCount = 0;
        $unbilledCount = 0;
        $deduplicatedCount = 0;

        foreach ($billingDetails as $detail) {
            $billedCount++;
            $jenis = strtoupper((string) ($detail->jenis ?? 'TDK'));

            if ($jenis === 'TDK') {
                if ($detail->ref_id_trx_tindakan !== null && $detail->ref_id_trx_tindakan > 0) {
                    $coveredProcedureIds[] = (int) $detail->ref_id_trx_tindakan;
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyProcedureSlots[$refId] = ($legacyProcedureSlots[$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'LAB') {
                if ($detail->ref_id_trx_lab !== null && $detail->ref_id_trx_lab > 0) {
                    $coveredLabIds[] = (int) $detail->ref_id_trx_lab;
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyLabGroupSlots[$refId] = ($legacyLabGroupSlots[$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'RAD' && $detail->ref_id !== null && $detail->ref_id > 0) {
                $refId = (int) $detail->ref_id;
                $coveredRadDetailIds[] = $refId;
                $legacyRadGroupSlots[$refId] = ($legacyRadGroupSlots[$refId] ?? 0) + 1;
            } elseif ($jenis === 'OBT') {
                if ($detail->id_trx_resep !== null && $detail->id_trx_resep > 0) {
                    $coveredRxIds[] = (int) $detail->id_trx_resep;
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyRxItemSlots[$refId] = ($legacyRxItemSlots[$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'RCK') {
                if ($detail->id_trx_resep !== null && $detail->id_trx_resep > 0) {
                    $coveredRxIds[] = (int) $detail->id_trx_resep;
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyCompoundSlots[$refId] = ($legacyCompoundSlots[$refId] ?? 0) + 1;
                }
            }

            $qty = max(1, (int) ($detail->jumlah_item ?? 1));
            $unitPrice = null;
            if ($detail->harga !== null && (float) $detail->harga > 0) {
                $unitPrice = (int) round((float) $detail->harga);
            } elseif ($detail->total !== null && (float) $detail->total > 0 && ((int) ($detail->jumlah_item ?? 0)) === 0) {
                $unitPrice = (int) round((float) $detail->total);
                $qty = 1;
            } elseif ($detail->harga !== null && (float) $detail->harga === 0.0) {
                $unitPrice = 0;
            }

            $hasValidPrice = $unitPrice !== null;
            $discount = max(0, (int) ($detail->diskon ?? 0));
            $subtotal = $hasValidPrice ? max(0, ($unitPrice * $qty) - $discount) : null;

            $items[] = [
                'id' => 'BD-'.$detail->id,
                'source' => 'trx_billing_detail',
                'billing_detail_id' => (int) $detail->id,
                'billing_id' => $detail->id_billing,
                'order_date' => $detail->created_at->format('Y-m-d'),
                'jenis' => $jenis,
                'code' => (string) ($detail->kode ?? ''),
                'name' => (string) ($detail->nama ?? '-'),
                'qty' => $qty,
                'price' => $unitPrice,
                'discount' => $discount,
                'discount_percent' => 0,
                'subtotal' => $subtotal,
                'harga_jaspel' => $detail->harga_jaspel,
                'is_verified_price' => $hasValidPrice,
                'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                'status' => $this->mapDetailPaymentLabel($detail->status_lunas),
                'raw_status_lunas' => $detail->status_lunas ?? 'belum bayar',
            ];
        }

        // Tindakan klinis (`trx_tindakan`) yang belum masuk `trx_billing_detail`
        $procedures = $visit->relationLoaded('procedureOrders') ? $visit->procedureOrders : collect();
        foreach ($procedures as $proc) {
            if (! $proc instanceof ProcedureOrder || $proc->status !== 1) {
                continue;
            }
            if (in_array((int) $proc->id, $coveredProcedureIds, true)) {
                $deduplicatedCount++;

                continue;
            }
            if (($legacyProcedureSlots[$proc->id_tindakan] ?? 0) > 0) {
                $legacyProcedureSlots[$proc->id_tindakan]--;
                $deduplicatedCount++;

                continue;
            }

            $tariff = $proc->procedure;
            $hasValidPrice = $tariff !== null && $tariff->harga !== null && $tariff->harga >= 0;
            $unitPrice = $hasValidPrice ? (int) $tariff->harga : null;
            $qty = max(1, (int) ($proc->qty ?? 1));
            $discount = max(0, $proc->diskon);
            $subtotal = $hasValidPrice ? max(0, ($unitPrice * $qty) - $discount) : null;

            $unbilledCount++;
            $items[] = [
                'id' => 'TDK-'.$proc->id,
                'source' => 'trx_tindakan',
                'procedure_id' => $tariff->id ?? $proc->id_tindakan,
                'order_date' => $proc->created_at->format('Y-m-d'),
                'jenis' => 'TDK',
                'code' => (string) ($tariff->kode ?? ''),
                'name' => (string) ($tariff->nama ?? 'Tindakan Medis'),
                'qty' => $qty,
                'price' => $unitPrice,
                'discount' => $discount,
                'discount_percent' => 0,
                'subtotal' => $subtotal,
                'is_verified_price' => $hasValidPrice,
                'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                'status' => 'Belum Bayar',
                'raw_status_lunas' => 'belum bayar',
            ];
        }

        // Resep (`trx_resep` + `trx_resep_detail`) yang belum masuk `trx_billing_detail`
        $prescriptions = $visit->relationLoaded('prescriptionOrders') ? $visit->prescriptionOrders : collect();
        foreach ($prescriptions as $rx) {
            if (! $rx instanceof PrescriptionOrder || $rx->status !== 1) {
                continue;
            }
            if (in_array((int) $rx->id, $coveredRxIds, true)) {
                $deduplicatedCount += $rx->details->where('status', 1)->count();

                continue;
            }

            $seenCompounds = [];
            foreach ($rx->details as $detail) {
                if ($detail->status !== 1) {
                    continue;
                }

                if ($detail->id_racikan !== null && $detail->id_racikan > 0) {
                    $compoundId = $detail->id_racikan;
                    if (isset($seenCompounds[$compoundId])) {
                        continue;
                    }
                    $seenCompounds[$compoundId] = true;

                    if (($legacyCompoundSlots[$compoundId] ?? 0) > 0) {
                        $legacyCompoundSlots[$compoundId]--;
                        $deduplicatedCount++;

                        continue;
                    }

                    $compound = $detail->compound;
                    $qty = max(1, (int) ($compound->jml_item ?? $detail->jml_item));
                    $unitPrice = null;
                    if ($compound?->harga !== null && $compound->harga >= 0 && $qty === 1) {
                        $unitPrice = (int) $compound->harga;
                    }
                    $hasValidPrice = $unitPrice !== null;

                    $unbilledCount++;
                    $items[] = [
                        'id' => 'RCK-'.$rx->id.'-'.$compoundId,
                        'source' => 'trx_resep',
                        'prescription_id' => (int) $rx->id,
                        'order_date' => $rx->created_at->format('Y-m-d'),
                        'jenis' => 'RCK',
                        'code' => '',
                        'name' => (string) ($compound->name ?? 'Racikan Obat'),
                        'qty' => $qty,
                        'price' => $unitPrice,
                        'discount' => 0,
                        'discount_percent' => 0,
                        'subtotal' => $hasValidPrice ? $unitPrice * $qty : null,
                        'is_verified_price' => $hasValidPrice,
                        'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                        'status' => 'Belum Bayar',
                        'raw_status_lunas' => 'belum bayar',
                    ];

                    continue;
                }

                $medicine = $detail->stockLog?->invoiceDetail?->medicine;
                $medId = $medicine->id ?? 0;

                if (($legacyRxItemSlots[$detail->id] ?? 0) > 0) {
                    $legacyRxItemSlots[$detail->id]--;
                    $deduplicatedCount++;

                    continue;
                }
                if ($medId > 0 && ($legacyRxItemSlots[$medId] ?? 0) > 0) {
                    $legacyRxItemSlots[$medId]--;
                    $deduplicatedCount++;

                    continue;
                }

                $qty = max(1, (int) ($detail->jml_item > 0 ? $detail->jml_item : ($detail->jml_item_farmasi ?? 1)));
                $rawPrice = $detail->stockLog?->harga_jual;
                if (($rawPrice === null || $rawPrice <= 0) && $medicine?->harga_jual !== null && $medicine->harga_jual >= 0) {
                    $rawPrice = (float) $medicine->harga_jual;
                }
                $hasValidPrice = $rawPrice !== null && $rawPrice >= 0;
                $unitPrice = $hasValidPrice ? (int) round((float) $rawPrice) : null;

                $unbilledCount++;
                $items[] = [
                    'id' => 'OBT-'.$detail->id,
                    'source' => 'trx_resep',
                    'prescription_id' => (int) $rx->id,
                    'order_date' => $rx->created_at->format('Y-m-d'),
                    'jenis' => 'OBT',
                    'code' => (string) ($medicine->kode ?? ''),
                    'name' => (string) ($medicine->nama ?? 'Resep Obat'),
                    'qty' => $qty,
                    'price' => $unitPrice,
                    'discount' => 0,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? $unitPrice * $qty : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        // Order Laboratorium (`trx_lab` + `trx_lab_detail_pemeriksaan` dikelompokkan per `id_grup_lab` sesuai tarif `ref_grup_lab`)
        $labOrders = $visit->relationLoaded('labOrders') ? $visit->labOrders : collect();
        foreach ($labOrders as $lab) {
            if (! $lab instanceof LabOrder || (int) $lab->status !== 1) {
                continue;
            }
            if (in_array((int) $lab->id, $coveredLabIds, true)) {
                $deduplicatedCount += $lab->details->where('status', 1)->count();

                continue;
            }

            $activeDetails = $lab->details->filter(static fn (LabOrderItem $d): bool => (int) $d->status === 1);
            $grouped = $activeDetails->groupBy(
                static fn (LabOrderItem $d): string => $d->id_grup_lab !== null && $d->id_grup_lab > 0
                    ? 'group:'.$d->id_grup_lab
                    : 'item:'.$d->id,
            );

            foreach ($grouped as $groupKey => $groupItems) {
                /** @var LabOrderItem $first */
                $first = $groupItems->first();
                $groupId = $first->id_grup_lab;

                if ($groupId !== null && $groupId > 0 && ($legacyLabGroupSlots[$groupId] ?? 0) > 0) {
                    $legacyLabGroupSlots[$groupId]--;
                    $deduplicatedCount++;

                    continue;
                }

                $group = $first->group;
                $hasValidPrice = $group !== null && $group->harga !== null && $group->harga >= 0;
                $unitPrice = $hasValidPrice ? (int) round($group->harga) : null;
                $discount = $hasValidPrice && $group->diskon !== null && $group->diskon > 0
                    ? (int) round($group->diskon)
                    : 0;

                $unbilledCount++;
                $items[] = [
                    'id' => 'LAB-'.$lab->id.'-'.str_replace(':', '-', $groupKey),
                    'source' => 'trx_lab',
                    'lab_order_id' => (int) $lab->id,
                    'order_date' => $lab->created_at->format('Y-m-d'),
                    'jenis' => 'LAB',
                    'code' => '',
                    'name' => (string) ($group->nama ?? $first->nama_grup_lab ?? $first->item->nama ?? 'Pemeriksaan Lab'),
                    'qty' => 1,
                    'price' => $unitPrice,
                    'discount' => $discount,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? max(0, $unitPrice - $discount) : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        // Order Radiologi (`trx_rad` + `trx_rad_detail`)
        $radOrders = $visit->relationLoaded('radiologyOrders') ? $visit->radiologyOrders : collect();
        foreach ($radOrders as $rad) {
            if (! $rad instanceof RadiologyOrder || $rad->status === '0') {
                continue;
            }

            foreach ($rad->details as $detail) {
                if ($detail->status === '0') {
                    continue;
                }
                if (in_array((int) $detail->id, $coveredRadDetailIds, true)) {
                    $deduplicatedCount++;

                    continue;
                }
                if ($detail->id_grup_rad !== null && $detail->id_grup_rad > 0 && ($legacyRadGroupSlots[$detail->id_grup_rad] ?? 0) > 0) {
                    $legacyRadGroupSlots[$detail->id_grup_rad]--;
                    $deduplicatedCount++;

                    continue;
                }

                $group = $detail->group;
                $hasValidPrice = $group !== null && $group->harga !== null && $group->harga >= 0;
                $unitPrice = $hasValidPrice ? (int) $group->harga : null;

                $unbilledCount++;
                $items[] = [
                    'id' => 'RAD-'.$detail->id,
                    'source' => 'trx_rad',
                    'radiology_order_id' => (int) $rad->id,
                    'order_date' => $rad->created_at->format('Y-m-d'),
                    'jenis' => 'RAD',
                    'code' => '',
                    'name' => (string) ($group->nama ?? ($detail->keterangan ?: 'Pemeriksaan Radiologi')),
                    'qty' => 1,
                    'price' => $unitPrice,
                    'discount' => 0,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? $unitPrice : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        $verifiedSubtotal = 0;
        $unpricedCount = 0;
        $detailDiscountTotal = 0;

        foreach ($items as $item) {
            $detailDiscountTotal += (int) $item['discount'];
            if ($item['is_verified_price'] && $item['subtotal'] !== null) {
                $verifiedSubtotal += (int) $item['subtotal'];
            } else {
                $unpricedCount++;
            }
        }

        return [
            $items,
            [
                'verified_subtotal' => $verifiedSubtotal,
                'unpriced_count' => $unpricedCount,
                'billed_count' => $billedCount,
                'unbilled_count' => $unbilledCount,
                'deduplicated_count' => $deduplicatedCount,
                'detail_discount_total' => $detailDiscountTotal,
            ],
        ];
    }

    private function resolveOverallStatus(?Billing $primaryBilling, Visit $visit): string
    {
        $raw = $primaryBilling !== null && trim($primaryBilling->status_lunas) !== ''
            ? strtolower(trim($primaryBilling->status_lunas))
            : strtolower(trim((string) ($visit->cek_lunas_visit ?? 'belum bayar')));

        return match ($raw) {
            'sudah bayar' => 'Lunas',
            'kurang bayar' => 'Dibayar Sebagian',
            'menunggu bayar' => 'Menunggu Verifikasi',
            default => 'Belum Bayar',
        };
    }

    private function mapDetailPaymentLabel(?string $rawStatus): string
    {
        return match (strtolower(trim((string) $rawStatus))) {
            'sudah bayar' => 'Lunas',
            'kurang bayar' => 'Dibayar Sebagian',
            'tertagih' => 'Tertagih',
            default => 'Belum Bayar',
        };
    }
}
