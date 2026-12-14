<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Billing\BillingDetail;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePrescriptionOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'details.compound',
            'details.stockLog:id,id_gudang,id_lgs_faktur_detail,qty,harga_jual,status',
            'details.stockLog.warehouse:id,kode,nama,status',
            'details.stockLog.invoiceDetail:id,id_obat,ed,batch,status',
            'details.stockLog.invoiceDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
            'details.stockLog.invoiceDetail.medicine.unit:id,nama',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{order: PrescriptionOrder, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $prescriptionId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $prescriptionId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($prescriptionId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'prescription')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['order_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? PrescriptionOrder::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof PrescriptionOrder) {
                        return ['order' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($prescriptionId !== null) {
                $existing = PrescriptionOrder::query()
                    ->with('details')
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->whereKey($prescriptionId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof PrescriptionOrder) {
                    throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$prescriptionId]);
                }

                self::assertEditable($existing);
            }

            // Selesaikan semua baris & stok terlebih dahulu sebelum menulis header/detail
            $resolvedLines = $this->resolveRequestedLines($payload['items'], $payload['warehouse_id'] ?? null);
            $this->validateAggregateStock($resolvedLines['stock_allocations']);

            $doctorId = $payload['doctor_id'] ?? ($existing instanceof PrescriptionOrder ? $existing->dokter_pengirim : ($visit->id_dokter > 0 ? $visit->id_dokter : null));
            $headerAttrs = [
                'id_visit' => $visit->id,
                'dokter_pengirim' => $doctorId,
                'keterangan' => $payload['notes'] !== '' ? $payload['notes'] : ($existing instanceof PrescriptionOrder ? $existing->keterangan : ''),
                'detail_rujukan' => $payload['referral_detail'] !== '' ? $payload['referral_detail'] : ($existing instanceof PrescriptionOrder ? $existing->detail_rujukan : ''),
                'naratif' => $payload['narrative'] !== '' ? $payload['narrative'] : ($existing instanceof PrescriptionOrder ? $existing->naratif : ''),
                'dibawa_pulang' => ! empty($payload['take_home']) ? 'ya' : 'tidak',
                'status_resep' => 'order',
                'penyerahan_obat' => 'Belum',
                'status' => 1,
            ];

            if ($existing instanceof PrescriptionOrder) {
                $oldCompoundIds = [];
                foreach ($existing->details as $oldDetail) {
                    if ($oldDetail->id_racikan !== null) {
                        $oldCompoundIds[] = (int) $oldDetail->id_racikan;
                    }
                    $oldDetail->status = 0;
                    $oldDetail->save();
                    $oldDetail->delete();
                }
                foreach (array_unique($oldCompoundIds) as $cid) {
                    $stillUsed = PrescriptionOrderItem::query()
                        ->where('id_racikan', $cid)
                        ->where('status', 1)
                        ->exists();
                    if (! $stillUsed) {
                        $oldComp = PrescriptionCompound::query()->whereKey($cid)->lockForUpdate()->first();
                        if ($oldComp instanceof PrescriptionCompound) {
                            $oldComp->status = 0;
                            $oldComp->save();
                            $oldComp->delete();
                        }
                    }
                }
                $existing->fill($headerAttrs);
                $existing->save();
                $order = $existing;
            } else {
                $order = PrescriptionOrder::create([
                    ...$headerAttrs,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            $now = now('Asia/Jakarta');
            foreach ($resolvedLines['entries'] as $entry) {
                $compoundId = null;
                if ($entry['type'] === 'racikan') {
                    $compound = PrescriptionCompound::create([
                        'name' => $entry['name'],
                        'jml_item' => $entry['qty'],
                        'signa' => $entry['signa'],
                        'harga' => $entry['compound_price'],
                        'catatan' => $entry['note'],
                        'keterangan' => '',
                        'aturan_pakai' => $entry['usage_rule'],
                        'dibawa_pulang' => $headerAttrs['dibawa_pulang'],
                        'status' => 1,
                        'created_at' => $now,
                    ]);
                    $compoundId = $compound->id;
                }

                foreach ($entry['allocations'] as $alloc) {
                    PrescriptionOrderItem::create([
                        'id_resep' => $order->id,
                        'id_racikan' => $compoundId,
                        'id_lgs_log_stok' => $alloc['stock_log_id'],
                        'jml_item' => $alloc['qty'],
                        'signa' => $entry['signa'],
                        'aturan_pakai' => $entry['usage_rule'],
                        'catatan' => $alloc['note'] !== '' ? $alloc['note'] : $entry['note'],
                        'keterangan' => '',
                        'jenis' => $entry['type'],
                        'obat_kronis' => ! empty($entry['is_chronic']) ? '1' : '0',
                        'id_satuan' => $alloc['unit_id'],
                        'status' => 1,
                        'created_at' => $now,
                    ]);
                }
            }

            if ($prescriptionId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'prescription',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['order_id' => $order->id],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return [
                'order' => $order->load(self::relations()),
                'idempotent_replay' => false,
            ];
        });
    }

    public static function assertEditable(PrescriptionOrder $order): void
    {
        if (strtolower((string) ($order->status_resep ?? 'order')) !== 'order'
            || strtolower((string) ($order->penyerahan_obat ?? 'Belum')) === 'sudah') {
            throw ValidationException::withMessages([
                'status_resep' => ['Resep sudah diproses atau diserahkan oleh farmasi dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        if (trim((string) ($order->ihs_id ?? '')) !== '') {
            throw ValidationException::withMessages([
                'ihs_id' => ['Resep sudah terintegrasi ke SatuSehat (IHS) dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        foreach ($order->details as $detail) {
            if ((int) $detail->status !== 1) {
                continue;
            }
            if ((string) $detail->cek_farmasi === '1' || trim((string) ($detail->ihs_id ?? '')) !== '') {
                throw ValidationException::withMessages([
                    'status_resep' => ['Detail resep sudah diverifikasi farmasi atau terintegrasi IHS dan tidak dapat diubah/dibatalkan.'],
                ]);
            }
        }

        $billed = BillingDetail::query()
            ->where('id_trx_resep', $order->id)
            ->where('status', 1)
            ->lockForUpdate()
            ->exists();

        if ($billed) {
            throw ValidationException::withMessages([
                'prescription_id' => ['Resep sudah masuk ke rincian billing dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{
     *     entries: list<array<string, mixed>>,
     *     stock_allocations: array<int, array{stock_log: StockLog, requested_qty: int}>
     * }
     */
    private function resolveRequestedLines(array $items, ?int $defaultWarehouseId): array
    {
        $entries = [];
        $stockAllocations = [];

        foreach ($items as $idx => $item) {
            $type = (string) $item['type'];

            if ($type === 'satuan') {
                $allocs = $this->allocateStock(
                    stockLogId: $item['stock_log_id'],
                    medicineId: $item['medicine_id'],
                    warehouseId: $item['warehouse_id'] ?? $defaultWarehouseId,
                    qty: (int) $item['qty'],
                    errorField: "items.{$idx}",
                    stockAllocations: $stockAllocations,
                );
                $entries[] = [
                    'type' => 'satuan',
                    'signa' => $item['signa'],
                    'usage_rule' => $item['usage_rule'],
                    'note' => $item['note'],
                    'is_chronic' => $item['is_chronic'],
                    'allocations' => array_map(static fn (array $a): array => [...$a, 'note' => $item['note']], $allocs),
                ];

                continue;
            }

            if ($type === 'paket') {
                $package = MedicinePackage::query()
                    ->with(['items.medicine'])
                    ->where('status', ActiveFlag::Active->value)
                    ->whereKey((int) $item['package_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $package instanceof MedicinePackage) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.package_id" => ['Paket obat tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $pkgItems = $package->items->filter(
                    static fn (MedicinePackageItem $pkgItem): bool => $pkgItem->medicine instanceof Medicine
                        && $pkgItem->medicine->status === '1',
                );

                if ($pkgItems->isEmpty()) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.package_id" => ['Paket obat tidak memiliki item obat aktif.'],
                    ]);
                }

                $multiplier = max(1, (int) $item['qty']);
                foreach ($pkgItems as $pkgItem) {
                    $lineQty = max(1, (int) ($pkgItem->jumlah ?? 1)) * $multiplier;
                    $allocs = $this->allocateStock(
                        stockLogId: null,
                        medicineId: $pkgItem->id_ref_obat,
                        warehouseId: $item['warehouse_id'] ?? $defaultWarehouseId,
                        qty: $lineQty,
                        errorField: "items.{$idx}.package_id",
                        stockAllocations: $stockAllocations,
                    );
                    $pkgNote = $item['note'] !== '' ? $item['note'] : 'Paket: '.(string) $package->nama;
                    $entries[] = [
                        'type' => 'paket',
                        'signa' => $item['signa'],
                        'usage_rule' => $item['usage_rule'],
                        'note' => $pkgNote,
                        'is_chronic' => $item['is_chronic'],
                        'allocations' => array_map(static fn (array $a): array => [...$a, 'note' => $pkgNote], $allocs),
                    ];
                }

                continue;
            }

            // Racikan
            $compoundAllocations = [];
            $compoundPrice = 0;
            foreach ($item['ingredients'] as $ingIdx => $ing) {
                $allocs = $this->allocateStock(
                    stockLogId: $ing['stock_log_id'],
                    medicineId: $ing['medicine_id'],
                    warehouseId: $ing['warehouse_id'] ?? $defaultWarehouseId,
                    qty: (int) $ing['qty'],
                    errorField: "items.{$idx}.ingredients.{$ingIdx}",
                    stockAllocations: $stockAllocations,
                );
                foreach ($allocs as $a) {
                    $compoundPrice += $a['unit_price'] * $a['qty'];
                    $compoundAllocations[] = [...$a, 'note' => (string) ($ing['note'] ?? '')];
                }
            }

            $entries[] = [
                'type' => 'racikan',
                'name' => $item['name'],
                'qty' => max(1, (int) $item['qty']),
                'signa' => $item['signa'],
                'usage_rule' => $item['usage_rule'],
                'note' => $item['note'],
                'is_chronic' => $item['is_chronic'],
                'compound_price' => $compoundPrice,
                'allocations' => $compoundAllocations,
            ];
        }

        return [
            'entries' => $entries,
            'stock_allocations' => $stockAllocations,
        ];
    }

    /**
     * @param  array<int, array{stock_log: StockLog, requested_qty: int}>  $stockAllocations
     * @return list<array{stock_log_id: int, qty: int, unit_price: int, unit_id: int|null}>
     */
    private function allocateStock(
        ?int $stockLogId,
        ?int $medicineId,
        ?int $warehouseId,
        int $qty,
        string $errorField,
        array &$stockAllocations,
    ): array {
        if ($stockLogId !== null) {
            $log = StockLog::query()
                ->with(['warehouse:id,nama,status', 'invoiceDetail.medicine'])
                ->where('status', 1)
                ->whereKey($stockLogId)
                ->whereHas('warehouse', static fn (Builder $w): Builder => $w->where('status', ActiveFlag::Active->value))
                ->whereHas('fakturDetail', static fn (Builder $fd): Builder => $fd->where('status', 1)
                    ->whereHas('medicine', static fn (Builder $m): Builder => $m->where('status', '1')))
                ->lockForUpdate()
                ->first();

            if (! $log instanceof StockLog) {
                throw ValidationException::withMessages([
                    $errorField => ['Baris stok obat aktif tidak ditemukan atau gudang/obat sudah nonaktif.'],
                ]);
            }

            $med = $log->invoiceDetail?->medicine;
            $unitPrice = max(0, (int) ($log->harga_jual ?? ($med !== null ? $med->harga_jual : null) ?? 0));
            $this->registerAllocation($stockAllocations, $log, $qty);

            return [[
                'stock_log_id' => $log->id,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'unit_id' => $med?->id_satuan_obat,
            ]];
        }

        $lots = StockLog::query()
            ->select('lgs_log_stok.*')
            ->leftJoin('lgs_faktur_detail as fd', 'fd.id', '=', 'lgs_log_stok.id_lgs_faktur_detail')
            ->with(['warehouse:id,nama,status', 'invoiceDetail.medicine'])
            ->where('lgs_log_stok.status', 1)
            ->where('lgs_log_stok.qty', '>', 0)
            ->when($warehouseId !== null, static fn (Builder $q): Builder => $q->where('lgs_log_stok.id_gudang', $warehouseId))
            ->whereHas('warehouse', static fn (Builder $w): Builder => $w->where('status', ActiveFlag::Active->value))
            ->whereHas('fakturDetail', static fn (Builder $fd): Builder => $fd->where('status', 1)
                ->where('id_obat', (int) $medicineId)
                ->whereHas('medicine', static fn (Builder $m): Builder => $m->where('status', '1')))
            ->orderByRaw("CASE WHEN fd.ed IS NULL OR fd.ed < '1000-01-01' THEN 1 ELSE 0 END")
            ->orderBy('fd.ed')
            ->orderBy('lgs_log_stok.id')
            ->lockForUpdate()
            ->get();

        if ($lots->isEmpty()) {
            throw ValidationException::withMessages([
                $errorField => ['Stok aktif obat tidak tersedia pada gudang yang dipilih.'],
            ]);
        }

        $remaining = $qty;
        $allocs = [];
        foreach ($lots as $lot) {
            $alreadyPlanned = $stockAllocations[$lot->id]['requested_qty'] ?? 0;
            $freeQty = max(0, (int) $lot->qty - $alreadyPlanned);
            if ($freeQty <= 0) {
                continue;
            }
            $take = min($remaining, $freeQty);
            $med = $lot->invoiceDetail?->medicine;
            $unitPrice = max(0, (int) ($lot->harga_jual ?? ($med !== null ? $med->harga_jual : null) ?? 0));
            $this->registerAllocation($stockAllocations, $lot, $take);
            $allocs[] = [
                'stock_log_id' => $lot->id,
                'qty' => $take,
                'unit_price' => $unitPrice,
                'unit_id' => $med?->id_satuan_obat,
            ];
            $remaining -= $take;
            if ($remaining <= 0) {
                break;
            }
        }

        if ($remaining > 0) {
            /** @var StockLog $firstLot */
            $firstLot = $lots->first();
            $firstMed = $firstLot->invoiceDetail?->medicine;
            $medName = $firstMed !== null ? (string) ($firstMed->nama ?? 'Obat') : 'Obat';
            throw ValidationException::withMessages([
                $errorField => ["Stok aktif obat {$medName} tidak mencukupi untuk jumlah yang diminta."],
            ]);
        }

        return $allocs;
    }

    /** @param array<int, array{stock_log: StockLog, requested_qty: int}> $stockAllocations */
    private function registerAllocation(array &$stockAllocations, StockLog $log, int $qty): void
    {
        if (! isset($stockAllocations[$log->id])) {
            $stockAllocations[$log->id] = [
                'stock_log' => $log,
                'requested_qty' => 0,
            ];
        }
        $stockAllocations[$log->id]['requested_qty'] += $qty;
    }

    /** @param array<int, array{stock_log: StockLog, requested_qty: int}> $stockAllocations */
    private function validateAggregateStock(array $stockAllocations): void
    {
        foreach ($stockAllocations as $entry) {
            $log = $entry['stock_log'];
            $needed = $entry['requested_qty'];
            $available = (int) $log->qty;
            if ($available < $needed) {
                $med = $log->invoiceDetail?->medicine;
                $medName = $med !== null ? (string) ($med->nama ?? 'Obat') : 'Obat';
                $wh = $log->warehouse;
                $whName = $wh !== null ? (string) ($wh->nama ?? 'Gudang') : 'Gudang';
                throw ValidationException::withMessages([
                    'items' => ["Stok aktif {$medName} di {$whName} tidak mencukupi (tersedia: {$available}, diminta: {$needed})."],
                ]);
            }
        }
    }
}
