<?php

namespace App\Actions\Logistics\Mutation;

use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationDetail;
use App\Models\Logistics\StockMutationDetailLot;
use App\Models\Logistics\StockMutationState;
use App\Models\Logistics\StockMutationStatusLog;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Warehouse;
use App\Support\Editor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveStockMutation
{
    /** @var array<int|string, mixed> */
    public const RELATIONS = [
        'sourceWarehouse:id,kode,nama',
        'targetWarehouse:id,kode,nama',
        'editor:id,nama',
        'state',
        'state.submitter:id,nama',
        'state.approver:id,nama',
        'state.shipper:id,nama',
        'state.receiver:id,nama',
        'state.rejector:id,nama',
        'state.canceller:id,nama',
        'statusLogs.actor:id,nama',
        'items:id,id_mutasi,id_lgs_faktur_detail,qty',
        'items.lotAllocation:id,id_mutasi_detail,id_lgs_log_stok_asal,harga_satuan',
        'items.mutation:id,id_gudang_asal',
        'items.fakturDetail:id,id_obat,harga_beli,ed,batch',
        'items.fakturDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
        'items.fakturDetail.medicine.unit:id,nama',
        'items.fakturDetail.stockLogs:id,id_lgs_faktur_detail,id_gudang,harga_jual,status',
    ];

    /**
     * Membuat draf mutasi barang secara idempoten tanpa langsung memindahkan saldo stok.
     *
     * @param  array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }  $columns
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     * @return array{mutation: StockMutation, replayed: bool}
     */
    public function handleIdempotent(
        array $columns,
        array $items,
        int $userId,
        ?string $idempotencyKey,
        string $fingerprint,
    ): array {
        if ($idempotencyKey === null) {
            return [
                'mutation' => $this->handle($columns, $items),
                'replayed' => false,
            ];
        }

        $keyHash = hash('sha256', $idempotencyKey);

        /** @var object{request_hash: string, id_mutasi: int|string}|null $fastPathKey */
        $fastPathKey = DB::table('lgs_mutasi_idempotency')
            ->where('id_user', $userId)
            ->where('key_hash', $keyHash)
            ->first();

        if ($fastPathKey !== null) {
            return $this->resolveExistingIdempotentMutation($fastPathKey, $fingerprint);
        }

        try {
            /** @var array{mutation: StockMutation, replayed: bool} $result */
            $result = DB::transaction(function () use ($columns, $items, $userId, $keyHash, $fingerprint): array {
                return $this->createDraftMutation($columns, $items, [
                    'user_id' => $userId,
                    'key_hash' => $keyHash,
                    'fingerprint' => $fingerprint,
                ]);
            }, 10);

            return $result;
        } catch (UniqueConstraintViolationException) {
            /** @var object{request_hash: string, id_mutasi: int|string}|null $committedKey */
            $committedKey = DB::table('lgs_mutasi_idempotency')
                ->where('id_user', $userId)
                ->where('key_hash', $keyHash)
                ->first();

            if ($committedKey !== null) {
                return $this->resolveExistingIdempotentMutation($committedKey, $fingerprint);
            }

            throw ValidationException::withMessages([
                'idempotency_key' => ['Permintaan mutasi duplikat sedang diproses.'],
            ]);
        }
    }

    /**
     * @param  array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }  $columns
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     */
    public function handle(array $columns, array $items): StockMutation
    {
        return DB::transaction(fn (): StockMutation => $this->createDraftMutation($columns, $items)['mutation'], 5);
    }

    /**
     * @param  array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }  $columns
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     */
    public function update(int $id, array $columns, array $items): StockMutation
    {
        return DB::transaction(function () use ($id, $columns, $items): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            abort_unless($state?->status === StockMutationState::DRAFT, 409, 'Hanya draf mutasi yang dapat diubah.');

            [$sourceWarehouse, $targetWarehouse, $medicines] = $this->lockWarehousesAndMedicines($columns, $items);
            $this->assertNoDuplicateItems($items);

            $oldDetails = StockMutationDetail::query()
                ->where('id_mutasi', $mutation->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();
            if ($oldDetails->isNotEmpty()) {
                StockMutationDetailLot::query()
                    ->whereIn('id_mutasi_detail', $oldDetails->pluck('id')->all())
                    ->delete();
                foreach ($oldDetails as $oldDetail) {
                    $oldDetail->update(['status' => 0]);
                    $oldDetail->delete();
                }
            }

            $mutation->update([
                'id_gudang_asal' => $sourceWarehouse->id,
                'id_gudang_tujuan' => $targetWarehouse->id,
                'note' => $columns['note'],
                'tanggal' => $columns['tanggal'],
            ]);

            $this->allocateDraftLots($mutation, $sourceWarehouse->id, $items, $medicines);

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            abort_unless($state?->status === StockMutationState::DRAFT, 409, 'Hanya draf mutasi yang dapat dihapus.');

            $details = StockMutationDetail::query()
                ->where('id_mutasi', $mutation->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();

            if ($details->isNotEmpty()) {
                StockMutationDetailLot::query()
                    ->whereIn('id_mutasi_detail', $details->pluck('id')->all())
                    ->delete();
                foreach ($details as $detail) {
                    $detail->update(['status' => 0]);
                    $detail->delete();
                }
            }

            $mutation->update(['status' => 0]);
            $mutation->delete();
        }, 5);
    }

    public function submit(int $id): StockMutation
    {
        return DB::transaction(function () use ($id): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::PENDING_APPROVAL) {
                return $mutation->load(self::RELATIONS);
            }
            abort_unless($state?->status === StockMutationState::DRAFT, 409, 'Hanya draf mutasi yang dapat diajukan persetujuan.');

            $this->validateAllocatedSourceStock($mutation);

            $state->update([
                'status' => StockMutationState::PENDING_APPROVAL,
                'submitted_at' => now(),
                'submitted_by' => Editor::id(),
            ]);
            $this->recordStatusLog($mutation->id, StockMutationState::DRAFT, StockMutationState::PENDING_APPROVAL, 'Mengajukan persetujuan mutasi.');

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function approve(int $id): StockMutation
    {
        return DB::transaction(function () use ($id): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::APPROVED) {
                return $mutation->load(self::RELATIONS);
            }
            abort_unless($state?->status === StockMutationState::PENDING_APPROVAL, 409, 'Hanya mutasi menunggu persetujuan yang dapat disetujui.');

            $this->validateAllocatedSourceStock($mutation);

            $state->update([
                'status' => StockMutationState::APPROVED,
                'approved_at' => now(),
                'approved_by' => Editor::id(),
            ]);
            $this->recordStatusLog($mutation->id, StockMutationState::PENDING_APPROVAL, StockMutationState::APPROVED, 'Mutasi disetujui.');

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function reject(int $id, string $reason): StockMutation
    {
        return DB::transaction(function () use ($id, $reason): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::REJECTED) {
                return $mutation->load(self::RELATIONS);
            }
            abort_unless($state?->status === StockMutationState::PENDING_APPROVAL, 409, 'Hanya mutasi menunggu persetujuan yang dapat ditolak.');

            $state->update([
                'status' => StockMutationState::REJECTED,
                'rejected_at' => now(),
                'rejected_by' => Editor::id(),
                'reject_reason' => $reason,
            ]);
            $this->recordStatusLog($mutation->id, StockMutationState::PENDING_APPROVAL, StockMutationState::REJECTED, $reason);

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function ship(int $id): StockMutation
    {
        return DB::transaction(function () use ($id): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::SHIPPED) {
                return $mutation->load(self::RELATIONS);
            }
            abort_unless($state?->status === StockMutationState::APPROVED, 409, 'Hanya mutasi yang disetujui yang dapat dikirim.');

            $allocations = $this->validateAllocatedSourceStock($mutation);
            foreach ($allocations as ['detail' => $detail, 'source_log' => $sourceLog]) {
                $sourceLog->qty -= $detail->qty;
                $sourceLog->save();
            }

            $state->update([
                'status' => StockMutationState::SHIPPED,
                'shipped_at' => now(),
                'shipped_by' => Editor::id(),
            ]);
            $this->recordStatusLog($mutation->id, StockMutationState::APPROVED, StockMutationState::SHIPPED, 'Barang dikirim dari gudang asal.');

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function receive(int $id): StockMutation
    {
        return DB::transaction(function () use ($id): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::RECEIVED) {
                return $mutation->load(self::RELATIONS);
            }
            abort_unless($state?->status === StockMutationState::SHIPPED, 409, 'Hanya mutasi berstatus dikirim yang dapat dikonfirmasi penerimaannya.');

            $targetWarehouse = Warehouse::query()->lockForUpdate()->find($mutation->id_gudang_tujuan);
            if ($targetWarehouse === null || ! $targetWarehouse->isActive()) {
                throw ValidationException::withMessages([
                    'target_warehouse_id' => ['Gudang tujuan tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $details = StockMutationDetail::query()
                ->where('id_mutasi', $mutation->id)
                ->where('status', 1)
                ->with('lotAllocation.sourceStockLog')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['items' => ['Detail sediaan mutasi tidak ditemukan.']]);
            }

            $dateStr = $mutation->formattedDate() ?? now()->toDateString();
            $transactionTimestamp = Carbon::parse($dateStr)
                ->setTimeFromTimeString(now()->format('H:i:s'))
                ->format('Y-m-d H:i:s');

            foreach ($details as $detail) {
                $sourceLog = $detail->lotAllocation !== null ? $detail->lotAllocation->sourceStockLog : null;
                $unitSellingPrice = $sourceLog !== null
                    ? (float) $sourceLog->harga_jual
                    : ($detail->lotAllocation !== null ? (float) $detail->lotAllocation->harga_satuan : 0.0);

                $this->creditWarehouseStock(
                    $mutation->id_gudang_tujuan,
                    $detail->id_lgs_faktur_detail,
                    (int) $detail->qty,
                    $unitSellingPrice,
                    $transactionTimestamp,
                );
            }

            $state->update([
                'status' => StockMutationState::RECEIVED,
                'received_at' => now(),
                'received_by' => Editor::id(),
            ]);
            $this->recordStatusLog($mutation->id, StockMutationState::SHIPPED, StockMutationState::RECEIVED, 'Penerimaan barang dikonfirmasi di gudang tujuan.');

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    public function cancel(int $id, string $reason): StockMutation
    {
        return DB::transaction(function () use ($id, $reason): StockMutation {
            $mutation = $this->lockMutation($id);
            $state = $mutation->state()->lockForUpdate()->first();
            if ($state?->status === StockMutationState::CANCELLED) {
                return $mutation->load(self::RELATIONS);
            }

            $allowedFrom = [
                StockMutationState::DRAFT,
                StockMutationState::PENDING_APPROVAL,
                StockMutationState::APPROVED,
                StockMutationState::SHIPPED,
            ];
            abort_unless($state !== null && in_array($state->status, $allowedFrom, true), 409, 'Mutasi yang sudah selesai atau ditolak tidak dapat dibatalkan.');

            $fromStatus = $state->status;
            if ($fromStatus === StockMutationState::SHIPPED) {
                $details = StockMutationDetail::query()
                    ->where('id_mutasi', $mutation->id)
                    ->where('status', 1)
                    ->with('lotAllocation')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $sourceIds = $details->map(static fn (StockMutationDetail $d): ?int => $d->lotAllocation?->id_lgs_log_stok_asal)
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->all();

                $sourceLogs = StockLog::query()
                    ->withDeleted()
                    ->whereIn('id', $sourceIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($details as $detail) {
                    $sourceLogId = $detail->lotAllocation?->id_lgs_log_stok_asal;
                    $sourceLog = $sourceLogId !== null ? $sourceLogs->get($sourceLogId) : null;
                    if ($sourceLog === null || $sourceLog->qty + $detail->qty > 2147483647) {
                        throw ValidationException::withMessages(['items' => ['Stok gudang asal tidak dapat dipulihkan.']]);
                    }
                    $sourceLog->qty += $detail->qty;
                    $sourceLog->save();
                }
            }

            $state->update([
                'status' => StockMutationState::CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => Editor::id(),
                'cancel_reason' => $reason,
            ]);
            $this->recordStatusLog($mutation->id, $fromStatus, StockMutationState::CANCELLED, $reason);

            return $mutation->load(self::RELATIONS);
        }, 5);
    }

    /**
     * Membuat transaksi pembalik untuk mutasi yang sudah berstatus Diterima.
     *
     * @return array{reversal: StockMutation, replayed: bool}
     */
    public function reverse(int $id, string $reason): array
    {
        return DB::transaction(function () use ($id, $reason): array {
            $original = $this->lockMutation($id);
            $state = $original->state()->lockForUpdate()->first();

            if ($state !== null && $state->reversal_mutation_id !== null) {
                $existingReversal = StockMutation::query()->with(self::RELATIONS)->findOrFail($state->reversal_mutation_id);

                return ['reversal' => $existingReversal, 'replayed' => true];
            }

            abort_if($state !== null && $state->reversed_mutation_id !== null, 409, 'Transaksi pembalik tidak dapat dibalik kembali.');
            abort_if($state !== null && $state->status !== StockMutationState::RECEIVED, 409, 'Hanya mutasi yang sudah diterima yang dapat dibalik.');

            $warehouseIds = [$original->id_gudang_asal, $original->id_gudang_tujuan];
            sort($warehouseIds);
            $warehouses = Warehouse::query()
                ->whereIn('id', $warehouseIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $sourceWarehouse = $warehouses->get($original->id_gudang_asal);
            $targetWarehouse = $warehouses->get($original->id_gudang_tujuan);
            if ($sourceWarehouse === null || ! $sourceWarehouse->isActive() || $targetWarehouse === null || ! $targetWarehouse->isActive()) {
                throw ValidationException::withMessages([
                    'items' => ['Gudang asal atau gudang tujuan sudah tidak aktif sehingga transaksi pembalik tidak dapat diproses.'],
                ]);
            }

            $originalDetails = StockMutationDetail::query()
                ->where('id_mutasi', $original->id)
                ->where('status', 1)
                ->with(['lotAllocation.sourceStockLog', 'fakturDetail.medicine'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($originalDetails->isEmpty()) {
                throw ValidationException::withMessages(['items' => ['Mutasi tidak memiliki rincian sediaan untuk dibalik.']]);
            }

            $today = now()->toDateString();
            $timestamp = now()->format('Y-m-d H:i:s');
            $notePrefix = 'Pembalik '.$original->mutationNumber().': ';
            $reversalNote = mb_substr($notePrefix.$reason, 0, 255);

            $reversal = StockMutation::create([
                'id_gudang_asal' => $original->id_gudang_tujuan,
                'id_gudang_tujuan' => $original->id_gudang_asal,
                'note' => $reversalNote,
                'tanggal' => $today,
                'status' => 1,
            ]);

            foreach ($originalDetails as $detail) {
                $needed = (int) $detail->qty;
                $targetLogs = StockLog::query()
                    ->where('id_gudang', $original->id_gudang_tujuan)
                    ->where('id_lgs_faktur_detail', $detail->id_lgs_faktur_detail)
                    ->where('status', 1)
                    ->where('qty', '>', 0)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $availableAtTarget = (int) $targetLogs->sum('qty');
                if ($availableAtTarget < $needed) {
                    $med = $detail->fakturDetail !== null ? $detail->fakturDetail->medicine : null;
                    $medName = $med !== null ? $med->nama : ('Detail Faktur #'.$detail->id_lgs_faktur_detail);
                    throw ValidationException::withMessages([
                        'items' => ["Stok {$medName} di gudang tujuan tidak mencukupi untuk pembalik. Tersedia: {$availableAtTarget}, dibutuhkan: {$needed}."],
                    ]);
                }

                $remaining = $needed;
                foreach ($targetLogs as $targetLog) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $deduct = min($targetLog->qty, $remaining);
                    $targetLog->qty -= $deduct;
                    $targetLog->save();

                    $unitPrice = $detail->lotAllocation !== null
                        ? (float) $detail->lotAllocation->harga_satuan
                        : (float) $targetLog->harga_jual;
                    $revDetail = StockMutationDetail::create([
                        'id_mutasi' => $reversal->id,
                        'id_lgs_faktur_detail' => $detail->id_lgs_faktur_detail,
                        'qty' => $deduct,
                        'status' => 1,
                    ]);
                    StockMutationDetailLot::create([
                        'id_mutasi_detail' => $revDetail->id,
                        'id_lgs_log_stok_asal' => $targetLog->id,
                        'harga_satuan' => $unitPrice,
                        'created_at' => now(),
                    ]);

                    $origSourceLogId = $detail->lotAllocation?->id_lgs_log_stok_asal;
                    $origSourceLog = $origSourceLogId !== null
                        ? StockLog::query()->where('status', 1)->lockForUpdate()->find($origSourceLogId)
                        : null;

                    if ($origSourceLog !== null && $origSourceLog->id_gudang === $original->id_gudang_asal) {
                        $origSourceLog->qty += $deduct;
                        $origSourceLog->save();
                    } else {
                        $this->creditWarehouseStock(
                            $original->id_gudang_asal,
                            $detail->id_lgs_faktur_detail,
                            $deduct,
                            $targetLog->harga_jual,
                            $timestamp,
                        );
                    }

                    $remaining -= $deduct;
                }
            }

            $now = now();
            $actorId = Editor::id();
            $reversal->state()->create([
                'status' => StockMutationState::RECEIVED,
                'submitted_at' => $now,
                'submitted_by' => $actorId,
                'approved_at' => $now,
                'approved_by' => $actorId,
                'shipped_at' => $now,
                'shipped_by' => $actorId,
                'received_at' => $now,
                'received_by' => $actorId,
                'reversed_mutation_id' => $original->id,
                'reversal_reason' => $reason,
            ]);
            $this->recordStatusLog($reversal->id, null, StockMutationState::RECEIVED, 'Transaksi pembalik untuk '.$original->mutationNumber().': '.$reason);

            if ($state === null) {
                $original->state()->create([
                    'status' => StockMutationState::RECEIVED,
                    'reversal_mutation_id' => $reversal->id,
                    'reversal_reason' => $reason,
                ]);
            } else {
                $state->update([
                    'reversal_mutation_id' => $reversal->id,
                    'reversal_reason' => $reason,
                ]);
            }
            $this->recordStatusLog($original->id, StockMutationState::RECEIVED, StockMutationState::RECEIVED, 'Dibalik oleh '.$reversal->mutationNumber().': '.$reason);

            return ['reversal' => $reversal->load(self::RELATIONS), 'replayed' => false];
        }, 5);
    }

    /**
     * @param  object{request_hash: string, id_mutasi: int|string}  $existingKey
     * @return array{mutation: StockMutation, replayed: bool}
     */
    private function resolveExistingIdempotentMutation(object $existingKey, string $fingerprint): array
    {
        if ($existingKey->request_hash !== $fingerprint) {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Kunci idempotensi sudah dipakai untuk permintaan mutasi yang berbeda.'],
            ]);
        }

        /** @var StockMutation $existing */
        $existing = StockMutation::query()
            ->with(self::RELATIONS)
            ->findOrFail((int) $existingKey->id_mutasi);

        return [
            'mutation' => $existing,
            'replayed' => true,
        ];
    }

    /**
     * @param  array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }  $columns
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     * @param  array{user_id: int, key_hash: string, fingerprint: string}|null  $idempotencyContext
     * @return array{mutation: StockMutation, replayed: bool}
     */
    private function createDraftMutation(array $columns, array $items, ?array $idempotencyContext = null): array
    {
        [$sourceWarehouse, $targetWarehouse, $medicines] = $this->lockWarehousesAndMedicines($columns, $items, $idempotencyContext);

        if ($idempotencyContext !== null && $sourceWarehouse instanceof StockMutation) {
            return [
                'mutation' => $sourceWarehouse,
                'replayed' => true,
            ];
        }

        $this->assertNoDuplicateItems($items);

        $mutation = StockMutation::create([
            'id_gudang_asal' => $sourceWarehouse->id,
            'id_gudang_tujuan' => $targetWarehouse->id,
            'note' => $columns['note'],
            'tanggal' => $columns['tanggal'],
            'status' => 1,
        ]);

        $this->allocateDraftLots($mutation, $sourceWarehouse->id, $items, $medicines);

        $mutation->state()->create(['status' => StockMutationState::DRAFT]);
        $this->recordStatusLog($mutation->id, null, StockMutationState::DRAFT, 'Draf mutasi dibuat.');

        if ($idempotencyContext !== null) {
            DB::table('lgs_mutasi_idempotency')->insert([
                'id_user' => $idempotencyContext['user_id'],
                'key_hash' => $idempotencyContext['key_hash'],
                'request_hash' => $idempotencyContext['fingerprint'],
                'id_mutasi' => $mutation->id,
                'created_at' => now(),
            ]);
        }

        return [
            'mutation' => $mutation->load(self::RELATIONS),
            'replayed' => false,
        ];
    }

    /**
     * @param  array{
     *     id_gudang_asal: int,
     *     id_gudang_tujuan: int,
     *     tanggal: string,
     *     note: string,
     * }  $columns
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     * @param  array{user_id: int, key_hash: string, fingerprint: string}|null  $idempotencyContext
     * @return array{0: Warehouse|StockMutation, 1: Warehouse|null, 2: EloquentCollection<int, Medicine>}
     */
    private function lockWarehousesAndMedicines(array $columns, array $items, ?array $idempotencyContext = null): array
    {
        $sourceId = $columns['id_gudang_asal'];
        $targetId = $columns['id_gudang_tujuan'];

        if ($sourceId === $targetId) {
            throw ValidationException::withMessages([
                'target_warehouse_id' => ['Gudang tujuan tidak boleh sama dengan gudang asal.'],
            ]);
        }

        $warehouseIds = [$sourceId, $targetId];
        sort($warehouseIds);

        $warehouses = Warehouse::query()
            ->whereIn('id', $warehouseIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($idempotencyContext !== null) {
            /** @var object{request_hash: string, id_mutasi: int|string}|null $existingAfterLock */
            $existingAfterLock = DB::table('lgs_mutasi_idempotency')
                ->where('id_user', $idempotencyContext['user_id'])
                ->where('key_hash', $idempotencyContext['key_hash'])
                ->lockForUpdate()
                ->first();

            if ($existingAfterLock !== null) {
                $resolved = $this->resolveExistingIdempotentMutation($existingAfterLock, $idempotencyContext['fingerprint']);

                return [$resolved['mutation'], null, new EloquentCollection];
            }
        }

        $sourceWarehouse = $warehouses->get($sourceId);
        if ($sourceWarehouse === null || ! $sourceWarehouse->isActive()) {
            throw ValidationException::withMessages([
                'source_warehouse_id' => ['Gudang asal tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        $targetWarehouse = $warehouses->get($targetId);
        if ($targetWarehouse === null || ! $targetWarehouse->isActive()) {
            throw ValidationException::withMessages([
                'target_warehouse_id' => ['Gudang tujuan tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        $medicineIds = array_values(array_unique(array_map(
            static fn (array $item): int => $item['medicine_id'],
            $items,
        )));
        sort($medicineIds);

        $medicines = Medicine::query()
            ->whereIn('id', $medicineIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'nama', 'harga_jual', 'status'])
            ->keyBy('id');

        return [$sourceWarehouse, $targetWarehouse, $medicines];
    }

    /**
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     */
    private function assertNoDuplicateItems(array $items): void
    {
        $seenLotKeys = [];
        $seenWildcardMedicines = [];
        $seenSpecificMedicines = [];

        foreach ($items as $index => $item) {
            $medicineId = $item['medicine_id'];
            $stockId = $item['warehouse_stock_id'];
            $batch = $item['batch_number'];

            if ($stockId !== null) {
                $dedupKey = "lot:{$stockId}";
                $seenSpecificMedicines[$medicineId] = true;
            } else {
                $dedupKey = $batch !== null ? "med:{$medicineId}:batch:{$batch}" : "med:{$medicineId}:all";
                if ($batch === null) {
                    $seenWildcardMedicines[$medicineId] = true;
                }
            }

            if (isset($seenLotKeys[$dedupKey])) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => ['Item mutasi duplikat terdeteksi dalam satu transaksi.'],
                ]);
            }
            $seenLotKeys[$dedupKey] = true;

            if (isset($seenWildcardMedicines[$medicineId], $seenSpecificMedicines[$medicineId])) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => ['Tidak dapat mencampur alokasi otomatis dan pilihan lot spesifik untuk obat yang sama.'],
                ]);
            }
        }
    }

    /**
     * @param  array<int, array{
     *     warehouse_stock_id: int|null,
     *     medicine_id: int,
     *     quantity: int,
     *     batch_number: string|null,
     * }>  $items
     * @param  EloquentCollection<int, Medicine>  $medicines
     */
    private function allocateDraftLots(StockMutation $mutation, int $sourceId, array $items, EloquentCollection $medicines): void
    {
        /** @var array<int, int> $remainingByLotId */
        $remainingByLotId = [];

        // Alokasikan baris lot spesifik lebih dulu daripada baris batch / FEFO otomatis agar hasil tidak bergantung pada urutan input.
        $orderedIndices = array_keys($items);
        usort($orderedIndices, static function (int $leftIndex, int $rightIndex) use ($items): int {
            $left = $items[$leftIndex];
            $right = $items[$rightIndex];
            $leftPriority = $left['warehouse_stock_id'] !== null ? 0 : ($left['batch_number'] !== null ? 1 : 2);
            $rightPriority = $right['warehouse_stock_id'] !== null ? 0 : ($right['batch_number'] !== null ? 1 : 2);

            return [$leftPriority, $leftIndex] <=> [$rightPriority, $rightIndex];
        });

        /** @var array<int, array<int, array{source_log: StockLog, medicine: Medicine, quantity: int}>> $plannedByInputIndex */
        $plannedByInputIndex = [];

        foreach ($orderedIndices as $index) {
            $item = $items[$index];
            $medicine = $medicines->get($item['medicine_id']);
            if ($medicine === null || ! $medicine->isActive()) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => ['Obat tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $requestedQty = $item['quantity'];
            $stockId = $item['warehouse_stock_id'];
            $specifiedBatch = $item['batch_number'];

            $sourceQuery = StockLog::query()
                ->select('lgs_log_stok.*')
                ->leftJoin('lgs_faktur_detail as fd', 'fd.id', '=', 'lgs_log_stok.id_lgs_faktur_detail')
                ->with('fakturDetail')
                ->where('lgs_log_stok.id_gudang', $sourceId)
                ->where('lgs_log_stok.qty', '>', 0)
                ->where('lgs_log_stok.status', 1)
                ->whereHas('fakturDetail', static function ($fd) use ($medicine, $specifiedBatch): void {
                    $fd->where('id_obat', $medicine->id)
                        ->where('status', 1);
                    if ($specifiedBatch !== null) {
                        $fd->where('batch', $specifiedBatch);
                    }
                })
                ->orderByRaw("CASE WHEN fd.ed IS NULL OR fd.ed < '1000-01-01' THEN 1 ELSE 0 END")
                ->orderBy('fd.ed')
                ->orderBy('lgs_log_stok.id')
                ->lockForUpdate();

            if ($stockId !== null) {
                $sourceQuery->where('lgs_log_stok.id', $stockId);
            }

            $availableLots = $sourceQuery->get();

            if ($stockId !== null && $availableLots->isEmpty()) {
                throw ValidationException::withMessages([
                    "items.{$index}.warehouse_stock_id" => ['Lot stok asal tidak ditemukan, kosong, atau tidak sesuai dengan gudang asal dan obat yang dipilih.'],
                ]);
            }

            foreach ($availableLots as $lot) {
                if (! array_key_exists($lot->id, $remainingByLotId)) {
                    $remainingByLotId[$lot->id] = (int) $lot->qty;
                }
            }

            $totalAvailable = (int) $availableLots->sum(
                static fn (StockLog $lot): int => max(0, $remainingByLotId[$lot->id] ?? 0)
            );
            if ($totalAvailable < $requestedQty) {
                $medicineName = $medicine->nama ?? ('Obat #'.$medicine->id);
                $batchNote = $specifiedBatch !== null ? " (Batch: {$specifiedBatch})" : '';

                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => [
                        "Stok tidak mencukupi untuk {$medicineName}{$batchNote} di gudang asal. Tersedia: {$totalAvailable}, diminta: {$requestedQty}.",
                    ],
                ]);
            }

            $plannedByInputIndex[$index] = [];
            $remaining = $requestedQty;
            foreach ($availableLots as $sourceLog) {
                if ($remaining <= 0) {
                    break;
                }

                $lotAvailable = $remainingByLotId[$sourceLog->id] ?? 0;
                if ($lotAvailable <= 0) {
                    continue;
                }

                $deductQty = min($lotAvailable, $remaining);
                $remainingByLotId[$sourceLog->id] = $lotAvailable - $deductQty;
                $plannedByInputIndex[$index][] = [
                    'source_log' => $sourceLog,
                    'medicine' => $medicine,
                    'quantity' => $deductQty,
                ];

                $remaining -= $deductQty;
            }
        }

        ksort($plannedByInputIndex);
        foreach ($plannedByInputIndex as $allocations) {
            foreach ($allocations as $allocation) {
                $sourceLog = $allocation['source_log'];
                $mutationDetail = StockMutationDetail::create([
                    'id_mutasi' => $mutation->id,
                    'id_lgs_faktur_detail' => $sourceLog->id_lgs_faktur_detail,
                    'qty' => $allocation['quantity'],
                    'status' => 1,
                ]);

                $snapshotUnitPrice = $this->resolveLotUnitPrice($sourceLog, $allocation['medicine']);

                StockMutationDetailLot::create([
                    'id_mutasi_detail' => $mutationDetail->id,
                    'id_lgs_log_stok_asal' => $sourceLog->id,
                    'harga_satuan' => $snapshotUnitPrice,
                    'created_at' => now(),
                ]);
            }
        }
    }

    private function lockMutation(int $id): StockMutation
    {
        return StockMutation::query()->where('status', 1)->lockForUpdate()->findOrFail($id);
    }

    /**
     * @return list<array{detail: StockMutationDetail, source_log: StockLog}>
     */
    private function validateAllocatedSourceStock(StockMutation $mutation): array
    {
        $warehouseIds = [$mutation->id_gudang_asal, $mutation->id_gudang_tujuan];
        sort($warehouseIds);
        $warehouses = Warehouse::query()
            ->whereIn('id', $warehouseIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $sourceWarehouse = $warehouses->get($mutation->id_gudang_asal);
        if ($sourceWarehouse === null || ! $sourceWarehouse->isActive()) {
            throw ValidationException::withMessages(['source_warehouse_id' => ['Gudang asal sudah tidak aktif.']]);
        }

        $targetWarehouse = $warehouses->get($mutation->id_gudang_tujuan);
        if ($targetWarehouse === null || ! $targetWarehouse->isActive()) {
            throw ValidationException::withMessages(['target_warehouse_id' => ['Gudang tujuan sudah tidak aktif.']]);
        }

        $details = StockMutationDetail::query()
            ->where('id_mutasi', $mutation->id)
            ->where('status', 1)
            ->with(['lotAllocation', 'fakturDetail.medicine'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($details->isEmpty()) {
            throw ValidationException::withMessages(['items' => ['Tambahkan minimal satu item mutasi sebelum melanjutkan.']]);
        }

        $sourceLogIds = $details
            ->map(static fn (StockMutationDetail $detail): ?int => $detail->lotAllocation?->id_lgs_log_stok_asal)
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        $sourceLogs = StockLog::query()
            ->whereIn('id', $sourceLogIds)
            ->where('status', 1)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        /** @var array<int, int> $requiredByLotId */
        $requiredByLotId = [];
        /** @var array<int, string> $lotLabelById */
        $lotLabelById = [];
        $validated = [];
        foreach ($details as $detail) {
            $medicine = $detail->fakturDetail?->medicine;
            if ($detail->fakturDetail === null || $detail->fakturDetail->status !== 1 || $medicine === null || ! $medicine->isActive()) {
                throw ValidationException::withMessages(['items' => ['Sediaan atau detail faktur pada mutasi ini sudah tidak aktif.']]);
            }

            $sourceLogId = $detail->lotAllocation?->id_lgs_log_stok_asal;
            $sourceLog = $sourceLogId !== null ? $sourceLogs->get($sourceLogId) : null;
            $medName = $medicine->nama !== '' ? $medicine->nama : ('Obat #'.$medicine->id);
            if ($sourceLog === null || $sourceLog->id_gudang !== $mutation->id_gudang_asal) {
                throw ValidationException::withMessages([
                    'items' => ["Stok lot asal {$medName} tidak ditemukan atau tidak berasal dari gudang asal."],
                ]);
            }

            $requiredByLotId[$sourceLog->id] = ($requiredByLotId[$sourceLog->id] ?? 0) + (int) $detail->qty;
            $lotLabelById[$sourceLog->id] = $medName;

            $validated[] = ['detail' => $detail, 'source_log' => $sourceLog];
        }

        foreach ($requiredByLotId as $lotId => $totalNeeded) {
            $sourceLog = $sourceLogs->get($lotId);
            $available = $sourceLog !== null ? (int) $sourceLog->qty : 0;
            if ($sourceLog === null || $available < $totalNeeded) {
                $medName = $lotLabelById[$lotId] ?? ('Lot #'.$lotId);
                throw ValidationException::withMessages([
                    'items' => ["Stok lot asal {$medName} tidak mencukupi. Tersedia: {$available}, dibutuhkan: {$totalNeeded}."],
                ]);
            }
        }

        return $validated;
    }

    private function creditWarehouseStock(
        int $warehouseId,
        int $fakturDetailId,
        int $qty,
        float $sellingPrice,
        string $transactionTimestamp,
    ): void {
        $targetLog = StockLog::query()
            ->where('id_gudang', $warehouseId)
            ->where('id_lgs_faktur_detail', $fakturDetailId)
            ->where('status', 1)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if ($targetLog !== null) {
            $targetLog->qty += $qty;
            $targetLog->save();

            return;
        }

        StockLog::create([
            'id_lgs_faktur_detail' => $fakturDetailId,
            'id_gudang' => $warehouseId,
            'qty' => $qty,
            'tanggal_transaksi' => $transactionTimestamp,
            'harga_jual' => $sellingPrice,
            'status' => 1,
        ]);
    }

    private function recordStatusLog(int $mutationId, ?string $fromStatus, string $toStatus, ?string $note = null): void
    {
        StockMutationStatusLog::create([
            'id_mutasi' => $mutationId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'id_user' => Editor::id(),
            'note' => $note !== null ? mb_substr($note, 0, 255) : null,
            'created_at' => now(),
        ]);
    }

    private function resolveLotUnitPrice(StockLog $sourceLog, Medicine $medicine): float
    {
        if ($sourceLog->harga_jual > 0) {
            return (float) $sourceLog->harga_jual;
        }

        if (($medicine->harga_jual ?? 0) > 0) {
            return (float) $medicine->harga_jual;
        }

        $fakturDetail = $sourceLog->relationLoaded('fakturDetail') ? $sourceLog->fakturDetail : null;

        return ($fakturDetail !== null && $fakturDetail->harga_beli > 0)
            ? (float) $fakturDetail->harga_beli
            : 0.0;
    }
}
