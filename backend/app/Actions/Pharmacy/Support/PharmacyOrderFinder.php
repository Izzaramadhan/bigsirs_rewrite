<?php

namespace App\Actions\Pharmacy\Support;

use App\Actions\Examination\AllergyResolver;
use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use App\Models\User;
use App\Support\Pharmacy\PharmacyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Helper tunggal memuat order resep (`trx_resep`), status penguncian,
 * alergi pasien, harga satuan/racikan di server, dan relasi baca pemeriksaan Farmasi.
 */
final class PharmacyOrderFinder
{
    public const array USAGE_RULE_OPTIONS = [
        'Sebelum Makan',
        'Sesudah Makan',
        'Saat Makan',
        'Pagi Hari',
        'Malam Sebelum Tidur',
        'Pemakaian Luar',
    ];

    public function __construct(private readonly PharmacyAuthorizer $authorizer) {}

    /** @return array<int, string> */
    public static function detailRelations(): array
    {
        return [
            'examinationState',
            'senderDoctor:id,id_mpi,id_spesialisasi,status',
            'senderDoctor.person:id,nama',
            'senderDoctor.specialization:id,kode,nama_spesialisasi',
            'pharmacistEmployee:id,id_mpi,nip,id_jabatan,status',
            'pharmacistEmployee.person:id,nama',
            'pharmacistEmployee.position:id,kode,jabatan',
            'assistantPharmacistEmployee:id,id_mpi,nip,id_jabatan,status',
            'assistantPharmacistEmployee.person:id,nama',
            'assistantPharmacistEmployee.position:id,kode,jabatan',
            'dispensingStaffEmployee:id,id_mpi,nip,id_jabatan,status',
            'dispensingStaffEmployee.person:id,nama',
            'dispensingStaffEmployee.position:id,kode,jabatan',
            'visit:id,id_admisi,id_poliklinik,id_dokter,cek_farmasi,cek_billing,cek_lunas_visit,status_dilayani,status,deleted_at',
            'visit.polyclinic:id,kode,nama,jenis,status',
            'visit.queue:id,id_admisi,id_visit,no_antrian,status',
            'visit.clinicalExamination',
            'visit.billingVisitState',
            'visit.admission:id,id_pasien,id_jenis_asuransi,no_bpjs,waktu_admisi,created_at,status,deleted_at',
            'visit.admission.guarantor:id,jenis_asuransi,type',
            'visit.admission.patient:id,id_mpi,id_jenis_asuransi,no_bpjs,no_rm,alergi,ket_alergi,status,deleted_at',
            'visit.admission.patient.person:id,nama,gender,tempat_lahir,tgl_lahir,alamat,id_provinsi,id_kabupaten,id_kecamatan,id_kelurahan,alergi_obat,alergi_makanan,alergi_lainnya',
            'visit.admission.patient.person.village:id,nama',
            'visit.admission.patient.person.district:id,nama',
            'visit.admission.patient.person.regency:id,nama',
            'visit.admission.patient.person.province:id,nama',
            'details.compound',
            'details.stockLog:id,id_gudang,id_lgs_faktur_detail,qty,harga_jual,status',
            'details.stockLog.warehouse:id,kode,nama,status',
            'details.stockLog.invoiceDetail:id,id_obat,ed,batch,harga_beli,status',
            'details.stockLog.invoiceDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
            'details.stockLog.invoiceDetail.medicine.unit:id,nama',
        ];
    }

    public function findActiveOrderOrFail(int $orderId, bool $lock = false): PrescriptionOrder
    {
        $query = PrescriptionOrder::query()
            ->where('status', 1)
            ->whereKey($orderId)
            ->whereHas('visit', static function (Builder $visitQuery): void {
                $visitQuery->where('status', 1)
                    ->where('id_admisi', '>', 0)
                    ->whereHas('admission', static function (Builder $admQuery): void {
                        $admQuery->where('status', ActiveFlag::Active->value);
                    });
            });

        if ($lock) {
            $query->lockForUpdate();
        }

        $order = $query->first();

        if (! $order instanceof PrescriptionOrder) {
            throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$orderId]);
        }

        return $order;
    }

    /**
     * @return array{
     *     status_code: string,
     *     is_read_only: bool,
     *     can_edit: bool,
     *     can_write: bool,
     *     can_complete: bool,
     *     can_edit_doctor: bool,
     *     edit_block_reason: string|null,
     *     billing_locked: bool,
     *     has_integration: bool
     * }
     */
    public function evaluateAccess(PrescriptionOrder $order, ?User $actor): array
    {
        $rawCode = strtolower(trim((string) ($order->status_resep ?? '')));
        $isKnownEditableStatus = in_array($rawCode, ['order', 'proses', 'menunggu_bayar'], true);
        $isCompletedStatus = $rawCode === 'selesai';
        $isDelivered = strtolower(trim((string) ($order->penyerahan_obat ?? 'Belum'))) === 'sudah';

        $hasIntegration = trim((string) ($order->ihs_id ?? '')) !== ''
            || ($order->relationLoaded('details') && $order->details->contains(
                static fn (PrescriptionOrderItem $d): bool => (int) $d->status === 1 && trim((string) ($d->ihs_id ?? '')) !== '',
            ));

        $visit = $order->visit;
        $billingState = $visit instanceof Visit && $visit->relationLoaded('billingVisitState')
            ? $visit->billingVisitState
            : ($visit instanceof Visit ? BillingVisitState::query()->where('id_visit', $visit->id)->first() : null);

        $isConfirmedBill = $billingState instanceof BillingVisitState
            && $billingState->bill_status === BillingVisitState::STATUS_CONFIRMED;

        $isVisitPaid = $visit instanceof Visit && strtolower(trim((string) ($visit->cek_lunas_visit ?? ''))) === 'sudah bayar';

        $hasPaidBillingHeader = $visit instanceof Visit && Billing::query()
            ->where('id_visit', $visit->id)
            ->where('status', ActiveFlag::Active->value)
            ->whereRaw("LOWER(status_lunas) = 'sudah bayar'")
            ->exists();

        $hasOrderBillingDetail = BillingDetail::query()
            ->where('id_trx_resep', $order->id)
            ->where('status', 1)
            ->exists();

        $billingLocked = $isConfirmedBill || $isVisitPaid || $hasPaidBillingHeader || $hasOrderBillingDetail;
        $canWriteRole = $this->authorizer->canWrite($actor);
        $canEditDoctor = $order->dokter_pengirim === null || (int) $order->dokter_pengirim <= 0;

        $blockReason = null;
        if ($isCompletedStatus) {
            $blockReason = 'Order resep sudah berstatus Selesai dan ditampilkan dalam mode baca saja.';
        } elseif (! $isKnownEditableStatus) {
            $blockReason = 'Status resep tidak dikenal sehingga perubahan dinonaktifkan untuk menjaga konsistensi data.';
        } elseif ($isDelivered) {
            $blockReason = 'Obat pada resep ini sudah diserahkan sehingga data pemeriksaan dikunci.';
        } elseif ($hasIntegration) {
            $blockReason = 'Resep sudah terhubung ke integrasi eksternal (IHS) dan tidak dapat diubah.';
        } elseif ($billingLocked) {
            $blockReason = 'Resep atau tagihan kunjungan ini sudah masuk ke rincian/konfirmasi Billing dan tidak dapat diubah.';
        } elseif (! $canWriteRole) {
            $blockReason = 'Akun Anda hanya memiliki akses baca dan tidak berwenang mengubah atau menyelesaikan pemeriksaan Farmasi.';
        }

        $canEdit = $blockReason === null;

        return [
            'status_code' => $rawCode,
            'is_read_only' => $isCompletedStatus || ! $canEdit,
            'can_edit' => $canEdit,
            'can_write' => $canWriteRole,
            'can_complete' => $canEdit,
            'can_edit_doctor' => $canEdit && $canEditDoctor,
            'edit_block_reason' => $blockReason,
            'billing_locked' => $billingLocked,
            'has_integration' => $hasIntegration,
        ];
    }

    /**
     * Evaluasi kelayakan penyerahan obat (`POST /dispense`) secara terpisah dari izin edit pemeriksaan
     * (resep berstatus Selesai tidak dapat diedit itemnya, namun memenuhi syarat untuk diserahkan).
     *
     * @return array{
     *     status_code: string,
     *     dispensing_status_code: string,
     *     already_dispensed: bool,
     *     can_dispense: bool,
     *     can_write: bool,
     *     has_deliverable_items: bool,
     *     blocked_reason: string|null
     * }
     */
    public function evaluateDispensingAccess(PrescriptionOrder $order, ?User $actor): array
    {
        $rawStatus = strtolower(trim((string) ($order->status_resep ?? '')));
        $rawDispensing = strtolower(trim((string) ($order->penyerahan_obat ?? '')));
        $canWriteRole = $this->authorizer->canWrite($actor);

        $isKnownStatus = in_array($rawStatus, ['order', 'proses', 'menunggu_bayar', 'selesai'], true);
        $isCompleted = $rawStatus === 'selesai';
        $isAlreadyDispensed = $rawDispensing === 'sudah';
        $isPendingDispensing = $rawDispensing === 'belum';

        $activeDetails = $order->relationLoaded('details')
            ? $order->details->where('status', 1)
            : $order->details()->where('status', 1)->get();

        $hasDeliverableItems = $activeDetails->contains(static function (PrescriptionOrderItem $detail): bool {
            if ($detail->approve !== null && (int) $detail->approve === 0) {
                return false;
            }
            $effectiveQty = (string) ($detail->cek_farmasi ?? '0') === '1'
                ? (int) ($detail->jml_item_farmasi ?? 0)
                : (int) ($detail->jml_item ?? 0);

            return $effectiveQty > 0;
        });

        $blockedReason = null;
        if ($isAlreadyDispensed) {
            $blockedReason = 'Penyerahan obat sudah tercatat.';
        } elseif (! $isPendingDispensing) {
            $blockedReason = 'Status penyerahan obat pada data ini tidak dikenal sehingga penyerahan dinonaktifkan.';
        } elseif (! $isKnownStatus) {
            $blockedReason = 'Status resep tidak dikenal sehingga penyerahan obat tidak dapat dilakukan.';
        } elseif (! $isCompleted) {
            $statusLabel = PharmacyStatus::prescriptionLabel($rawStatus);
            $blockedReason = "Penyerahan obat hanya dapat dilakukan apabila status resep sudah Selesai (status saat ini: {$statusLabel}).";
        } elseif (! $hasDeliverableItems) {
            $blockedReason = 'Resep tidak memiliki item obat aktif untuk diserahkan.';
        } elseif (! $canWriteRole) {
            $blockedReason = 'Akun Anda hanya memiliki akses baca dan tidak berwenang mencatat penyerahan obat.';
        }

        return [
            'status_code' => $rawStatus,
            'dispensing_status_code' => $rawDispensing,
            'already_dispensed' => $isAlreadyDispensed,
            'can_dispense' => $blockedReason === null,
            'can_write' => $canWriteRole,
            'has_deliverable_items' => $hasDeliverableItems,
            'blocked_reason' => $blockedReason,
        ];
    }

    /** @return array{unit_price: int|null, has_valid_price: bool} */
    public static function resolveUnitPrice(?StockLog $stockLog): array
    {
        $medicine = $stockLog?->invoiceDetail?->medicine;
        $rawPrice = $stockLog?->harga_jual;
        if (($rawPrice === null || $rawPrice <= 0) && $medicine?->harga_jual !== null && $medicine->harga_jual >= 0) {
            $rawPrice = (float) $medicine->harga_jual;
        }
        $hasValidPrice = $rawPrice !== null && $rawPrice >= 0;

        return [
            'unit_price' => $hasValidPrice ? (int) round((float) $rawPrice) : null,
            'has_valid_price' => $hasValidPrice,
        ];
    }

    /** @return array{status: 'recorded'|'none'|'unknown', text: string} */
    public static function resolveAllergyPanel(?Visit $visit): array
    {
        $clinical = $visit?->clinicalExamination;
        $patient = $visit?->admission?->patient;
        $person = $patient?->person;

        $resolved = AllergyResolver::resolve($clinical, $patient, $person);
        if ($resolved['has_allergy']) {
            return [
                'status' => 'recorded',
                'text' => $resolved['note'],
            ];
        }

        $patientFlag = $patient instanceof Patient ? strtolower(trim((string) ($patient->alergi ?? ''))) : '';
        $visitFlag = $clinical !== null ? strtolower(trim((string) ($clinical->riwayat_alergi_obat_makanan ?? ''))) : '';

        if ($patientFlag === 'tidak' || $visitFlag === 'tidak') {
            return [
                'status' => 'none',
                'text' => 'TIDAK ADA',
            ];
        }

        return [
            'status' => 'unknown',
            'text' => '',
        ];
    }

    public static function formatFullAddress(?MasterPersonIndex $person): ?string
    {
        if (! $person instanceof MasterPersonIndex) {
            return null;
        }

        $parts = array_filter([
            trim((string) ($person->alamat ?? '')),
            $person->relationLoaded('village') && $person->village !== null ? trim((string) $person->village->nama) : '',
            $person->relationLoaded('district') && $person->district !== null ? trim((string) $person->district->nama) : '',
            $person->relationLoaded('regency') && $person->regency !== null ? trim((string) $person->regency->nama) : '',
            $person->relationLoaded('province') && $person->province !== null ? trim((string) $person->province->nama) : '',
        ], static fn (string $part): bool => $part !== '' && $part !== '-');

        return $parts !== [] ? implode(', ', $parts) : null;
    }

    public static function resolveSepNumber(int $visitId): ?string
    {
        if ($visitId <= 0 || ! Schema::hasTable('tbl_bpjs_sep')) {
            return null;
        }

        $noSep = DB::table('tbl_bpjs_sep')
            ->where('id_visit', $visitId)
            ->where('status', 1)
            ->where(static function ($q): void {
                $q->whereNull('deleted_at')
                    ->orWhere('deleted_at', '0000-00-00 00:00:00');
            })
            ->orderByDesc('id')
            ->value('no_sep');

        $clean = trim((string) ($noSep ?? ''));

        return $clean !== '' ? $clean : null;
    }

    public static function statusLabel(?string $rawStatus): string
    {
        return PharmacyStatus::prescriptionLabel($rawStatus);
    }

    public static function hasDetailBillingReference(int $orderId, int $detailId, ?int $compoundId): bool
    {
        return BillingDetail::query()
            ->where('id_trx_resep', $orderId)
            ->where('status', 1)
            ->where(static function (Builder $query) use ($detailId, $compoundId): void {
                $query->where('ref_id', $detailId);
                if ($compoundId !== null && $compoundId > 0) {
                    $query->orWhere('ref_id', $compoundId);
                }
            })
            ->exists();
    }
}
