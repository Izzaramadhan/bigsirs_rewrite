<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\ConcurrencyConflictException;
use App\Http\Resources\Pharmacy\PharmacyDispensingResource;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Position;
use App\Models\Pharmacy\PharmacyExaminationState;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat penyerahan obat (`trx_resep.penyerahan_obat = 'Sudah'`) secara atomik.
 *
 * Hanya mencatat penyerahan (tidak mengubah `status_resep`, apoteker/asisten pemeriksa,
 * daftar obat, harga, maupun memotong stok sebelum kebijakan mutasi stok/tagihan dikonfirmasi).
 */
final class DispensePharmacyOrder
{
    public function __construct(
        private readonly PharmacyOrderFinder $finder,
        private readonly PharmacyAuthorizer $authorizer,
        private readonly GetPharmacyDispensing $getter,
    ) {}

    /**
     * @param  array{staff_id: int, idempotency_key: string, expected_version: int|null}  $payload
     * @return array<string, mixed>
     */
    public function handle(int $orderId, array $payload, User $actor): array
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_WRITE);

        $staffId = (int) $payload['staff_id'];
        $idempotencyKey = trim($payload['idempotency_key']);
        $expectedVersion = $payload['expected_version'] !== null ? (int) $payload['expected_version'] : null;

        $idempotentReplay = DB::transaction(function () use ($orderId, $staffId, $idempotencyKey, $expectedVersion, $actor): bool {
            $orderMeta = PrescriptionOrder::query()
                ->where('status', 1)
                ->whereKey($orderId)
                ->first(['id', 'id_visit']);

            if (! $orderMeta instanceof PrescriptionOrder) {
                throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$orderId]);
            }

            // 1. Kunci Visit lebih dulu selaras SavePharmacyExamination untuk mencegah deadlock.
            $visit = Visit::query()
                ->whereKey($orderMeta->id_visit)
                ->where('status', 1)
                ->where('id_admisi', '>', 0)
                ->whereHas('admission', static function (Builder $admQuery): void {
                    $admQuery->where('status', ActiveFlag::Active->value);
                })
                ->lockForUpdate()
                ->first();

            if (! $visit instanceof Visit) {
                throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$orderId]);
            }

            // 2. Kunci order resep utama beserta item aktifnya.
            $order = PrescriptionOrder::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof PrescriptionOrder) {
                throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$orderId]);
            }

            $activeDetails = PrescriptionOrderItem::query()
                ->where('id_resep', $order->id)
                ->where('status', 1)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $order->setRelation('visit', $visit);
            $order->setRelation('details', $activeDetails);

            // 3. Kunci status versi Farmasi & periksa kunci idempotensi sebelum perubahan apa pun.
            $now = now('Asia/Jakarta');
            $state = $this->lockOrCreateExamState($order->id, $now);

            $idemScope = 'pharmacy_dispense:'.$order->id;
            if ($idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', $idemScope)
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $storedPayload = $existingKey->response_payload ?? [];
                    $storedStaffId = (int) ($storedPayload['staff_id'] ?? 0);

                    if ($storedStaffId === $staffId) {
                        return true;
                    }

                    throw new ConcurrencyConflictException(
                        'Kunci idempotensi sudah dipakai untuk pencatatan penyerahan dengan data petugas berbeda.',
                        (int) $state->version,
                        $this->buildLatestConflictSnapshot($order, $state, $visit, $actor),
                    );
                }
            }

            // 4. Kunci entitas Billing terkait agar konsisten dengan pembacaan label Billing.
            BillingVisitState::query()->where('id_visit', $visit->id)->lockForUpdate()->first();
            Billing::query()->where('id_visit', $visit->id)->where('status', ActiveFlag::Active->value)->lockForUpdate()->get();
            BillingDetail::query()->where('id_trx_resep', $order->id)->where('status', 1)->lockForUpdate()->get();

            // 5. Evaluasi kelayakan penyerahan pada baris terkunci (tangani 409 lebih dulu jika sudah Sudah).
            $access = $this->finder->evaluateDispensingAccess($order, $actor);

            if ($access['already_dispensed']) {
                throw new ConcurrencyConflictException(
                    'Penyerahan obat untuk order ini sudah tercatat oleh petugas lain.',
                    (int) $state->version,
                    $this->buildLatestConflictSnapshot($order, $state, $visit, $actor, $access),
                );
            }

            if ($expectedVersion !== null && (int) $state->version !== $expectedVersion) {
                throw new ConcurrencyConflictException(
                    'Data resep telah diperbarui oleh petugas lain. Muat ulang status terbaru sebelum menyerahkan obat.',
                    (int) $state->version,
                    $this->buildLatestConflictSnapshot($order, $state, $visit, $actor, $access),
                );
            }

            if (! $access['can_dispense']) {
                throw new BusinessRuleException($access['blocked_reason'] ?? 'Order resep belum memenuhi syarat penyerahan obat.');
            }

            // 6. Kunci dan verifikasi pegawai Petugas Penyerahan Obat secara langsung saat transaksi berjalan.
            $staff = Employee::query()
                ->with('position:id,kode,jabatan,status')
                ->whereKey($staffId)
                ->where('status', ActiveFlag::Active->value)
                ->lockForUpdate()
                ->first();

            if (! $staff instanceof Employee || ! $staff->position instanceof Position || ! PharmacyAuthorizer::isDispensingStaffPosition($staff->position)) {
                throw ValidationException::withMessages([
                    'staff_id' => ['Petugas penyerahan obat tidak valid, sudah nonaktif, atau tidak memiliki jabatan kefarmasian.'],
                ]);
            }

            // 7. Simpan penyerahan atomik tanpa mengubah status_resep, apoteker/asisten, item, harga, atau pembayaran.
            $order->penyerahan_obat = 'Sudah';
            $order->petugas_penyerahan_obat = $staff->id;
            $order->save();

            $state->version = (int) $state->version + 1;
            $state->dispensed_at = $now;
            $state->dispensed_by = $actor->id;
            $state->updated_at = $now;
            $state->save();

            if ($idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => $idemScope,
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => [
                        'order_id' => $order->id,
                        'staff_id' => $staff->id,
                        'version' => (int) $state->version,
                    ],
                    'id_user' => $actor->id,
                ]);
            }

            return false;
        });

        return $this->getter->handle($orderId, $actor, $idempotentReplay);
    }

    /**
     * @param  array<string, mixed>|null  $access
     * @return array<string, mixed>
     */
    private function buildLatestConflictSnapshot(
        PrescriptionOrder $order,
        PharmacyExaminationState $state,
        Visit $visit,
        User $actor,
        ?array $access = null,
    ): array {
        $visit->loadMissing([
            'admission:id,id_pasien,status,deleted_at',
            'admission.patient:id,id_mpi,no_rm,status,deleted_at',
            'admission.patient.person:id,nama',
        ]);
        $order->loadMissing([
            'dispensingStaffEmployee:id,id_mpi,nip,id_jabatan,status',
            'dispensingStaffEmployee.person:id,nama',
            'dispensingStaffEmployee.position:id,kode,jabatan',
        ]);
        $order->setRelation('visit', $visit);
        $order->setRelation('examinationState', $state);

        $resolvedAccess = $access ?? $this->finder->evaluateDispensingAccess($order, $actor);

        return (new PharmacyDispensingResource([
            'order' => $order,
            'access' => $resolvedAccess,
            'idempotent_replay' => false,
        ]))->toArray(new Request);
    }

    private function lockOrCreateExamState(int $orderId, mixed $now): PharmacyExaminationState
    {
        $state = PharmacyExaminationState::query()
            ->where('id_resep', $orderId)
            ->lockForUpdate()
            ->first();

        if ($state instanceof PharmacyExaminationState) {
            return $state;
        }

        try {
            PharmacyExaminationState::query()->insert([
                'id_resep' => $orderId,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException) {
            // Sisipan bersamaan oleh sesi lain akan ditangkap melalui lockForUpdate berikutnya.
        }

        /** @var PharmacyExaminationState $locked */
        $locked = PharmacyExaminationState::query()
            ->where('id_resep', $orderId)
            ->lockForUpdate()
            ->firstOrFail();

        return $locked;
    }
}
