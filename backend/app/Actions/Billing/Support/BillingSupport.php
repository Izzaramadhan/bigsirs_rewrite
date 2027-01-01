<?php

namespace App\Actions\Billing\Support;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Enums\PolyclinicServiceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Admission\Admission;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingAuditLog;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingIdempotency;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\LabOrder;
use App\Models\Examination\LabOrderItem;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\RadiologyOrder;
use App\Models\Scopes\NotDeletedScope;
use App\Support\Editor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Helper bersama modul Billing Rawat Jalan: pencarian visit, deteksi header ambigu,
 * ekstraksi komponen tagihan tanpa duplikasi, idempotensi, audit, dan sinkronisasi status.
 */
final class BillingSupport
{
    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'polyclinic:id,kode,nama,jenis,status',
            'doctor:id,id_mpi,id_spesialisasi,status',
            'doctor.person:id,nama',
            'admission:id,id_pasien,id_jenis_asuransi,waktu_admisi,keterangan,status,deleted_at',
            'admission.patient:id,id_mpi,id_jenis_asuransi,no_rm,status,deleted_at',
            'admission.patient.person:id,nama,no_ktp,gender,tempat_lahir,tgl_lahir,alamat,no_hp',
            'admission.guarantor:id,jenis_asuransi,type',
            'admission.visits:id,id_admisi,status,deleted_at',
            'queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
            'admission.queue:id,id_admisi,id_visit,no_antrian,dilayani,status_panggil,status',
            'billings.discountRecords',
            'billings.details.billing:id,id_admisi,id_visit,status,deleted_at',
            'billings.details.itemLink',
            'admission.billings.discountRecords',
            'admission.billings.details.billing:id,id_admisi,id_visit,status,deleted_at',
            'admission.billings.details.itemLink',
            'billingDetails.billing:id,id_admisi,id_visit,status,deleted_at',
            'billingDetails.itemLink',
            'billingVisitState.confirmedByUser:id,nama',
            'billingVisitState.guarantorVerifiedByUser:id,nama',
            'billingVisitState.cancelledByUser:id,nama',
            'billingItemLinks',
            'billingPayments.cashier:id,nama',
            'billingPayments.reversedByUser:id,nama',
            'billingAuditLogs',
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

    /** @param array<int, string> $with */
    public function findVisitOrFail(int $visitId, array $with = [], bool $lock = false, bool $outpatientOnly = true): Visit
    {
        if (! in_array('admission', $with, true) && ! collect($with)->contains(static fn (string $rel): bool => str_starts_with($rel, 'admission.'))) {
            $with[] = 'admission';
        }
        if (! in_array('polyclinic', $with, true)) {
            $with[] = 'polyclinic';
        }

        $query = Visit::query()
            ->whereKey($visitId)
            ->where('status', 1)
            ->where('id_admisi', '>', 0)
            ->whereHas('admission', static function (Builder $admissionQuery): void {
                $admissionQuery->where('status', ActiveFlag::Active->value);
            })
            ->when($outpatientOnly, static function (Builder $visitQuery): void {
                $visitQuery->whereHas('polyclinic', static function (Builder $polyQuery): void {
                    $polyQuery->where('jenis', PolyclinicServiceType::RawatJalan->value);
                });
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

    /**
     * Memisahkan header `trx_billing` yang jelas milik visit vs header lama tanpa `id_visit` yang ambigu.
     *
     * @return array{
     *     billings: Collection<int, Billing>,
     *     ambiguous_billings: Collection<int, Billing>,
     *     needs_reconciliation: bool,
     *     reconciliation_reason: string|null,
     *     has_legacy_single_visit_header: bool
     * }
     */
    public function resolveVisitBillingHeaders(Visit $visit): array
    {
        $visitBillings = ($visit->relationLoaded('billings') ? $visit->billings : collect())
            ->filter(static fn (Billing $b): bool => $b->isActive() && (int) $b->id_visit === (int) $visit->id)
            ->sortByDesc('id')
            ->values();

        $admission = $visit->admission instanceof Admission ? $visit->admission : null;
        if ($admission === null) {
            return [
                'billings' => $visitBillings,
                'ambiguous_billings' => collect(),
                'needs_reconciliation' => false,
                'reconciliation_reason' => null,
                'has_legacy_single_visit_header' => false,
            ];
        }

        $admissionBillings = ($admission->relationLoaded('billings') ? $admission->billings : collect())
            ->filter(static fn (Billing $b): bool => $b->isActive())
            ->sortByDesc('id')
            ->values();

        $unlinkedHeaders = $admissionBillings->whereNull('id_visit')->values();
        $activeVisitCount = $admission->relationLoaded('visits')
            ? $admission->visits->where('status', 1)->count()
            : Visit::query()
                ->where('id_admisi', $admission->id)
                ->where('status', 1)
                ->count();

        $ambiguousHeaders = false;
        $ambiguousList = collect();
        $resolvedBillings = $visitBillings;
        $reconciliationReason = null;
        $hasLegacySingleVisitHeader = false;

        if ($unlinkedHeaders->isNotEmpty()) {
            $isAmbiguous = $activeVisitCount > 1 || $unlinkedHeaders->count() > 1 || $visitBillings->isNotEmpty();

            if ($isAmbiguous) {
                $idsText = $unlinkedHeaders->pluck('id')->map(static fn ($id): string => '#'.$id)->implode(', ');
                $ambiguousHeaders = true;
                $ambiguousList = $unlinkedHeaders;
                $reconciliationReason = "Ditemukan header tagihan lama ({$idsText}) tanpa id_visit pada admisi dengan {$activeVisitCount} kunjungan aktif atau header ganda. Lakukan rekonsiliasi kunjungan sebelum diproses.";
            } else {
                $resolvedBillings = $unlinkedHeaders;
                $hasLegacySingleVisitHeader = true;
            }
        }

        if ($ambiguousHeaders) {
            return [
                'billings' => $visitBillings,
                'ambiguous_billings' => $ambiguousList,
                'needs_reconciliation' => true,
                'reconciliation_reason' => $reconciliationReason,
                'has_legacy_single_visit_header' => false,
            ];
        }

        $visitState = $visit->relationLoaded('billingVisitState') && $visit->billingVisitState instanceof BillingVisitState
            ? $visit->billingVisitState
            : BillingVisitState::query()->where('id_visit', $visit->id)->first();

        if ($resolvedBillings->isEmpty() && $this->hasAmbiguousLegacyCancellationExclusions($visit, $visitState)) {
            return [
                'billings' => $resolvedBillings,
                'ambiguous_billings' => collect(),
                'needs_reconciliation' => true,
                'reconciliation_reason' => 'Pembatalan tagihan lama tidak memiliki penanda cakupan item yang jelas (`exclusion_scope` atau daftar ID audit pembatalan) sehingga memerlukan rekonsiliasi manual sebelum diproses.',
                'has_legacy_single_visit_header' => false,
            ];
        }

        return [
            'billings' => $resolvedBillings,
            'ambiguous_billings' => collect(),
            'needs_reconciliation' => false,
            'reconciliation_reason' => null,
            'has_legacy_single_visit_header' => $hasLegacySingleVisitHeader,
        ];
    }

    /**
     * Menentukan komponen order klinis yang belum ditagihkan tanpa menduplikasi item yang sudah
     * tercatat pada `trx_billing_detail` atau yang dibatalkan kasir (`excluded_from_bill`).
     *
     * @param  Collection<int, BillingDetail>  $activeDetails
     * @return array{
     *     unbilled_items: list<array<string, mixed>>,
     *     deduplicated_count: int
     * }
     */
    public function collectUnbilledOrderCandidates(Visit $visit, Collection $activeDetails): array
    {
        $itemLinks = $visit->relationLoaded('billingItemLinks')
            ? $visit->billingItemLinks
            : collect();

        $excludedKeys = [];
        $coveredLinkKeys = [];
        foreach ($itemLinks as $link) {
            $key = $this->sourceKey($link->source_table, $link->source_id, $link->source_group_id);
            if ($link->excluded_from_bill) {
                $excludedKeys[$key] = true;
            } else {
                $coveredLinkKeys[$key] = true;
            }
        }

        $coveredProcedureIds = [];
        $legacyProcedureSlots = [];
        $coveredWholeLabIds = [];
        $coveredLabGroupSlots = [];
        $coveredRadDetailIds = [];
        $legacyRadGroupSlots = [];
        $coveredWholeRxIds = [];
        $coveredRxPerOrderSlots = [];
        $legacyRxItemSlots = [];
        $legacyCompoundSlots = [];
        $deduplicatedCount = 0;

        foreach ($activeDetails as $detail) {
            $jenis = strtoupper((string) ($detail->jenis ?? 'TDK'));
            $link = $detail->relationLoaded('itemLink') ? $detail->itemLink : null;
            $hasExplicitLink = $link !== null && ! $link->excluded_from_bill;

            if ($hasExplicitLink) {
                continue;
            }

            if ($jenis === 'TDK') {
                if ($detail->ref_id_trx_tindakan !== null && $detail->ref_id_trx_tindakan > 0) {
                    $coveredProcedureIds[] = (int) $detail->ref_id_trx_tindakan;
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyProcedureSlots[$refId] = ($legacyProcedureSlots[$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'LAB') {
                if ($detail->ref_id_trx_lab !== null && $detail->ref_id_trx_lab > 0) {
                    $labId = (int) $detail->ref_id_trx_lab;
                    if ($detail->ref_id !== null && $detail->ref_id > 0) {
                        $groupId = (int) $detail->ref_id;
                        $coveredLabGroupSlots[$labId][$groupId] = ($coveredLabGroupSlots[$labId][$groupId] ?? 0) + 1;
                    } else {
                        $coveredWholeLabIds[] = $labId;
                    }
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $coveredLabGroupSlots[0][$refId] = ($coveredLabGroupSlots[0][$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'RAD' && $detail->ref_id !== null && $detail->ref_id > 0) {
                $refId = (int) $detail->ref_id;
                $coveredRadDetailIds[] = $refId;
                $legacyRadGroupSlots[$refId] = ($legacyRadGroupSlots[$refId] ?? 0) + 1;
            } elseif ($jenis === 'OBT') {
                if ($detail->id_trx_resep !== null && $detail->id_trx_resep > 0) {
                    $rxId = (int) $detail->id_trx_resep;
                    if ($detail->ref_id !== null && $detail->ref_id > 0) {
                        $refId = (int) $detail->ref_id;
                        $coveredRxPerOrderSlots[$rxId][$refId] = ($coveredRxPerOrderSlots[$rxId][$refId] ?? 0) + 1;
                    } else {
                        $coveredWholeRxIds[] = $rxId;
                    }
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyRxItemSlots[$refId] = ($legacyRxItemSlots[$refId] ?? 0) + 1;
                }
            } elseif ($jenis === 'RCK') {
                if ($detail->id_trx_resep !== null && $detail->id_trx_resep > 0) {
                    $rxId = (int) $detail->id_trx_resep;
                    if ($detail->ref_id !== null && $detail->ref_id > 0) {
                        $refId = (int) $detail->ref_id;
                        $coveredRxPerOrderSlots[$rxId][$refId] = ($coveredRxPerOrderSlots[$rxId][$refId] ?? 0) + 1;
                    } else {
                        $coveredWholeRxIds[] = $rxId;
                    }
                } elseif ($detail->ref_id !== null && $detail->ref_id > 0) {
                    $refId = (int) $detail->ref_id;
                    $legacyCompoundSlots[$refId] = ($legacyCompoundSlots[$refId] ?? 0) + 1;
                }
            }
        }

        $unbilled = [];

        // 1. Tindakan klinis (`trx_tindakan`)
        $procedures = $visit->relationLoaded('procedureOrders') ? $visit->procedureOrders : collect();
        foreach ($procedures as $proc) {
            if (! $proc instanceof ProcedureOrder || $proc->status !== 1) {
                continue;
            }
            $linkKey = $this->sourceKey('trx_tindakan', (int) $proc->id, null);
            if (isset($coveredLinkKeys[$linkKey]) || isset($excludedKeys[$linkKey])) {
                $deduplicatedCount++;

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
            $unitPrice = $hasValidPrice ? (int) round((float) $tariff->harga) : null;
            $qty = max(1, (int) ($proc->qty ?? 1));
            $discount = max(0, (int) $proc->diskon);
            $gross = $hasValidPrice ? ($unitPrice * $qty) : null;
            $subtotal = $gross !== null ? max(0, $gross - $discount) : null;

            $unbilled[] = [
                'id' => 'TDK-'.$proc->id,
                'source' => 'trx_tindakan',
                'source_table' => 'trx_tindakan',
                'source_id' => (int) $proc->id,
                'source_group_id' => null,
                'procedure_id' => $tariff->id ?? $proc->id_tindakan,
                'ref_id' => $tariff->id ?? $proc->id_tindakan,
                'ref_id_trx_tindakan' => (int) $proc->id,
                'order_date' => $proc->created_at->format('Y-m-d'),
                'jenis' => 'TDK',
                'code' => (string) ($tariff->kode ?? ''),
                'name' => (string) ($tariff->nama ?? 'Tindakan Medis'),
                'qty' => $qty,
                'price' => $unitPrice,
                'gross_amount' => $gross,
                'discount' => $discount,
                'discount_percent' => 0,
                'subtotal' => $subtotal,
                'is_verified_price' => $hasValidPrice,
                'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                'price_stage' => $hasValidPrice ? 'estimated' : 'unpriced',
                'status' => 'Belum Bayar',
                'raw_status_lunas' => 'belum bayar',
            ];
        }

        // 2. Resep (`trx_resep` + `trx_resep_detail`)
        $prescriptions = $visit->relationLoaded('prescriptionOrders') ? $visit->prescriptionOrders : collect();
        foreach ($prescriptions as $rx) {
            if (! $rx instanceof PrescriptionOrder || $rx->status !== 1) {
                continue;
            }
            if (in_array((int) $rx->id, $coveredWholeRxIds, true)) {
                $deduplicatedCount += $rx->details->where('status', 1)->count();

                continue;
            }

            $seenCompounds = [];
            foreach ($rx->details as $detail) {
                if ($detail->status !== 1) {
                    continue;
                }

                if ($detail->id_racikan !== null && $detail->id_racikan > 0) {
                    $compoundId = (int) $detail->id_racikan;
                    if (isset($seenCompounds[$compoundId])) {
                        continue;
                    }
                    $seenCompounds[$compoundId] = true;

                    $linkKey = $this->sourceKey('trx_racikan', $compoundId, (int) $rx->id);
                    if (isset($coveredLinkKeys[$linkKey]) || isset($excludedKeys[$linkKey])) {
                        $deduplicatedCount++;

                        continue;
                    }
                    if (($coveredRxPerOrderSlots[(int) $rx->id][$compoundId] ?? 0) > 0) {
                        $coveredRxPerOrderSlots[(int) $rx->id][$compoundId]--;
                        $deduplicatedCount++;

                        continue;
                    }
                    if (($legacyCompoundSlots[$compoundId] ?? 0) > 0) {
                        $legacyCompoundSlots[$compoundId]--;
                        $deduplicatedCount++;

                        continue;
                    }

                    $compound = $detail->compound;
                    $hasDetailPharmacyCheck = (string) ($detail->cek_farmasi ?? '0') === '1'
                        && (int) ($detail->jml_item_farmasi ?? 0) > 0;
                    $packQty = max(1, (int) (
                        $hasDetailPharmacyCheck
                            ? $detail->jml_item_farmasi
                            : (($compound->jml_item ?? 0) > 0 ? $compound->jml_item : ($detail->jml_item > 0 ? $detail->jml_item : ($detail->jml_item_farmasi ?? 1)))
                    ));
                    $unitPrice = null;
                    $qty = 1;
                    $name = (string) ($compound->name ?? 'Racikan Obat');
                    if ($compound instanceof PrescriptionCompound && $compound->harga !== null && $compound->harga >= 0) {
                        $unitPrice = (int) $compound->harga;
                        if ($packQty > 1) {
                            $name = $name." ({$packQty} bks)";
                        }
                    } else {
                        $qty = $packQty;
                    }
                    $hasValidPrice = $unitPrice !== null;

                    $unbilled[] = [
                        'id' => 'RCK-'.$rx->id.'-'.$compoundId,
                        'source' => 'trx_resep',
                        'source_table' => 'trx_racikan',
                        'source_id' => $compoundId,
                        'source_group_id' => (int) $rx->id,
                        'prescription_id' => (int) $rx->id,
                        'ref_id' => $compoundId,
                        'id_trx_resep' => (int) $rx->id,
                        'order_date' => $rx->created_at->format('Y-m-d'),
                        'jenis' => 'RCK',
                        'code' => '',
                        'name' => $name,
                        'qty' => $qty,
                        'price' => $unitPrice,
                        'gross_amount' => $hasValidPrice ? $unitPrice * $qty : null,
                        'discount' => 0,
                        'discount_percent' => 0,
                        'subtotal' => $hasValidPrice ? $unitPrice * $qty : null,
                        'is_verified_price' => $hasValidPrice,
                        'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                        'price_stage' => $hasValidPrice ? 'estimated' : 'unpriced',
                        'status' => 'Belum Bayar',
                        'raw_status_lunas' => 'belum bayar',
                    ];

                    continue;
                }

                $medicine = $detail->stockLog?->invoiceDetail?->medicine;
                $medId = $medicine->id ?? 0;
                $linkKey = $this->sourceKey('trx_resep_detail', (int) $detail->id, null);

                if (isset($coveredLinkKeys[$linkKey]) || isset($excludedKeys[$linkKey])) {
                    $deduplicatedCount++;

                    continue;
                }
                if (($coveredRxPerOrderSlots[(int) $rx->id][(int) $detail->id] ?? 0) > 0) {
                    $coveredRxPerOrderSlots[(int) $rx->id][(int) $detail->id]--;
                    $deduplicatedCount++;

                    continue;
                }
                if ($medId > 0 && ($coveredRxPerOrderSlots[(int) $rx->id][$medId] ?? 0) > 0) {
                    $coveredRxPerOrderSlots[(int) $rx->id][$medId]--;
                    $deduplicatedCount++;

                    continue;
                }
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

                $hasDetailPharmacyQty = (string) $detail->cek_farmasi === '1'
                    && $detail->jml_item_farmasi !== null
                    && (int) $detail->jml_item_farmasi > 0;
                $qty = max(1, (int) ($hasDetailPharmacyQty
                    ? $detail->jml_item_farmasi
                    : ($detail->jml_item > 0 ? $detail->jml_item : ($detail->jml_item_farmasi ?? 1))));
                $rawPrice = $detail->stockLog?->harga_jual;
                if (($rawPrice === null || $rawPrice <= 0) && $medicine?->harga_jual !== null && $medicine->harga_jual >= 0) {
                    $rawPrice = (float) $medicine->harga_jual;
                }
                $hasValidPrice = $rawPrice !== null && $rawPrice >= 0;
                $unitPrice = $hasValidPrice ? (int) round((float) $rawPrice) : null;

                $unbilled[] = [
                    'id' => 'OBT-'.$detail->id,
                    'source' => 'trx_resep',
                    'source_table' => 'trx_resep_detail',
                    'source_id' => (int) $detail->id,
                    'source_group_id' => (int) $rx->id,
                    'prescription_id' => (int) $rx->id,
                    'ref_id' => (int) $detail->id,
                    'id_trx_resep' => (int) $rx->id,
                    'order_date' => $rx->created_at->format('Y-m-d'),
                    'jenis' => 'OBT',
                    'code' => (string) ($medicine->kode ?? ''),
                    'name' => (string) ($medicine->nama ?? 'Resep Obat'),
                    'qty' => $qty,
                    'price' => $unitPrice,
                    'gross_amount' => $hasValidPrice ? $unitPrice * $qty : null,
                    'discount' => 0,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? $unitPrice * $qty : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'price_stage' => $hasValidPrice ? 'estimated' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        // 3. Laboratorium (`trx_lab` + `trx_lab_detail_pemeriksaan` dikelompokkan per `id_grup_lab`)
        $labOrders = $visit->relationLoaded('labOrders') ? $visit->labOrders : collect();
        foreach ($labOrders as $lab) {
            if (! $lab instanceof LabOrder || (int) $lab->status !== 1) {
                continue;
            }
            if (in_array((int) $lab->id, $coveredWholeLabIds, true)) {
                $deduplicatedCount += $lab->details->where('status', 1)->count();

                continue;
            }

            $activeLabDetails = $lab->details->filter(static fn (LabOrderItem $d): bool => (int) $d->status === 1);
            $grouped = $activeLabDetails->groupBy(
                static fn (LabOrderItem $d): string => $d->id_grup_lab !== null && $d->id_grup_lab > 0
                    ? 'group:'.$d->id_grup_lab
                    : 'item:'.$d->id,
            );

            foreach ($grouped as $groupKey => $groupItems) {
                /** @var LabOrderItem $first */
                $first = $groupItems->first();
                $groupId = $first->id_grup_lab !== null && $first->id_grup_lab > 0 ? (int) $first->id_grup_lab : null;

                $linkKey = $groupId !== null
                    ? $this->sourceKey('trx_lab_group', (int) $lab->id, $groupId)
                    : $this->sourceKey('trx_lab_item', (int) $first->id, (int) $lab->id);

                if (isset($coveredLinkKeys[$linkKey]) || isset($excludedKeys[$linkKey])) {
                    $deduplicatedCount += $groupItems->count();

                    continue;
                }
                if ($groupId !== null && ($coveredLabGroupSlots[(int) $lab->id][$groupId] ?? 0) > 0) {
                    $coveredLabGroupSlots[(int) $lab->id][$groupId]--;
                    $deduplicatedCount += $groupItems->count();

                    continue;
                }
                if ($groupId !== null && ($coveredLabGroupSlots[0][$groupId] ?? 0) > 0) {
                    $coveredLabGroupSlots[0][$groupId]--;
                    $deduplicatedCount += $groupItems->count();

                    continue;
                }

                $group = $first->group;
                $hasValidPrice = $group !== null && $group->harga !== null && $group->harga >= 0;
                $unitPrice = $hasValidPrice ? (int) round((float) $group->harga) : null;
                $discount = $hasValidPrice && $group->diskon !== null && $group->diskon > 0
                    ? (int) round((float) $group->diskon)
                    : 0;

                $unbilled[] = [
                    'id' => 'LAB-'.$lab->id.'-'.str_replace(':', '-', $groupKey),
                    'source' => 'trx_lab',
                    'source_table' => $groupId !== null ? 'trx_lab_group' : 'trx_lab_item',
                    'source_id' => $groupId !== null ? (int) $lab->id : (int) $first->id,
                    'source_group_id' => $groupId ?? (int) $lab->id,
                    'lab_order_id' => (int) $lab->id,
                    'ref_id' => $groupId,
                    'ref_id_trx_lab' => (int) $lab->id,
                    'order_date' => $lab->created_at->format('Y-m-d'),
                    'jenis' => 'LAB',
                    'code' => '',
                    'name' => (string) ($group->nama ?? $first->nama_grup_lab ?? $first->item->nama ?? 'Pemeriksaan Lab'),
                    'qty' => 1,
                    'price' => $unitPrice,
                    'gross_amount' => $unitPrice,
                    'discount' => $discount,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? max(0, $unitPrice - $discount) : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'price_stage' => $hasValidPrice ? 'estimated' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        // 4. Radiologi (`trx_rad` + `trx_rad_detail`)
        $radOrders = $visit->relationLoaded('radiologyOrders') ? $visit->radiologyOrders : collect();
        foreach ($radOrders as $rad) {
            if (! $rad instanceof RadiologyOrder || $rad->status === '0') {
                continue;
            }

            foreach ($rad->details as $detail) {
                if ($detail->status === '0') {
                    continue;
                }
                $linkKey = $this->sourceKey('trx_rad_detail', (int) $detail->id, (int) $rad->id);
                if (isset($coveredLinkKeys[$linkKey]) || isset($excludedKeys[$linkKey])) {
                    $deduplicatedCount++;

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
                $unitPrice = $hasValidPrice ? (int) round((float) $group->harga) : null;

                $unbilled[] = [
                    'id' => 'RAD-'.$detail->id,
                    'source' => 'trx_rad',
                    'source_table' => 'trx_rad_detail',
                    'source_id' => (int) $detail->id,
                    'source_group_id' => (int) $rad->id,
                    'radiology_order_id' => (int) $rad->id,
                    'ref_id' => (int) $detail->id,
                    'order_date' => $rad->created_at->format('Y-m-d'),
                    'jenis' => 'RAD',
                    'code' => '',
                    'name' => (string) ($group->nama ?? ($detail->keterangan ?: 'Pemeriksaan Radiologi')),
                    'qty' => 1,
                    'price' => $unitPrice,
                    'gross_amount' => $unitPrice,
                    'discount' => 0,
                    'discount_percent' => 0,
                    'subtotal' => $hasValidPrice ? $unitPrice : null,
                    'is_verified_price' => $hasValidPrice,
                    'pricing_status' => $hasValidPrice ? 'verified' : 'unpriced',
                    'price_stage' => $hasValidPrice ? 'estimated' : 'unpriced',
                    'status' => 'Belum Bayar',
                    'raw_status_lunas' => 'belum bayar',
                ];
            }
        }

        return [
            'unbilled_items' => $unbilled,
            'deduplicated_count' => $deduplicatedCount,
        ];
    }

    public function sourceKey(string $sourceTable, ?int $sourceId, ?int $sourceGroupId): string
    {
        if (in_array($sourceTable, ['trx_tindakan', 'trx_resep_detail', 'trx_rad_detail'], true)) {
            return $sourceTable.':'.($sourceId ?? 0);
        }

        return $sourceTable.':'.($sourceId ?? 0).':'.($sourceGroupId ?? 0);
    }

    /**
     * Mengekstrak rincian `trx_billing_detail` aktif yang pasti milik kunjungan ini.
     *
     * @param  Collection<int, Billing>  $resolvedBillings
     * @return Collection<int, BillingDetail>
     */
    public function collectActiveVisitDetails(Visit $visit, Collection $resolvedBillings, bool $needsReconciliation): Collection
    {
        $visitDetails = $visit->relationLoaded('billingDetails')
            ? $visit->billingDetails
            : collect();
        $headerDetails = $resolvedBillings->flatMap(
            static fn (Billing $b): Collection => $b->relationLoaded('details') ? $b->details : collect(),
        );
        $rawDetails = $visitDetails->concat($headerDetails);
        $resolvedBillingIds = $resolvedBillings->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        return $rawDetails
            ->filter(static function (BillingDetail $detail) use ($resolvedBillingIds, $visit, $needsReconciliation): bool {
                if ((int) $detail->status !== 1) {
                    return false;
                }
                if ($detail->id_visit !== null && (int) $detail->id_visit !== (int) $visit->id) {
                    return false;
                }
                if ($detail->id_billing === null) {
                    return (int) $detail->id_visit === (int) $visit->id;
                }
                if (in_array((int) $detail->id_billing, $resolvedBillingIds, true)) {
                    return true;
                }
                if ($needsReconciliation && $detail->id_visit === null) {
                    return false;
                }

                return (int) $detail->id_visit === (int) $visit->id
                    && $detail->billing instanceof Billing
                    && $detail->billing->isActive();
            })
            ->unique('id')
            ->sortBy('id')
            ->values();
    }

    /**
     * Menghitung ulang total bersih, total pembayaran aktif, sisa tagihan, serta menyelaraskan
     * status di `trx_billing`, `trx_billing_detail`, `billing_visit_states`, dan `trx_visit`
     * lintas seluruh header aktif milik kunjungan.
     */
    public function recalculateAndSyncBalances(Billing $billing, Visit $visit, CarbonInterface $now): BillingVisitState
    {
        $visitBillings = Billing::query()
            ->where('status', '1')
            ->where(static function (Builder $sub) use ($visit, $billing): void {
                $sub->where('id_visit', $visit->id)
                    ->orWhere('id', $billing->id);
            })
            ->orderByDesc('id')
            ->lockForUpdate()
            ->get();

        if ($visitBillings->isEmpty()) {
            $visitBillings = collect([$billing]);
        }

        /** @var Billing $primaryBilling */
        $primaryBilling = $visitBillings->first();
        $billingIds = $visitBillings->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $activeDetails = $this->queryVisitActiveDetails($visit, $visitBillings, true);

        $verifiedSubtotal = 0;
        foreach ($activeDetails as $detail) {
            $pricing = self::resolveDetailPricing($detail);
            $verifiedSubtotal += (int) ($pricing['subtotal'] ?? 0);
        }

        $billDiscount = $this->resolveVisitBillDiscount($visitBillings, true);
        $netTotal = max(0, $verifiedSubtotal - $billDiscount);

        $allPayments = BillingPayment::query()
            ->whereIn('id_billing', $billingIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $paymentsByBilling = $allPayments->groupBy(static fn (BillingPayment $payment): int => (int) $payment->id_billing);
        $postedAll = $allPayments->where('status', BillingPayment::STATUS_POSTED)->values();
        $latestPayment = $postedAll->last();

        $paidAmount = 0;
        $headerAmounts = [];
        foreach ($visitBillings as $header) {
            $headerPayments = $paymentsByBilling->get((int) $header->id, collect());
            $headerPosted = $headerPayments->where('status', BillingPayment::STATUS_POSTED)->values();

            if ($headerPosted->isNotEmpty()) {
                $hPaid = (int) $headerPosted->sum('amount');
                $hTendered = (int) $headerPosted->sum('tendered_amount');
                $hChange = (int) $headerPosted->sum('change_amount');
                $hLatest = $headerPosted->last();
            } elseif ($headerPayments->where('status', BillingPayment::STATUS_REVERSED)->isNotEmpty()) {
                $hPaid = 0;
                $hTendered = 0;
                $hChange = 0;
                $hLatest = null;
            } else {
                // Pertahankan pembayaran bersih historis header tanpa menghitung kembalian sebagai pembayaran.
                $legacy = self::resolveLegacyHeaderAmounts($header);
                $hPaid = $legacy['paid'];
                $hTendered = $legacy['tendered'];
                $hChange = $legacy['change'];
                $hLatest = null;
            }

            $paidAmount += $hPaid;
            $headerAmounts[(int) $header->id] = [
                'paid' => $hPaid,
                'tendered' => $hTendered,
                'change' => $hChange,
                'latest' => $hLatest,
            ];
        }

        $orphanPaidAmount = self::sumPaidOrphanDetails($activeDetails);
        $effectivePaidAmount = $paidAmount + $orphanPaidAmount;

        $state = $this->findOrCreateVisitState($visit, $primaryBilling, $now);

        if ($netTotal === 0 && $state->bill_status === BillingVisitState::STATUS_CONFIRMED && $state->guarantor_claim_status !== BillingVisitState::CLAIM_PENDING) {
            $newStatus = 'sudah bayar';
        } elseif ($effectivePaidAmount === 0) {
            $newStatus = $state->guarantor_claim_status === BillingVisitState::CLAIM_PENDING
                ? 'menunggu bayar'
                : 'belum bayar';
        } elseif ($effectivePaidAmount >= $netTotal && $netTotal > 0) {
            $newStatus = 'sudah bayar';
        } elseif ($effectivePaidAmount > 0) {
            $newStatus = 'kurang bayar';
        } else {
            $newStatus = 'belum bayar';
        }

        foreach ($visitBillings as $header) {
            $amounts = $headerAmounts[(int) $header->id];
            $header->bayar = $amounts['paid'];
            $header->total_bayar = $amounts['tendered'];
            $header->kembali = $amounts['change'];
            $header->status_lunas = $newStatus;
            $headerLatest = $amounts['latest'];
            if ($headerLatest instanceof BillingPayment) {
                $header->cara_bayar = $headerLatest->payment_method_code;
                $header->tgl_transaksi = $headerLatest->payment_date;
            } elseif ($amounts['paid'] === 0) {
                $header->cara_bayar = null;
                $header->tgl_transaksi = null;
            }
            $header->save();
        }

        if (isset($headerAmounts[(int) $billing->id])) {
            $primaryAmounts = $headerAmounts[(int) $billing->id];
            $billing->bayar = $primaryAmounts['paid'];
            $billing->total_bayar = $primaryAmounts['tendered'];
            $billing->kembali = $primaryAmounts['change'];
            $billing->status_lunas = $newStatus;
        }

        $inactiveDiscountIds = BillingDetailDiscount::query()
            ->withDeleted()
            ->whereIn('id_billing', $billingIds)
            ->where(static function ($q): void {
                $q->where('status', '0')
                    ->orWhereNotNull('deleted_at');
            })
            ->lockForUpdate()
            ->pluck('id')
            ->merge(
                $allPayments
                    ->where('status', BillingPayment::STATUS_REVERSED)
                    ->pluck('id_discount_record')
                    ->filter(static fn (mixed $id): bool => $id !== null),
            )
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $activeDiscountId = $latestPayment instanceof BillingPayment && $latestPayment->id_discount_record !== null
            ? (int) $latestPayment->id_discount_record
            : BillingDetailDiscount::query()
                ->whereIn('id_billing', $billingIds)
                ->where('status', '1')
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->value('id');

        $detailStatus = match ($newStatus) {
            'sudah bayar' => 'sudah bayar',
            'kurang bayar' => 'kurang bayar',
            default => 'belum bayar',
        };
        foreach ($activeDetails as $detail) {
            if (self::isOrphanPaidDetail($detail)) {
                continue;
            }

            $detail->status_lunas = $detailStatus;
            $hasInactiveLink = $detail->id_billing_detail_diskon !== null
                && in_array((int) $detail->id_billing_detail_diskon, $inactiveDiscountIds, true);

            if ($latestPayment instanceof BillingPayment) {
                $detail->cara_bayar = BillingPayment::LEGACY_METHODS[$latestPayment->payment_method] ?? $latestPayment->payment_method;
                if ($detail->id_billing_detail_diskon === null || $hasInactiveLink) {
                    $detail->id_billing_detail_diskon = $activeDiscountId !== null ? (int) $activeDiscountId : null;
                }
            } elseif ($paidAmount === 0) {
                $detail->cara_bayar = null;
                $detail->id_billing_detail_diskon = null;
            } elseif ($hasInactiveLink) {
                $detail->id_billing_detail_diskon = $activeDiscountId !== null ? (int) $activeDiscountId : null;
            }
            $detail->save();
        }

        $visitLunas = match ($newStatus) {
            'sudah bayar' => 'sudah bayar',
            'kurang bayar' => 'kurang bayar',
            default => 'belum bayar',
        };
        $visit->cek_lunas_visit = $visitLunas;
        $visit->cek_billing = ($state->bill_status === BillingVisitState::STATUS_CONFIRMED || $paidAmount > 0)
            ? 'Ya'
            : 'Tidak';
        $visit->save();

        $state->id_billing = $primaryBilling->id;
        $state->version = $state->version + 1;
        $state->updated_at = $now;
        $state->save();

        return $state;
    }

    public function findOrCreateVisitState(Visit $visit, ?Billing $billing, CarbonInterface $now): BillingVisitState
    {
        $state = BillingVisitState::query()
            ->where('id_visit', $visit->id)
            ->lockForUpdate()
            ->first();

        if (! $state instanceof BillingVisitState) {
            $state = BillingVisitState::create([
                'id_visit' => $visit->id,
                'id_billing' => $billing?->id,
                'bill_status' => BillingVisitState::STATUS_OPEN,
                'guarantor_claim_status' => BillingVisitState::CLAIM_NOT_REQUIRED,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return $state;
    }

    /**
     * Menjalankan aksi dengan pengecekan kunci idempotensi di dalam transaksi database.
     *
     * @param  array<string, mixed>  $payload
     * @param  callable(): array<string, mixed>  $callback
     * @return array{payload: array<string, mixed>, replayed: bool}
     */
    public function runIdempotent(int $visitId, string $scope, ?string $idempotencyKey, array $payload, callable $callback): array
    {
        $actorId = Editor::id();
        $trimmedKey = trim((string) $idempotencyKey);

        if ($trimmedKey === '') {
            return ['payload' => $callback(), 'replayed' => false];
        }

        $keyHash = hash('sha256', $trimmedKey);
        $filtered = $payload;
        unset($filtered['idempotency_key']);
        $requestHash = hash('sha256', (string) json_encode($filtered, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        $existing = BillingIdempotency::query()
            ->where('id_user', $actorId)
            ->where('scope', $scope)
            ->where('id_visit', $visitId)
            ->where('key_hash', $keyHash)
            ->lockForUpdate()
            ->first();

        if ($existing instanceof BillingIdempotency) {
            if ($existing->request_hash !== $requestHash) {
                throw new BusinessRuleException('Kunci idempotensi sudah dipakai untuk permintaan billing yang berbeda.');
            }

            return ['payload' => $existing->response_payload, 'replayed' => true];
        }

        $result = $callback();

        BillingIdempotency::create([
            'id_user' => $actorId,
            'scope' => $scope,
            'id_visit' => $visitId,
            'key_hash' => $keyHash,
            'request_hash' => $requestHash,
            'response_payload' => $result,
            'created_at' => now('Asia/Jakarta'),
        ]);

        return ['payload' => $result, 'replayed' => false];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function audit(
        int $visitId,
        ?int $billingId,
        string $entityType,
        ?int $entityId,
        string $action,
        ?string $reason = null,
        ?array $before = null,
        ?array $after = null,
    ): BillingAuditLog {
        $user = auth()->user();

        return BillingAuditLog::create([
            'id_visit' => $visitId,
            'id_billing' => $billingId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'reason' => $reason,
            'before_values' => $before,
            'after_values' => $after,
            'id_user' => Editor::id(),
            'actor_name' => $user !== null && is_string($user->nama ?? null) ? $user->nama : 'Petugas Kasir',
            'created_at' => now('Asia/Jakarta'),
        ]);
    }

    /**
     * Pembungkus transaksi dengan retry deadlock untuk transaksi kasir serentak di MySQL.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function transaction(callable $callback): mixed
    {
        return DB::transaction(static fn () => $callback(), attempts: 3);
    }

    public function generateInvoiceNumber(Visit $visit, CarbonInterface $now): string
    {
        $base = 'INV-RJ-'.$now->format('Ymd').'-'.str_pad((string) $visit->id, 4, '0', STR_PAD_LEFT);
        $exists = Billing::query()
            ->withDeleted()
            ->where('no_invoice', $base)
            ->lockForUpdate()
            ->exists();

        if (! $exists) {
            return $base;
        }

        $seq = 2;
        while (Billing::query()->withDeleted()->where('no_invoice', $base.'-'.$seq)->lockForUpdate()->exists()) {
            $seq++;
        }

        return $base.'-'.$seq;
    }

    public function nextPaymentSequenceNumber(string $prefix, string $column, CarbonInterface $now): string
    {
        $datePrefix = $prefix.'-'.$now->format('Ymd').'-';
        $latest = BillingPayment::query()
            ->where($column, 'like', $datePrefix.'%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value($column);

        $next = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        }

        return $datePrefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    public static function activeVisitSubqueryFilter(): callable
    {
        return static function (Builder $query): void {
            $query->whereNull('trx_admisi.deleted_at')
                ->where('trx_admisi.status', '=', ActiveFlag::Active->value);
        };
    }

    /** @param Builder<covariant Model> $query */
    public static function constrainActiveNotDeleted(Builder $query): void
    {
        NotDeletedScope::constrain(
            $query->getQuery(),
            'trx_admisi.deleted_at',
            DeletedMarker::Null,
        );
    }

    /**
     * Hitung nominal pembayaran bersih historis header `trx_billing` ketika `billing_payments` kosong.
     * Ketika `bayar` kosong/nol sementara `total_bayar` (uang diterima) & `kembali` tercatat,
     * pembayaran bersih adalah `total_bayar - kembali`, bukan `total_bayar` mentah.
     *
     * @return array{paid: int, tendered: int, change: int}
     */
    public static function resolveLegacyHeaderAmounts(Billing $billing): array
    {
        $rawBayar = $billing->bayar;
        $rawTotalBayar = max(0, (int) ($billing->total_bayar ?? 0));
        $rawChange = max(0, (int) ($billing->kembali ?? 0));

        if ($rawBayar !== null && (int) $rawBayar > 0) {
            $paid = (int) $rawBayar;
            $tendered = max($paid, $rawTotalBayar > 0 ? $rawTotalBayar : $paid);
            $change = $billing->kembali !== null ? $rawChange : max(0, $tendered - $paid);
        } elseif ($rawTotalBayar > 0) {
            $tendered = $rawTotalBayar;
            $change = min($tendered, $rawChange);
            $paid = max(0, $tendered - $change);
        } else {
            $paid = 0;
            $tendered = 0;
            $change = $rawChange;
        }

        return [
            'paid' => $paid,
            'tendered' => $tendered,
            'change' => $change,
        ];
    }

    /**
     * Mengunci dan mengambil ulang seluruh header `trx_billing` aktif agar validasi pembayaran
     * dan pembatalan selalu seragam lintas semua header kunjungan.
     *
     * @param  Collection<int, Billing>  $billings
     * @return Collection<int, Billing>
     */
    public function lockActiveBillings(Collection $billings): Collection
    {
        $ids = $billings
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return collect();
        }

        return Billing::query()
            ->whereIn('id', $ids)
            ->where('status', '1')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->get();
    }

    public function hasRecordedPayment(Billing $billing): bool
    {
        return $this->hasAnyRecordedPayment(collect([$billing]));
    }

    /** @param Collection<int, Billing> $billings */
    public function hasAnyRecordedPayment(Collection $billings): bool
    {
        $ids = $billings
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($ids === []) {
            return false;
        }

        $paymentsByBilling = BillingPayment::query()
            ->whereIn('id_billing', $ids)
            ->lockForUpdate()
            ->get(['id', 'id_billing', 'status'])
            ->groupBy(static fn (BillingPayment $payment): int => (int) $payment->id_billing);

        foreach ($billings as $billing) {
            $headerPayments = $paymentsByBilling->get((int) $billing->id, collect());

            if ($headerPayments->where('status', BillingPayment::STATUS_POSTED)->isNotEmpty()) {
                return true;
            }

            if ($headerPayments->isEmpty() && self::resolveLegacyHeaderAmounts($billing)['paid'] > 0) {
                return true;
            }

            if ((int) ($billing->bayar ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Menghitung diskon tagihan per header secara seragam (prioritas `trx_billing.diskon` per header,
     * fallback ke `trx_billing_detail_diskon` historis mandiri pada header yang `diskon`-nya 0/null)
     * tanpa menghitung ganda catatan checklist pembayaran yang sudah tertaut ke `billing_payments`.
     *
     * @param  Collection<int, Billing>  $billings
     */
    public function resolveVisitBillDiscount(Collection $billings, bool $lock = false): int
    {
        $explicitHeaderDiscount = 0;
        $legacyDiscountBillingIds = [];

        foreach ($billings as $header) {
            $headerDisc = max(0, (int) ($header->diskon ?? 0));
            if ($headerDisc > 0) {
                $explicitHeaderDiscount += $headerDisc;
            } elseif ((int) $header->id > 0) {
                $legacyDiscountBillingIds[] = (int) $header->id;
            }
        }

        $legacyDiscountBillingIds = array_values(array_unique($legacyDiscountBillingIds));
        if ($legacyDiscountBillingIds === []) {
            return $explicitHeaderDiscount;
        }

        $query = BillingDetailDiscount::query()
            ->whereIn('id_billing', $legacyDiscountBillingIds)
            ->where('status', '1')
            ->whereNotExists(static function ($sub): void {
                $sub->selectRaw('1')
                    ->from('billing_payments as bp')
                    ->whereColumn('bp.id_discount_record', 'trx_billing_detail_diskon.id');
            });

        if ($lock) {
            $query->lockForUpdate();
        }

        return $explicitHeaderDiscount + max(0, (int) $query->sum('diskon_total'));
    }

    /**
     * Menyamakan resolusi harga satuan, kuantitas, dan subtotal item antara tampilan rekonsiliasi
     * dan seluruh aksi transaksi (termasuk data historis dengan `harga = null` dan nominal pada `total`).
     *
     * @return array{
     *     qty: int,
     *     unit_price: int|null,
     *     discount: int,
     *     gross: int|null,
     *     subtotal: int|null
     * }
     */
    public static function resolveDetailPricing(BillingDetail $detail): array
    {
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

        $discount = max(0, (int) ($detail->diskon ?? 0));
        $gross = $unitPrice !== null ? ($unitPrice * $qty) : null;
        $subtotal = $gross !== null ? max(0, $gross - $discount) : null;

        return [
            'qty' => $qty,
            'unit_price' => $unitPrice,
            'discount' => $discount,
            'gross' => $gross,
            'subtotal' => $subtotal,
        ];
    }

    /**
     * Mengambil seluruh `trx_billing_detail` aktif milik kunjungan (baik yang tertaut pada
     * header `trx_billing` aktif maupun rincian historis tanpa `id_billing` yang terhubung via `id_visit`).
     *
     * @param  Collection<int, Billing>  $billings
     * @return Collection<int, BillingDetail>
     */
    public function queryVisitActiveDetails(Visit $visit, Collection $billings, bool $lock = true): Collection
    {
        $billingIds = $billings
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $query = BillingDetail::query()
            ->with(['itemLink', 'billing'])
            ->where('status', 1)
            ->where(static function (Builder $sub) use ($visit, $billingIds): void {
                $sub->where(static function (Builder $orphan) use ($visit): void {
                    $orphan->whereNull('id_billing')
                        ->where('id_visit', $visit->id);
                });
                if ($billingIds !== []) {
                    $sub->orWhereIn('id_billing', $billingIds);
                }
            })
            ->where(static function (Builder $visitGuard) use ($visit): void {
                $visitGuard->whereNull('id_visit')
                    ->orWhere('id_visit', $visit->id);
            })
            ->orderBy('id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    public static function isOrphanPaidDetail(BillingDetail $detail): bool
    {
        return $detail->id_billing === null
            && (int) $detail->status === 1
            && strtolower(trim((string) $detail->status_lunas)) === 'sudah bayar';
    }

    /** @param Collection<int, BillingDetail> $details */
    public static function sumPaidOrphanDetails(Collection $details): int
    {
        $total = 0;
        foreach ($details as $detail) {
            if (self::isOrphanPaidDetail($detail)) {
                $total += (int) (self::resolveDetailPricing($detail)['subtotal'] ?? 0);
            }
        }

        return $total;
    }

    /**
     * Menautkan rincian historis belum lunas tanpa `id_billing` (`id_billing = null`)
     * milik kunjungan ke header `trx_billing` aktif tanpa mengubah rincian orphan yang sudah Lunas.
     *
     * @param  Collection<int, BillingDetail>  $activeDetails
     * @return list<int>
     */
    public function attachBillableOrphanDetails(Visit $visit, Billing $billing, Collection $activeDetails): array
    {
        $orphanIds = $activeDetails
            ->filter(static fn (BillingDetail $detail): bool => $detail->id_billing === null
                && (int) $detail->id_visit === (int) $visit->id
                && ! self::isOrphanPaidDetail($detail))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        if ($orphanIds !== []) {
            BillingDetail::query()
                ->whereIn('id', $orphanIds)
                ->whereNull('id_billing')
                ->update(['id_billing' => $billing->id]);

            foreach ($activeDetails as $activeDetail) {
                if (in_array((int) $activeDetail->id, $orphanIds, true)) {
                    $activeDetail->id_billing = $billing->id;
                }
            }
        }

        return $orphanIds;
    }

    /** @return Builder<BillingItemLink> */
    public function ambiguousLegacyCancellationLinksQuery(Visit $visit): Builder
    {
        return BillingItemLink::query()
            ->where('id_visit', $visit->id)
            ->where('excluded_from_bill', true)
            ->whereNull('exclusion_scope')
            ->where('source_table', '!=', 'manual_charge')
            ->whereNotExists(static function ($sub): void {
                $sub->selectRaw('1')
                    ->from('billing_audit_logs as bal')
                    ->whereColumn('bal.id_visit', 'billing_item_links.id_visit')
                    ->where('bal.action', 'cancel_item')
                    ->whereColumn('bal.entity_id', 'billing_item_links.id_billing_detail');
            });
    }

    /** @return list<array<string, mixed>> */
    public function collectAmbiguousCancellationItems(Visit $visit, ?BillingVisitState $visitState): array
    {
        if (! $this->hasAmbiguousLegacyCancellationExclusions($visit, $visitState)) {
            return [];
        }

        $links = $this->ambiguousLegacyCancellationLinksQuery($visit)
            ->orderBy('id')
            ->get();

        if ($links->isEmpty()) {
            return [];
        }

        $detailIds = $links->pluck('id_billing_detail')
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        /** @var Collection<int, BillingDetail> $detailsById */
        $detailsById = $detailIds !== []
            ? BillingDetail::query()->withDeleted()->whereIn('id', $detailIds)->get()->keyBy('id')
            : collect();

        return $links->map(static function (BillingItemLink $link) use ($detailsById): array {
            $detail = $detailsById->get((int) $link->id_billing_detail);
            $pricing = $detail instanceof BillingDetail ? self::resolveDetailPricing($detail) : ['subtotal' => 0];

            return [
                'link_id' => (int) $link->id,
                'billing_id' => (int) $link->id_billing,
                'detail_id' => (int) $link->id_billing_detail,
                'source_table' => (string) $link->source_table,
                'source_id' => $link->source_id !== null ? (int) $link->source_id : null,
                'code' => $detail instanceof BillingDetail ? (string) ($detail->kode ?? '') : '',
                'name' => $detail instanceof BillingDetail ? (string) ($detail->nama ?? 'Komponen Klinis') : 'Komponen Klinis',
                'subtotal' => (int) ($pricing['subtotal'] ?? 0),
                'reason' => $link->charge_reason,
            ];
        })->values()->all();
    }

    public function hasAmbiguousLegacyCancellationExclusions(Visit $visit, ?BillingVisitState $visitState): bool
    {
        if (! $visitState instanceof BillingVisitState || $visitState->bill_status !== BillingVisitState::STATUS_CANCELLED) {
            return false;
        }

        $hasActiveBilling = ($visit->relationLoaded('billings') ? $visit->billings : collect())
            ->contains(static fn (Billing $b): bool => $b->isActive() && (int) $b->id_visit === (int) $visit->id);
        if ($hasActiveBilling) {
            return false;
        }

        $latestCancelAudit = BillingAuditLog::query()
            ->where('id_visit', $visit->id)
            ->where('action', 'cancel_bill')
            ->orderByDesc('id')
            ->first();

        $afterValues = $latestCancelAudit instanceof BillingAuditLog && is_array($latestCancelAudit->after_values)
            ? $latestCancelAudit->after_values
            : null;

        if ($afterValues !== null && array_key_exists('cancelled_bill_link_ids', $afterValues)) {
            return false;
        }

        $hasBillScopedExclusions = BillingItemLink::query()
            ->where('id_visit', $visit->id)
            ->where('excluded_from_bill', true)
            ->where('exclusion_scope', BillingItemLink::EXCLUSION_BILL)
            ->exists();

        if ($hasBillScopedExclusions) {
            return false;
        }

        return $this->ambiguousLegacyCancellationLinksQuery($visit)->exists();
    }

    public function clearCancellationExclusions(Visit $visit, BillingVisitState $state): void
    {
        $cancelLinkQuery = BillingItemLink::query()
            ->where('id_visit', $visit->id)
            ->where('excluded_from_bill', true);

        $latestCancelAudit = BillingAuditLog::query()
            ->where('id_visit', $visit->id)
            ->where('action', 'cancel_bill')
            ->orderByDesc('id')
            ->first();

        $afterValues = $latestCancelAudit instanceof BillingAuditLog && is_array($latestCancelAudit->after_values)
            ? $latestCancelAudit->after_values
            : null;

        if ($afterValues !== null && array_key_exists('cancelled_bill_link_ids', $afterValues)) {
            $recordedLinkIds = array_values(array_unique(array_filter(
                array_map(static fn (mixed $id): int => (int) $id, (array) $afterValues['cancelled_bill_link_ids']),
                static fn (int $id): bool => $id > 0,
            )));

            $cancelLinkQuery->where(static function ($query) use ($recordedLinkIds): void {
                $query->where('exclusion_scope', BillingItemLink::EXCLUSION_BILL);
                if ($recordedLinkIds !== []) {
                    $query->orWhereIn('id', $recordedLinkIds);
                }
            });
        } else {
            // Fail-closed: tanpa daftar ID audit pembatalan tagihan, hanya pulihkan tautan yang
            // memiliki penanda eksplisit exclusion_scope='bill' agar item lama yang pernah
            // dikeluarkan tidak pernah tertagih kembali akibat alasan/waktu yang sama.
            $cancelLinkQuery->where('exclusion_scope', BillingItemLink::EXCLUSION_BILL);
        }

        $cancelLinkQuery->delete();
        $visit->unsetRelation('billingItemLinks');
        $visit->load('billingItemLinks');
    }

    public function reopenVisitStateFromCancelled(
        BillingVisitState $state,
        Billing $billing,
        CarbonInterface $now,
    ): BillingVisitState {
        $state->bill_status = BillingVisitState::STATUS_OPEN;
        $state->id_billing = $billing->id;
        $state->confirmed_at = null;
        $state->confirmed_by = null;
        $state->cancelled_at = null;
        $state->cancelled_by = null;
        $state->cancellation_reason = null;
        $state->version = $state->version + 1;
        $state->updated_at = $now;
        $state->save();

        return $state;
    }
}
