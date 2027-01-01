<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\ConcurrencyConflictException;
use App\Models\Admission\Visit;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingVisitState;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicineUnit;
use App\Models\Pharmacy\PharmacyExaminationState;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan draf pemeriksaan Farmasi (`PUT`) dan menyelesaikan pemeriksaan (`POST`)
 * secara atomik dalam satu transaksi database.
 *
 * Seluruh penguncian mengikuti urutan Visit -> PrescriptionOrder -> Detail/Compound -> StockLog
 * agar selaras dengan SavePrescriptionOrder, DeletePrescriptionOrder, dan modul Billing.
 */
final class SavePharmacyExamination
{
    public function __construct(
        private readonly PharmacyOrderFinder $finder,
        private readonly PharmacyAuthorizer $authorizer,
        private readonly GetPharmacyExamination $getter,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(int $orderId, array $payload, User $actor, bool $complete = false): array
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_WRITE);

        $idempotentReplay = DB::transaction(function () use ($orderId, $payload, $actor, $complete): bool {
            $orderMeta = PrescriptionOrder::query()
                ->where('status', 1)
                ->whereKey($orderId)
                ->first(['id', 'id_visit']);

            if (! $orderMeta instanceof PrescriptionOrder) {
                throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$orderId]);
            }

            // 1. Kunci Visit lebih dulu untuk mencegah deadlock terhadap alur dokter/admisi/billing.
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

            // 2. Kunci order resep utama & detail/racikan aktifnya.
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
                ->lockForUpdate()
                ->get();

            $existingCompoundIds = $activeDetails
                ->pluck('id_racikan')
                ->filter(static fn (mixed $cid): bool => is_numeric($cid) && (int) $cid > 0)
                ->map(static fn (mixed $cid): int => (int) $cid)
                ->unique()
                ->values()
                ->all();

            /** @var Collection<int, PrescriptionCompound> $activeCompoundsById */
            $activeCompoundsById = $existingCompoundIds !== []
                ? PrescriptionCompound::query()
                    ->whereIn('id', $existingCompoundIds)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id')
                : collect();

            $order->setRelation('visit', $visit);
            $order->setRelation('details', $activeDetails);

            // 3. Kunci status versi pemeriksaan & periksa kunci idempotensi.
            $now = now('Asia/Jakarta');
            $state = $this->lockOrCreateExamState($order->id, $now);

            $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
            $idemScope = ($complete ? 'pharmacy_complete:' : 'pharmacy_save:').$order->id;
            if ($idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', $idemScope)
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    return true;
                }
            }

            $expectedVersion = $payload['expected_version'] !== null ? (int) $payload['expected_version'] : null;
            if ($expectedVersion !== null && (int) $state->version !== $expectedVersion) {
                throw new ConcurrencyConflictException(
                    'Data pemeriksaan resep telah diperbarui oleh petugas lain sejak halaman ini dibuka. Muat ulang data terbaru sebelum menyimpan.',
                    (int) $state->version,
                );
            }

            // 4. Kunci status tagihan kunjungan dan periksa seluruh pembatas edit.
            BillingVisitState::query()->where('id_visit', $visit->id)->lockForUpdate()->first();
            Billing::query()->where('id_visit', $visit->id)->where('status', ActiveFlag::Active->value)->lockForUpdate()->get();
            BillingDetail::query()->where('id_trx_resep', $order->id)->where('status', 1)->lockForUpdate()->get();

            $access = $this->finder->evaluateAccess($order, $actor);
            if (! $access['can_edit']) {
                throw new BusinessRuleException($access['edit_block_reason'] ?? 'Order resep tidak dapat diubah.');
            }

            // 5. Validasi dokter pengirim, apoteker, dan asisten apoteker.
            $resolvedDoctorId = $this->resolveDoctorId($order, $payload['doctor_id'] ?? null);
            $this->validateStaff((int) $payload['pharmacist_id'], $payload['assistant_pharmacist_id'] ?? null);

            // 6. Validasi kepemilikan ID item/racikan & aturan kelengkapan Selesai.
            $itemsPayload = (array) ($payload['items'] ?? []);
            $compoundsPayload = (array) ($payload['compounds'] ?? []);

            $existingSingleById = $activeDetails
                ->filter(static fn (PrescriptionOrderItem $d): bool => $d->id_racikan === null || (int) $d->id_racikan <= 0)
                ->keyBy('id');
            $existingIngredientById = $activeDetails
                ->filter(static fn (PrescriptionOrderItem $d): bool => $d->id_racikan !== null && (int) $d->id_racikan > 0)
                ->keyBy('id');

            $this->validateOwnershipAndCompleteness(
                order: $order,
                itemsPayload: $itemsPayload,
                compoundsPayload: $compoundsPayload,
                existingSingleById: $existingSingleById,
                activeCompoundsById: $activeCompoundsById,
                existingIngredientById: $existingIngredientById,
                complete: $complete,
            );

            // 7. Kunci seluruh StockLog terkait dalam urutan ID menaik & validasi kelayakan stok/kedaluwarsa.
            $stockLogsById = $this->lockAndValidateStockLogs(
                itemsPayload: $itemsPayload,
                compoundsPayload: $compoundsPayload,
                existingSingleById: $existingSingleById,
                existingIngredientById: $existingIngredientById,
                todayDate: $now->format('Y-m-d'),
                complete: $complete,
            );

            // 8. Sinkronkan item satuan, racikan, bahan, dan pertahankan ID & jml_item dokter asli.
            $this->syncItems(
                order: $order,
                itemsPayload: $itemsPayload,
                existingSingleById: $existingSingleById,
                stockLogsById: $stockLogsById,
                now: $now,
            );

            $this->syncCompounds(
                order: $order,
                compoundsPayload: $compoundsPayload,
                activeCompoundsById: $activeCompoundsById,
                existingIngredientById: $existingIngredientById,
                stockLogsById: $stockLogsById,
                now: $now,
            );

            // 9. Perbarui header order tanpa mengubah penyerahan_obat atau petugas_penyerahan_obat.
            $currentStatus = strtolower(trim((string) ($order->status_resep ?? 'order')));
            $nextStatus = $complete
                ? 'selesai'
                : ($currentStatus === 'menunggu_bayar' ? 'menunggu_bayar' : 'proses');

            $order->dokter_pengirim = $resolvedDoctorId;
            $order->apoteker = (int) $payload['pharmacist_id'];
            $order->asisten_apoteker = $payload['assistant_pharmacist_id'] !== null
                ? (int) $payload['assistant_pharmacist_id']
                : null;
            $order->status_resep = $nextStatus;
            $order->save();

            // 10. Naikkan versi state & catat idempotensi.
            $state->version = (int) $state->version + 1;
            $state->last_saved_at = $now;
            $state->last_saved_by = $actor->id;
            if ($complete) {
                $state->completed_at = $now;
                $state->completed_by = $actor->id;
            }
            $state->updated_at = $now;
            $state->save();

            if ($idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => $idemScope,
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => [
                        'order_id' => $order->id,
                        'version' => (int) $state->version,
                        'status_resep' => $nextStatus,
                    ],
                    'id_user' => $actor->id,
                ]);
            }

            return false;
        });

        $result = $this->getter->handle($orderId, $actor);
        $result['idempotent_replay'] = $idempotentReplay;

        return $result;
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
            PharmacyExaminationState::create([
                'id_resep' => $orderId,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException) {
            // Persaingan inisialisasi bersamaan; baca kembali dengan kunci baris.
        }

        /** @var PharmacyExaminationState $locked */
        $locked = PharmacyExaminationState::query()
            ->where('id_resep', $orderId)
            ->lockForUpdate()
            ->firstOrFail();

        return $locked;
    }

    private function resolveDoctorId(PrescriptionOrder $order, ?int $requestedDoctorId): int
    {
        $existingDoctorId = $order->dokter_pengirim !== null ? (int) $order->dokter_pengirim : 0;
        if ($existingDoctorId > 0) {
            if ($requestedDoctorId !== null && $requestedDoctorId !== $existingDoctorId) {
                throw ValidationException::withMessages([
                    'doctor_id' => ['Dokter pengirim asli pada order resep tidak dapat diganti oleh petugas farmasi.'],
                ]);
            }

            return $existingDoctorId;
        }

        if ($requestedDoctorId === null || $requestedDoctorId <= 0) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Dokter pengirim wajib dipilih untuk order tanpa dokter asal.'],
            ]);
        }

        $doctorExists = Doctor::query()
            ->whereKey($requestedDoctorId)
            ->where('status', ActiveFlag::Active->value)
            ->exists();

        if (! $doctorExists) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Dokter pengirim yang dipilih tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        return $requestedDoctorId;
    }

    private function validateStaff(int $pharmacistId, ?int $assistantId): void
    {
        $pharmacist = Employee::query()
            ->with('position:id,kode,jabatan,status')
            ->whereKey($pharmacistId)
            ->where('status', ActiveFlag::Active->value)
            ->first();

        if (! $pharmacist instanceof Employee || ! PharmacyAuthorizer::isPharmacistPosition($pharmacist->position)) {
            throw ValidationException::withMessages([
                'pharmacist_id' => ['Pilih pegawai aktif dengan jabatan Apoteker yang valid.'],
            ]);
        }

        if ($assistantId !== null) {
            $assistant = Employee::query()
                ->with('position:id,kode,jabatan,status')
                ->whereKey($assistantId)
                ->where('status', ActiveFlag::Active->value)
                ->first();

            if (! $assistant instanceof Employee || ! PharmacyAuthorizer::isAssistantPharmacistPosition($assistant->position)) {
                throw ValidationException::withMessages([
                    'assistant_pharmacist_id' => ['Pilih pegawai aktif dengan jabatan Asisten Apoteker yang valid.'],
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsPayload
     * @param  array<int, array<string, mixed>>  $compoundsPayload
     * @param  Collection<int, PrescriptionOrderItem>  $existingSingleById
     * @param  Collection<int, PrescriptionCompound>  $activeCompoundsById
     * @param  Collection<int, PrescriptionOrderItem>  $existingIngredientById
     */
    private function validateOwnershipAndCompleteness(
        PrescriptionOrder $order,
        array $itemsPayload,
        array $compoundsPayload,
        Collection $existingSingleById,
        Collection $activeCompoundsById,
        Collection $existingIngredientById,
        bool $complete,
    ): void {
        if ($complete && $itemsPayload === [] && $compoundsPayload === []) {
            throw ValidationException::withMessages([
                'items' => ['Tambahkan minimal 1 obat satuan atau racikan sebelum menyelesaikan pemeriksaan.'],
            ]);
        }

        $seenSingleIds = [];
        foreach ($itemsPayload as $idx => $item) {
            $itemId = $item['id'];
            if ($itemId !== null) {
                if (isset($seenSingleIds[$itemId])) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.id" => ['ID item resep duplikat pada daftar permintaan.'],
                    ]);
                }
                if (! $existingSingleById->has($itemId)) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.id" => ['Item resep tidak ditemukan atau bukan milik order yang sedang diperiksa.'],
                    ]);
                }
                $seenSingleIds[$itemId] = true;
            }

            if ($complete) {
                if ((int) $item['qty'] <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.qty" => ['Jumlah obat harus lebih besar dari 0 sebelum pemeriksaan diselesaikan.'],
                    ]);
                }
                if (trim((string) $item['signa']) === '') {
                    throw ValidationException::withMessages([
                        "items.{$idx}.signa" => ['Signa obat wajib dipilih sebelum pemeriksaan diselesaikan.'],
                    ]);
                }
            }
        }

        foreach ($existingSingleById as $existingId => $existingDetail) {
            if (isset($seenSingleIds[$existingId])) {
                continue;
            }
            if (trim((string) ($existingDetail->ihs_id ?? '')) !== '') {
                throw new BusinessRuleException('Item resep yang sudah terintegrasi ke SatuSehat (IHS) tidak dapat dihapus.');
            }
            if (PharmacyOrderFinder::hasDetailBillingReference($order->id, (int) $existingDetail->id, null)) {
                throw new BusinessRuleException('Item resep yang sudah masuk ke rincian Billing tidak dapat dihapus.');
            }
        }

        $seenCompoundIds = [];
        $seenIngredientIds = [];
        foreach ($compoundsPayload as $cIdx => $compound) {
            $cmpId = $compound['id'];
            if ($cmpId !== null) {
                if (isset($seenCompoundIds[$cmpId])) {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.id" => ['ID racikan duplikat pada daftar permintaan.'],
                    ]);
                }
                if (! $activeCompoundsById->has($cmpId)) {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.id" => ['Racikan tidak ditemukan atau bukan milik order yang sedang diperiksa.'],
                    ]);
                }
                $seenCompoundIds[$cmpId] = true;
            }

            if ($complete) {
                if (trim((string) $compound['name']) === '') {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.name" => ['Nama racikan wajib diisi sebelum pemeriksaan diselesaikan.'],
                    ]);
                }
                if ((int) $compound['qty'] <= 0) {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.qty" => ['Jumlah hasil racikan harus lebih besar dari 0 sebelum Selesai.'],
                    ]);
                }
                if (trim((string) $compound['signa']) === '') {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.signa" => ['Signa racikan wajib dipilih sebelum Selesai.'],
                    ]);
                }
            }

            foreach ((array) $compound['ingredients'] as $iIdx => $ing) {
                $ingId = $ing['id'];
                if ($ingId !== null) {
                    if (isset($seenIngredientIds[$ingId])) {
                        throw ValidationException::withMessages([
                            "compounds.{$cIdx}.ingredients.{$iIdx}.id" => ['ID bahan racikan duplikat pada permintaan.'],
                        ]);
                    }
                    $existingIng = $existingIngredientById->get($ingId);
                    if (! $existingIng instanceof PrescriptionOrderItem || $cmpId === null || (int) $existingIng->id_racikan !== $cmpId) {
                        throw ValidationException::withMessages([
                            "compounds.{$cIdx}.ingredients.{$iIdx}.id" => ['Bahan racikan tidak ditemukan atau bukan milik racikan pada order ini.'],
                        ]);
                    }
                    $seenIngredientIds[$ingId] = true;
                }

                if ($complete && (int) $ing['qty'] <= 0) {
                    throw ValidationException::withMessages([
                        "compounds.{$cIdx}.ingredients.{$iIdx}.qty" => ['Jumlah bahan racikan harus lebih besar dari 0 sebelum Selesai.'],
                    ]);
                }
            }
        }

        foreach ($existingIngredientById as $ingId => $existingIng) {
            if (isset($seenIngredientIds[$ingId])) {
                continue;
            }
            if (trim((string) ($existingIng->ihs_id ?? '')) !== '') {
                throw new BusinessRuleException('Komposisi racikan yang sudah terintegrasi ke SatuSehat (IHS) tidak dapat dihapus.');
            }
            if (PharmacyOrderFinder::hasDetailBillingReference($order->id, (int) $existingIng->id, (int) $existingIng->id_racikan)) {
                throw new BusinessRuleException('Racikan yang sudah masuk ke rincian Billing tidak dapat dihapus.');
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsPayload
     * @param  array<int, array<string, mixed>>  $compoundsPayload
     * @param  Collection<int, PrescriptionOrderItem>  $existingSingleById
     * @param  Collection<int, PrescriptionOrderItem>  $existingIngredientById
     * @return Collection<int, StockLog>
     */
    private function lockAndValidateStockLogs(
        array $itemsPayload,
        array $compoundsPayload,
        Collection $existingSingleById,
        Collection $existingIngredientById,
        string $todayDate,
        bool $complete,
    ): Collection {
        $stockIds = [];
        $unitIds = [];

        foreach ($itemsPayload as $item) {
            $stockIds[] = (int) $item['stock_log_id'];
            if ($item['unit_id'] !== null) {
                $unitIds[] = (int) $item['unit_id'];
            }
        }
        foreach ($compoundsPayload as $compound) {
            foreach ((array) $compound['ingredients'] as $ing) {
                $stockIds[] = (int) $ing['stock_log_id'];
            }
        }

        $uniqueStockIds = array_values(array_unique(array_filter($stockIds, static fn (int $id): bool => $id > 0)));
        sort($uniqueStockIds);

        /** @var Collection<int, StockLog> $stockLogs */
        $stockLogs = $uniqueStockIds !== []
            ? StockLog::query()
                ->withDeleted()
                ->with([
                    'warehouse:id,kode,nama,status',
                    'invoiceDetail:id,id_obat,ed,batch,harga_beli,status',
                    'invoiceDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
                    'invoiceDetail.medicine.unit:id,nama',
                ])
                ->whereIn('id', $uniqueStockIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id')
            : collect();

        $uniqueUnitIds = array_values(array_unique(array_filter($unitIds, static fn (int $id): bool => $id > 0)));
        $validUnitIds = $uniqueUnitIds !== []
            ? MedicineUnit::query()->where('status', '1')->whereIn('id', $uniqueUnitIds)->pluck('id')->all()
            : [];
        $validUnitLookup = array_flip(array_map('intval', $validUnitIds));

        /** @var array<int, int> $aggregatedNeeded */
        $aggregatedNeeded = [];

        foreach ($itemsPayload as $idx => $item) {
            $stockLogId = (int) $item['stock_log_id'];
            $existing = $item['id'] !== null ? $existingSingleById->get((int) $item['id']) : null;
            $isRetainedSameLog = $existing instanceof PrescriptionOrderItem && (int) $existing->id_lgs_log_stok === $stockLogId;

            if ($item['unit_id'] !== null) {
                $uid = (int) $item['unit_id'];
                $sameUnit = $existing instanceof PrescriptionOrderItem && (int) ($existing->id_satuan ?? 0) === $uid;
                if (! $sameUnit && ! isset($validUnitLookup[$uid])) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.unit_id" => ['Satuan obat tidak ditemukan atau sudah tidak aktif.'],
                    ]);
                }
            }

            $stockLog = $this->validateSingleStockReference(
                stockLog: $stockLogs->get($stockLogId),
                errorField: "items.{$idx}.stock_log_id",
                todayDate: $todayDate,
                mustBeActiveAndUnexpired: ! $isRetainedSameLog || ($complete && (int) $item['qty'] > 0),
            );

            $qty = (int) $item['qty'];
            if ($qty > 0) {
                $aggregatedNeeded[$stockLog->id] = ($aggregatedNeeded[$stockLog->id] ?? 0) + $qty;
            }
        }

        foreach ($compoundsPayload as $cIdx => $compound) {
            foreach ((array) $compound['ingredients'] as $iIdx => $ing) {
                $stockLogId = (int) $ing['stock_log_id'];
                $existing = $ing['id'] !== null ? $existingIngredientById->get((int) $ing['id']) : null;
                $isRetainedSameLog = $existing instanceof PrescriptionOrderItem && (int) $existing->id_lgs_log_stok === $stockLogId;

                $stockLog = $this->validateSingleStockReference(
                    stockLog: $stockLogs->get($stockLogId),
                    errorField: "compounds.{$cIdx}.ingredients.{$iIdx}.stock_log_id",
                    todayDate: $todayDate,
                    mustBeActiveAndUnexpired: ! $isRetainedSameLog || ($complete && (int) $ing['qty'] > 0),
                );

                $qty = (int) $ing['qty'];
                if ($qty > 0) {
                    $aggregatedNeeded[$stockLog->id] = ($aggregatedNeeded[$stockLog->id] ?? 0) + $qty;
                }
            }
        }

        foreach ($aggregatedNeeded as $stockLogId => $neededQty) {
            /** @var StockLog $log */
            $log = $stockLogs->get($stockLogId);
            $available = (int) $log->qty;
            if ($available < $neededQty) {
                $medicine = $log->invoiceDetail?->medicine;
                $warehouse = $log->warehouse;
                $medName = $medicine !== null ? (string) ($medicine->nama ?? 'Obat') : 'Obat';
                $whName = $warehouse !== null ? (string) ($warehouse->nama ?? 'Gudang') : 'Gudang';

                throw ValidationException::withMessages([
                    'items' => ["Stok aktif {$medName} di {$whName} tidak mencukupi (tersedia: {$available}, total dibutuhkan: {$neededQty})."],
                ]);
            }
        }

        return $stockLogs;
    }

    private function validateSingleStockReference(
        mixed $stockLog,
        string $errorField,
        string $todayDate,
        bool $mustBeActiveAndUnexpired,
    ): StockLog {
        if (! $stockLog instanceof StockLog) {
            throw ValidationException::withMessages([
                $errorField => ['Baris stok obat tidak ditemukan.'],
            ]);
        }

        if (! $mustBeActiveAndUnexpired) {
            return $stockLog;
        }

        $warehouse = $stockLog->warehouse;
        $invoiceDetail = $stockLog->invoiceDetail;
        $medicine = $invoiceDetail?->medicine;

        if ((int) $stockLog->status !== 1
            || $stockLog->isDeleted()
            || $warehouse === null
            || $warehouse->status !== ActiveFlag::Active
            || $invoiceDetail === null
            || (int) $invoiceDetail->status !== 1
            || ! $medicine instanceof Medicine
            || $medicine->status !== '1') {
            throw ValidationException::withMessages([
                $errorField => ['Baris stok, gudang, atau master obat sudah tidak aktif.'],
            ]);
        }

        $ed = Invoice::normalizeDateValue($invoiceDetail->ed);
        if ($ed !== null && $ed < $todayDate) {
            $medName = (string) ($medicine->nama ?? 'Obat');

            throw ValidationException::withMessages([
                $errorField => ["Batch obat {$medName} sudah kedaluwarsa ({$ed}) dan tidak dapat digunakan."],
            ]);
        }

        return $stockLog;
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemsPayload
     * @param  Collection<int, PrescriptionOrderItem>  $existingSingleById
     * @param  Collection<int, StockLog>  $stockLogsById
     */
    private function syncItems(
        PrescriptionOrder $order,
        array $itemsPayload,
        Collection $existingSingleById,
        Collection $stockLogsById,
        mixed $now,
    ): void {
        $keptIds = [];

        foreach ($itemsPayload as $item) {
            $stockLog = $stockLogsById->get((int) $item['stock_log_id']);
            $medicine = $stockLog?->invoiceDetail?->medicine;
            $unitId = $item['unit_id'] ?? $medicine?->id_satuan_obat;

            if ($item['id'] !== null) {
                /** @var PrescriptionOrderItem $detail */
                $detail = $existingSingleById->get((int) $item['id']);
                $keptIds[(int) $detail->id] = true;

                if ((int) $detail->id_lgs_log_stok !== (int) $item['stock_log_id']) {
                    if (trim((string) ($detail->ihs_id ?? '')) !== '') {
                        throw new BusinessRuleException('Referensi stok item yang sudah terintegrasi IHS tidak dapat diganti.');
                    }
                    $detail->id_lgs_log_stok = (int) $item['stock_log_id'];
                }

                // Pertahankan `jml_item` (jumlah dokter asli); simpan hasil pemeriksaan di `jml_item_farmasi`.
                $detail->jml_item_farmasi = (int) $item['qty'];
                $detail->signa = $item['signa'];
                $detail->aturan_pakai = $item['usage_rule'];
                $detail->catatan = $item['notes'];
                $detail->cek_farmasi = '1';
                $detail->id_satuan = $unitId;
                $detail->obat_kronis = ! empty($item['is_chronic']) ? '1' : ($detail->obat_kronis ?? '0');
                $detail->save();

                continue;
            }

            PrescriptionOrderItem::create([
                'id_resep' => $order->id,
                'id_racikan' => null,
                'id_lgs_log_stok' => (int) $item['stock_log_id'],
                'jml_item' => 0,
                'jml_item_farmasi' => (int) $item['qty'],
                'signa' => $item['signa'],
                'aturan_pakai' => $item['usage_rule'],
                'catatan' => $item['notes'],
                'keterangan' => '',
                'cek_farmasi' => '1',
                'approve' => 1,
                'jenis' => 'satuan',
                'obat_kronis' => ! empty($item['is_chronic']) ? '1' : '0',
                'id_satuan' => $unitId,
                'status' => 1,
                'created_at' => $now,
            ]);
        }

        foreach ($existingSingleById as $detailId => $detail) {
            if (isset($keptIds[$detailId])) {
                continue;
            }
            $detail->jml_item_farmasi = 0;
            $detail->cek_farmasi = '1';
            $detail->approve = 0;
            $detail->status = 0;
            $detail->save();
            $detail->delete();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $compoundsPayload
     * @param  Collection<int, PrescriptionCompound>  $activeCompoundsById
     * @param  Collection<int, PrescriptionOrderItem>  $existingIngredientById
     * @param  Collection<int, StockLog>  $stockLogsById
     */
    private function syncCompounds(
        PrescriptionOrder $order,
        array $compoundsPayload,
        Collection $activeCompoundsById,
        Collection $existingIngredientById,
        Collection $stockLogsById,
        mixed $now,
    ): void {
        $keptCompoundIds = [];
        $keptIngredientIds = [];

        foreach ($compoundsPayload as $compoundInput) {
            // Hitung total harga racikan di server dari penjumlahan subtotal bahan (tidak dikalikan bungkus).
            $compoundServerPrice = 0;
            $hasMissingPrice = false;
            foreach ((array) $compoundInput['ingredients'] as $ingInput) {
                $stockLog = $stockLogsById->get((int) $ingInput['stock_log_id']);
                $pricing = PharmacyOrderFinder::resolveUnitPrice($stockLog);
                if (! $pricing['has_valid_price']) {
                    $hasMissingPrice = true;

                    continue;
                }
                $compoundServerPrice += (int) $pricing['unit_price'] * (int) $ingInput['qty'];
            }
            $storedCompoundPrice = $hasMissingPrice && $compoundServerPrice === 0 ? null : $compoundServerPrice;

            if ($compoundInput['id'] !== null) {
                /** @var PrescriptionCompound $compound */
                $compound = $activeCompoundsById->get((int) $compoundInput['id']);
                $keptCompoundIds[(int) $compound->id] = true;

                // Pertahankan `jml_item` dokter asli; tulis jumlah hasil pemeriksaan Farmasi di `jml_item_farmasi`.
                $compound->name = $compoundInput['name'];
                $compound->jml_item_farmasi = (int) $compoundInput['qty'];
                $compound->signa = $compoundInput['signa'];
                $compound->harga = $storedCompoundPrice;
                $compound->catatan = $compoundInput['notes'];
                $compound->aturan_pakai = $compoundInput['usage_rule'];
                $compound->cek_farmasi = '1';
                $compound->save();
            } else {
                $compound = PrescriptionCompound::create([
                    'name' => $compoundInput['name'],
                    'jml_item' => 0,
                    'jml_item_farmasi' => (int) $compoundInput['qty'],
                    'signa' => $compoundInput['signa'],
                    'harga' => $storedCompoundPrice,
                    'catatan' => $compoundInput['notes'],
                    'keterangan' => '',
                    'aturan_pakai' => $compoundInput['usage_rule'],
                    'cek_farmasi' => '1',
                    'dibawa_pulang' => $order->dibawa_pulang ?: 'tidak',
                    'approve' => 1,
                    'status' => 1,
                    'created_at' => $now,
                ]);
            }

            foreach ((array) $compoundInput['ingredients'] as $ingInput) {
                $stockLog = $stockLogsById->get((int) $ingInput['stock_log_id']);
                $medicine = $stockLog?->invoiceDetail?->medicine;

                if ($ingInput['id'] !== null) {
                    /** @var PrescriptionOrderItem $ingDetail */
                    $ingDetail = $existingIngredientById->get((int) $ingInput['id']);
                    $keptIngredientIds[(int) $ingDetail->id] = true;

                    $ingDetail->id_lgs_log_stok = (int) $ingInput['stock_log_id'];
                    $ingDetail->jml_item_farmasi = (int) $ingInput['qty'];
                    $ingDetail->signa = $compoundInput['signa'];
                    $ingDetail->aturan_pakai = $compoundInput['usage_rule'];
                    $ingDetail->catatan = $ingInput['notes'];
                    $ingDetail->cek_farmasi = '1';
                    $ingDetail->id_satuan = $medicine?->id_satuan_obat;
                    $ingDetail->save();

                    continue;
                }

                PrescriptionOrderItem::create([
                    'id_resep' => $order->id,
                    'id_racikan' => $compound->id,
                    'id_lgs_log_stok' => (int) $ingInput['stock_log_id'],
                    'jml_item' => 0,
                    'jml_item_farmasi' => (int) $ingInput['qty'],
                    'signa' => $compoundInput['signa'],
                    'aturan_pakai' => $compoundInput['usage_rule'],
                    'catatan' => $ingInput['notes'],
                    'keterangan' => '',
                    'cek_farmasi' => '1',
                    'approve' => 1,
                    'jenis' => 'racikan',
                    'id_satuan' => $medicine?->id_satuan_obat,
                    'status' => 1,
                    'created_at' => $now,
                ]);
            }
        }

        foreach ($existingIngredientById as $ingId => $ingDetail) {
            if (isset($keptIngredientIds[$ingId])) {
                continue;
            }
            $ingDetail->jml_item_farmasi = 0;
            $ingDetail->cek_farmasi = '1';
            $ingDetail->approve = 0;
            $ingDetail->status = 0;
            $ingDetail->save();
            $ingDetail->delete();
        }

        foreach ($activeCompoundsById as $cmpId => $compound) {
            if (isset($keptCompoundIds[$cmpId])) {
                continue;
            }
            $stillUsed = PrescriptionOrderItem::query()
                ->where('id_racikan', $cmpId)
                ->where('status', 1)
                ->exists();
            if (! $stillUsed) {
                $compound->jml_item_farmasi = 0;
                $compound->cek_farmasi = '1';
                $compound->approve = 0;
                $compound->status = 0;
                $compound->save();
                $compound->delete();
            }
        }
    }
}
