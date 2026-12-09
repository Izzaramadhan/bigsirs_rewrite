<?php

namespace App\Actions\Logistics\Mutation;

use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationDetail;
use App\Models\Logistics\StockMutationDetailLot;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Warehouse;
use Carbon\Carbon;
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
        'items:id,id_mutasi,id_lgs_faktur_detail,qty',
        'items.lotAllocation:id,id_mutasi_detail,id_lgs_log_stok_asal,harga_satuan',
        'items.mutation:id,id_gudang_asal',
        'items.fakturDetail:id,id_obat,harga_beli,ed,batch',
        'items.fakturDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
        'items.fakturDetail.medicine.unit:id,nama',
        'items.fakturDetail.stockLogs:id,id_lgs_faktur_detail,id_gudang,harga_jual,status',
    ];

    /**
     * Memastikan pengiriman ulang dengan kunci idempotensi yang sama hanya membuat
     * satu transaksi mutasi dan tidak memindahkan stok dua kali.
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
                return $this->executeStockTransfer($columns, $items, [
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
     * Memindahkan stok antar-gudang dalam satu transaksi database:
     * mengunci gudang serta seluruh lot asal/tujuan, memvalidasi saldo terkini,
     * mencatat rincian mutasi per lot faktur detail, dan menjaga jumlah keluar === masuk.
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
     */
    public function handle(array $columns, array $items): StockMutation
    {
        return DB::transaction(fn (): StockMutation => $this->executeStockTransfer($columns, $items)['mutation'], 5);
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
    private function executeStockTransfer(array $columns, array $items, ?array $idempotencyContext = null): array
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
                return $this->resolveExistingIdempotentMutation($existingAfterLock, $idempotencyContext['fingerprint']);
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

        $mutation = StockMutation::create([
            'id_gudang_asal' => $sourceId,
            'id_gudang_tujuan' => $targetId,
            'note' => $columns['note'],
            'tanggal' => $columns['tanggal'],
            'status' => 1,
        ]);

        $transactionTimestamp = Carbon::parse($columns['tanggal'])
            ->setTimeFromTimeString(now()->format('H:i:s'))
            ->format('Y-m-d H:i:s');

        foreach ($items as $index => $item) {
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

            $totalAvailable = (int) $availableLots->sum('qty');
            if ($totalAvailable < $requestedQty) {
                $medicineName = $medicine->nama ?? ('Obat #'.$medicine->id);
                $batchNote = $specifiedBatch !== null ? " (Batch: {$specifiedBatch})" : '';

                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => [
                        "Stok tidak mencukupi untuk {$medicineName}{$batchNote} di gudang asal. Tersedia: {$totalAvailable}, diminta: {$requestedQty}.",
                    ],
                ]);
            }

            $remaining = $requestedQty;
            foreach ($availableLots as $sourceLog) {
                if ($remaining <= 0) {
                    break;
                }

                $lotAvailable = $sourceLog->qty;
                if ($lotAvailable <= 0) {
                    continue;
                }

                $deductQty = min($lotAvailable, $remaining);
                $fakturDetailId = $sourceLog->id_lgs_faktur_detail;

                $mutationDetail = StockMutationDetail::create([
                    'id_mutasi' => $mutation->id,
                    'id_lgs_faktur_detail' => $fakturDetailId,
                    'qty' => $deductQty,
                    'status' => 1,
                ]);

                $snapshotUnitPrice = $this->resolveLotUnitPrice(
                    $sourceLog,
                    $medicine,
                    $fakturDetailId,
                );

                StockMutationDetailLot::create([
                    'id_mutasi_detail' => $mutationDetail->id,
                    'id_lgs_log_stok_asal' => $sourceLog->id,
                    'harga_satuan' => $snapshotUnitPrice,
                    'created_at' => now(),
                ]);

                $sourceLog->qty = $lotAvailable - $deductQty;
                $sourceLog->save();

                $targetLog = StockLog::query()
                    ->where('id_gudang', $targetId)
                    ->where('id_lgs_faktur_detail', $fakturDetailId)
                    ->where('status', 1)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($targetLog !== null) {
                    $targetLog->qty += $deductQty;
                    $targetLog->save();
                } else {
                    StockLog::create([
                        'id_lgs_faktur_detail' => $fakturDetailId,
                        'id_gudang' => $targetId,
                        'qty' => $deductQty,
                        'tanggal_transaksi' => $transactionTimestamp,
                        'harga_jual' => $sourceLog->harga_jual,
                        'status' => 1,
                    ]);
                }

                $remaining -= $deductQty;
            }
        }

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

    private function resolveLotUnitPrice(StockLog $sourceLog, Medicine $medicine, int $fakturDetailId): float
    {
        if ($sourceLog->harga_jual > 0) {
            return (float) $sourceLog->harga_jual;
        }

        $fallbackPositiveLot = StockLog::query()
            ->where('id_lgs_faktur_detail', $fakturDetailId)
            ->where('status', 1)
            ->where('harga_jual', '>', 0)
            ->orderBy('id')
            ->first(['id', 'harga_jual']);

        if ($fallbackPositiveLot !== null && $fallbackPositiveLot->harga_jual > 0) {
            return (float) $fallbackPositiveLot->harga_jual;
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
