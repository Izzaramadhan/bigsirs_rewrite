<?php

namespace App\Actions\Logistics\Invoice;

use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutationDetail;
use App\Models\Logistics\StockOpnameCount;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveInvoice
{
    /** @var array<int, string> */
    public const LIST_RELATIONS = [
        'supplier:id,nama,telp,alamat',
        'items:id,id_lgs_faktur,id_obat,qty,harga_beli,diskon,ed,batch,qty_send,repackaged_status',
        'items.invoice:id,diskon',
        'items.stockLog:id,id_lgs_faktur_detail,id_gudang,qty,harga_jual',
        'items.stockLog.warehouse:id,kode,nama',
    ];

    /** @var array<int, string> */
    public const DETAIL_RELATIONS = [
        'supplier:id,nama,telp,alamat',
        'items:id,id_lgs_faktur,id_obat,qty,harga_beli,diskon,ed,batch,qty_send,repackaged_status',
        'items.invoice:id,diskon',
        'items.medicine:id,kode,nama,id_satuan_obat',
        'items.medicine.unit:id,nama',
        'items.stockLog:id,id_lgs_faktur_detail,id_gudang,qty,harga_jual,tanggal_transaksi',
        'items.stockLog.warehouse:id,kode,nama',
    ];

    /**
     * Simpan faktur pembelian beserta rincian dan penerimaan stok awal ke lgs_log_stok
     * dalam satu transaksi database.
     *
     * @param  array{
     *     nomor: string,
     *     id_supplier: int,
     *     warehouse_id: int,
     *     tanggal: string,
     *     jatuh_tempo: string|null,
     *     due_date_provided?: bool,
     *     tanggal_lunas?: string|null,
     *     lunas: int,
     *     tax_type: 'non_tax'|'ppn_11',
     *     keterangan: string|null,
     * }  $columns
     * @param  array<int, array{
     *     medicine_id: int,
     *     quantity: int,
     *     price: float,
     *     discount_type: 'percentage'|'nominal',
     *     discount: float,
     *     is_repack: bool,
     *     margin: float,
     *     batch_number: string,
     *     expired_date: string,
     * }>  $items
     */
    public function handle(array $columns, array $items): Invoice
    {
        return DB::transaction(function () use ($columns, $items): Invoice {
            $this->assertUniqueNumber($columns['nomor']);
            $supplier = $this->lockActiveSupplier($columns['id_supplier']);
            $warehouse = $this->lockActiveWarehouse($columns['warehouse_id']);
            $prepared = $this->prepareItemsAndTotals($columns['tax_type'], $items);

            $isPaid = $columns['lunas'] === 1;
            $invoiceDate = $columns['tanggal'];
            if (! $isPaid && $prepared['total_amount'] <= 0.0) {
                throw ValidationException::withMessages([
                    'status' => ['Gunakan status Lunas apabila total faktur bernilai Rp0.'],
                ]);
            }

            $paidAt = null;
            if ($isPaid) {
                $today = Carbon::today()->toDateString();
                $paidAt = $columns['tanggal_lunas'] ?? ($today < $invoiceDate ? $invoiceDate : $today);
                if ($paidAt < $invoiceDate) {
                    throw ValidationException::withMessages([
                        'paid_at' => ['Tanggal pelunasan tidak boleh lebih awal dari tanggal faktur.'],
                    ]);
                }
            } else {
                $dueDate = $columns['jatuh_tempo'];
                if ($dueDate === null || $dueDate === '') {
                    throw ValidationException::withMessages([
                        'due_date' => ['Tanggal jatuh tempo wajib diisi saat status Belum Lunas.'],
                    ]);
                }
                if ($dueDate < $invoiceDate) {
                    throw ValidationException::withMessages([
                        'due_date' => ['Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.'],
                    ]);
                }
            }

            $invoice = Invoice::create([
                'nomor' => $columns['nomor'],
                'id_supplier' => $supplier->id,
                'tanggal' => $invoiceDate,
                'jumlah' => $prepared['subtotal_gross'],
                'diskon' => $prepared['total_discount'],
                'ppn' => $prepared['ppn'],
                'total' => $prepared['total_amount'],
                'lunas' => $isPaid ? 1 : 0,
                'jatuh_tempo' => $isPaid ? null : $columns['jatuh_tempo'],
                'keterangan' => $columns['keterangan'],
                'status' => 1,
                'tanggal_lunas' => $paidAt,
                'jumlah_bayar' => $isPaid ? $prepared['total_amount'] : 0.0,
            ]);

            $this->createDetailsAndStock($invoice, $warehouse->id, $columns['tanggal'], $prepared['items']);

            return $invoice->load(self::DETAIL_RELATIONS);
        });
    }

    /**
     * Koreksi faktur pembelian: bila belum ada pergerakan stok lanjutan, perbarui rincian & stok atomik;
     * bila stok sudah dipakai transaksi lain, hanya izinkan pembaruan metadata faktur.
     *
     * @param  array{
     *     nomor: string,
     *     id_supplier: int,
     *     warehouse_id: int,
     *     tanggal: string,
     *     jatuh_tempo: string|null,
     *     due_date_provided?: bool,
     *     tanggal_lunas?: string|null,
     *     lunas: int,
     *     tax_type: 'non_tax'|'ppn_11',
     *     keterangan: string|null,
     * }  $columns
     * @param  array<int, array{
     *     medicine_id: int,
     *     quantity: int,
     *     price: float,
     *     discount_type: 'percentage'|'nominal',
     *     discount: float,
     *     is_repack: bool,
     *     margin: float,
     *     batch_number: string,
     *     expired_date: string,
     * }>  $items
     */
    public function update(int $id, array $columns, array $items): Invoice
    {
        return DB::transaction(function () use ($id, $columns, $items): Invoice {
            $invoice = Invoice::query()->where('status', 1)->lockForUpdate()->findOrFail($id);
            $this->assertUniqueNumber($columns['nomor'], $invoice->id);
            $supplier = $this->lockActiveSupplier($columns['id_supplier']);
            $warehouse = $this->lockActiveWarehouse($columns['warehouse_id']);
            $prepared = $this->prepareItemsAndTotals($columns['tax_type'], $items);

            $existingDetails = InvoiceDetail::query()
                ->where('id_lgs_faktur', $invoice->id)
                ->where('status', 1)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $downstreamReason = $this->downstreamStockReason($existingDetails);
            $currentTotal = round((float) $invoice->total, 2);
            $existingPaidAmount = $invoice->jumlah_bayar !== null
                ? round((float) $invoice->jumlah_bayar, 2)
                : ($invoice->isPaid() ? $currentTotal : 0.0);

            $receiptDateMatches = $invoice->formattedInvoiceDate() === $columns['tanggal'];
            $taxTypeForComparison = $downstreamReason === null && $prepared['ppn'] === 0.0 && (float) $invoice->ppn === 0.0
                ? 'non_tax'
                : $columns['tax_type'];
            $itemsMatch = ($downstreamReason !== null || $receiptDateMatches)
                && $this->itemsMatchExisting($invoice, $existingDetails, $warehouse->id, $taxTypeForComparison, $prepared['items']);

            if ($downstreamReason !== null && ! $itemsMatch) {
                throw ValidationException::withMessages([
                    'items' => [$downstreamReason.' Item, gudang, atau pajak faktur tidak dapat dikoreksi karena stok sudah bergerak.'],
                ]);
            }

            if ($itemsMatch) {
                $paymentState = $this->resolvePaymentStateAfterCorrection(
                    $invoice,
                    $existingPaidAmount,
                    $currentTotal,
                    $columns['tanggal'],
                    $columns['jatuh_tempo'],
                    $columns['due_date_provided'] ?? false,
                );

                $invoice->update([
                    'nomor' => $columns['nomor'],
                    'id_supplier' => $supplier->id,
                    'tanggal' => $columns['tanggal'],
                    'keterangan' => $columns['keterangan'],
                    ...$paymentState,
                ]);

                return $invoice->load(self::DETAIL_RELATIONS);
            }

            if ($prepared['total_amount'] < $currentTotal && $existingPaidAmount > $prepared['total_amount']) {
                throw ValidationException::withMessages([
                    'items' => ['Total faktur hasil koreksi lebih kecil dari jumlah pembayaran yang sudah tercatat.'],
                ]);
            }

            $paymentState = $this->resolvePaymentStateAfterCorrection(
                $invoice,
                $existingPaidAmount,
                $prepared['total_amount'],
                $columns['tanggal'],
                $columns['jatuh_tempo'],
                $columns['due_date_provided'] ?? false,
            );

            $this->archiveDetailsAndStock($existingDetails);

            $invoice->update([
                'nomor' => $columns['nomor'],
                'id_supplier' => $supplier->id,
                'tanggal' => $columns['tanggal'],
                'jumlah' => $prepared['subtotal_gross'],
                'diskon' => $prepared['total_discount'],
                'ppn' => $prepared['ppn'],
                'total' => $prepared['total_amount'],
                'keterangan' => $columns['keterangan'],
                ...$paymentState,
            ]);

            $this->createDetailsAndStock($invoice, $warehouse->id, $columns['tanggal'], $prepared['items']);

            return $invoice->load(self::DETAIL_RELATIONS);
        });
    }

    /**
     * Pertahankan pembayaran tercatat dan hitung ulang status pelunasan serta konsistensi tanggal faktur.
     *
     * @return array{lunas: int, jumlah_bayar: float, tanggal_lunas: string|null, jatuh_tempo: string|null}
     */
    private function resolvePaymentStateAfterCorrection(
        Invoice $invoice,
        float $existingPaidAmount,
        float $targetTotal,
        string $invoiceDate,
        ?string $dueDate,
        bool $dueDateProvided = false,
    ): array {
        $isSettled = $existingPaidAmount >= $targetTotal;

        if ($isSettled) {
            $recordedPaidAt = $invoice->formattedPaidAt();
            if ($recordedPaidAt !== null && $recordedPaidAt < $invoiceDate) {
                throw ValidationException::withMessages([
                    'invoice_date' => ["Tanggal faktur tidak boleh melebihi tanggal pelunasan yang sudah tercatat ({$recordedPaidAt})."],
                ]);
            }

            $today = Carbon::today()->toDateString();

            return [
                'lunas' => 1,
                'jumlah_bayar' => $existingPaidAmount,
                'tanggal_lunas' => $recordedPaidAt ?? ($today < $invoiceDate ? $invoiceDate : $today),
                'jatuh_tempo' => null,
            ];
        }

        $effectiveDueDate = $dueDateProvided ? $dueDate : ($dueDate ?? $invoice->formattedDueDate());
        if ($effectiveDueDate === null || $effectiveDueDate === '') {
            throw ValidationException::withMessages([
                'due_date' => ['Tanggal jatuh tempo wajib diisi saat faktur berstatus Belum Lunas.'],
            ]);
        }

        if ($effectiveDueDate < $invoiceDate) {
            throw ValidationException::withMessages([
                'due_date' => ['Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.'],
            ]);
        }

        return [
            'lunas' => 0,
            'jumlah_bayar' => $existingPaidAmount,
            'tanggal_lunas' => null,
            'jatuh_tempo' => $effectiveDueDate,
        ];
    }

    /**
     * Perbarui pembayaran dan status pelunasan faktur.
     *
     * @param  array{
     *     status: string,
     *     paid_amount: float|int|string,
     *     paid_at?: string|null,
     *     due_date?: string|null,
     *     due_date_provided?: bool,
     *     notes?: string|null,
     * }  $data
     */
    public function updatePayment(int $id, array $data): Invoice
    {
        return DB::transaction(function () use ($id, $data): Invoice {
            $invoice = Invoice::query()->where('status', 1)->lockForUpdate()->findOrFail($id);
            $totalAmount = round((float) $invoice->total, 2);
            $paidAmount = round((float) $data['paid_amount'], 2);

            if ($paidAmount > $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => ['Jumlah pembayaran tidak boleh melebihi total faktur.'],
                ]);
            }

            $invoiceDate = $invoice->formattedInvoiceDate();
            $isPaid = $data['status'] === 'Lunas';

            if ($isPaid) {
                if ($paidAmount < $totalAmount) {
                    throw ValidationException::withMessages([
                        'paid_amount' => ['Jumlah pembayaran harus sama dengan total faktur untuk status Lunas.'],
                    ]);
                }
                $today = Carbon::today()->toDateString();
                $defaultPaidAt = $invoiceDate !== null && $today < $invoiceDate ? $invoiceDate : $today;
                $paidAt = isset($data['paid_at']) && $data['paid_at'] !== '' ? (string) $data['paid_at'] : $defaultPaidAt;
                if ($invoiceDate !== null && $paidAt < $invoiceDate) {
                    throw ValidationException::withMessages([
                        'paid_at' => ['Tanggal pelunasan tidak boleh lebih awal dari tanggal faktur.'],
                    ]);
                }

                $invoice->lunas = 1;
                $invoice->jumlah_bayar = $totalAmount;
                $invoice->tanggal_lunas = $paidAt;
                $invoice->jatuh_tempo = null;
            } else {
                if ($paidAmount >= $totalAmount) {
                    throw ValidationException::withMessages([
                        'status' => ['Gunakan status Lunas apabila jumlah pembayaran sudah melunasi total faktur.'],
                    ]);
                }

                $dueDate = $data['due_date'] ?? null;
                $effectiveDueDate = ($data['due_date_provided'] ?? false)
                    ? $dueDate
                    : ($dueDate ?? $invoice->formattedDueDate());
                if ($effectiveDueDate === null || $effectiveDueDate === '') {
                    throw ValidationException::withMessages([
                        'due_date' => ['Tanggal jatuh tempo wajib diisi saat status pembayaran Belum Lunas.'],
                    ]);
                }
                if ($invoiceDate !== null && $effectiveDueDate < $invoiceDate) {
                    throw ValidationException::withMessages([
                        'due_date' => ['Tanggal jatuh tempo tidak boleh lebih awal dari tanggal faktur.'],
                    ]);
                }

                $invoice->lunas = 0;
                $invoice->jumlah_bayar = $paidAmount;
                $invoice->tanggal_lunas = null;
                $invoice->jatuh_tempo = $effectiveDueDate;
            }

            if (array_key_exists('notes', $data) && $data['notes'] !== null) {
                $invoice->keterangan = $data['notes'];
            }

            $invoice->save();

            return $invoice->load(self::DETAIL_RELATIONS);
        });
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $invoice = Invoice::query()->where('status', 1)->lockForUpdate()->findOrFail($id);
            $details = InvoiceDetail::query()
                ->where('id_lgs_faktur', $invoice->id)
                ->where('status', 1)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $downstreamReason = $this->downstreamStockReason($details);
            if ($downstreamReason !== null) {
                abort(409, $downstreamReason.' Faktur tidak dapat dibatalkan.');
            }

            $this->archiveDetailsAndStock($details);

            $invoice->update(['status' => 0]);
            $invoice->delete();
        });
    }

    /** @param Collection<int, InvoiceDetail> $details */
    private function archiveDetailsAndStock(Collection $details): void
    {
        foreach ($details as $detail) {
            $logs = StockLog::query()
                ->where('id_lgs_faktur_detail', $detail->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();
            foreach ($logs as $log) {
                $log->update(['status' => 0]);
                $log->delete();
            }
            $detail->update(['status' => 0]);
            $detail->delete();
        }
    }

    private function assertUniqueNumber(string $nomor, ?int $ignoreId = null): void
    {
        $query = Invoice::query()->withDeleted()->where('nomor', $nomor);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->lockForUpdate()->exists()) {
            throw ValidationException::withMessages([
                'invoice_number' => ['Nomor faktur sudah pernah digunakan.'],
            ]);
        }
    }

    private function lockActiveSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()->lockForUpdate()->find($supplierId);
        if ($supplier === null || ! $supplier->isActive()) {
            throw ValidationException::withMessages([
                'supplier_id' => ['Supplier tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        return $supplier;
    }

    private function lockActiveWarehouse(int $warehouseId): Warehouse
    {
        $warehouse = Warehouse::query()->lockForUpdate()->find($warehouseId);
        if ($warehouse === null || ! $warehouse->isActive()) {
            throw ValidationException::withMessages([
                'warehouse_id' => ['Gudang penerima tidak ditemukan atau sudah tidak aktif.'],
            ]);
        }

        return $warehouse;
    }

    /**
     * @param  array<int, array{
     *     medicine_id: int,
     *     quantity: int,
     *     price: float,
     *     discount_type: 'percentage'|'nominal',
     *     discount: float,
     *     is_repack: bool,
     *     margin: float,
     *     batch_number: string,
     *     expired_date: string,
     * }>  $items
     * @return array{
     *     subtotal_gross: float,
     *     total_discount: float,
     *     ppn: float,
     *     total_amount: float,
     *     items: list<array{
     *         medicine_id: int,
     *         qty: int,
     *         harga_beli: float,
     *         item_discount: float,
     *         ed: string,
     *         batch: string,
     *         repackaged_status: int,
     *         harga_jual: float,
     *     }>,
     * }
     */
    private function prepareItemsAndTotals(string $taxType, array $items): array
    {
        $medicineIds = array_values(array_unique(array_map(
            static fn (array $item): int => $item['medicine_id'],
            $items,
        )));
        sort($medicineIds);

        $medicines = Medicine::query()
            ->whereIn('id', $medicineIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'status'])
            ->keyBy('id');

        $subtotalGross = 0.0;
        $totalDiscount = 0.0;
        $preparedItems = [];

        foreach ($items as $index => $item) {
            $medicine = $medicines->get($item['medicine_id']);
            if ($medicine === null || ! $medicine->isActive()) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => ['Obat tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $qty = $item['quantity'];
            $unitPrice = $item['price'];
            $gross = round($qty * $unitPrice, 2);
            $subtotalGross += $gross;

            if ($item['discount_type'] === 'nominal') {
                if ($item['discount'] > $gross) {
                    throw ValidationException::withMessages([
                        "items.{$index}.discount" => ['Diskon nominal tidak boleh melebihi subtotal item.'],
                    ]);
                }
                $itemDiscount = round($item['discount'], 2);
            } else {
                if ($item['discount'] > 100.0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.discount" => ['Diskon persentase maksimal 100%.'],
                    ]);
                }
                $itemDiscount = round($gross * ($item['discount'] / 100.0), 2);
            }

            $itemDiscount = min($gross, max(0.0, $itemDiscount));
            $totalDiscount += $itemDiscount;
            $sellingPrice = round($unitPrice * (1.0 + max(0.0, $item['margin'])), 2);

            $preparedItems[] = [
                'medicine_id' => $item['medicine_id'],
                'qty' => $qty,
                'harga_beli' => $unitPrice,
                'item_discount' => $itemDiscount,
                'ed' => $item['expired_date'],
                'batch' => $item['batch_number'],
                'repackaged_status' => $item['is_repack'] ? 1 : 0,
                'harga_jual' => $sellingPrice,
            ];
        }

        $subtotalGross = round($subtotalGross, 2);
        $totalDiscount = round($totalDiscount, 2);
        $dpp = max(0.0, round($subtotalGross - $totalDiscount, 2));
        $ppn = $taxType === 'ppn_11' ? round($dpp * 0.11, 2) : 0.0;
        $totalAmount = round($dpp + $ppn, 2);

        return [
            'subtotal_gross' => $subtotalGross,
            'total_discount' => $totalDiscount,
            'ppn' => $ppn,
            'total_amount' => $totalAmount,
            'items' => $preparedItems,
        ];
    }

    /**
     * @param  list<array{
     *     medicine_id: int,
     *     qty: int,
     *     harga_beli: float,
     *     item_discount: float,
     *     ed: string,
     *     batch: string,
     *     repackaged_status: int,
     *     harga_jual: float,
     * }>  $preparedItems
     */
    private function createDetailsAndStock(Invoice $invoice, int $warehouseId, string $invoiceDate, array $preparedItems): void
    {
        $transactionTimestamp = Carbon::parse($invoiceDate)
            ->setTimeFromTimeString(now()->format('H:i:s'))
            ->format('Y-m-d H:i:s');

        foreach ($preparedItems as $prepared) {
            $detail = InvoiceDetail::create([
                'id_lgs_faktur' => $invoice->id,
                'id_obat' => $prepared['medicine_id'],
                'qty' => $prepared['qty'],
                'harga_beli' => $prepared['harga_beli'],
                'diskon' => (string) $prepared['item_discount'],
                'ed' => $prepared['ed'],
                'batch' => $prepared['batch'],
                'status' => 1,
                'qty_send' => $prepared['qty'],
                'repackaged_status' => $prepared['repackaged_status'],
            ]);

            StockLog::create([
                'id_lgs_faktur_detail' => $detail->id,
                'id_gudang' => $warehouseId,
                'qty' => $prepared['qty'],
                'tanggal_transaksi' => $transactionTimestamp,
                'harga_jual' => $prepared['harga_jual'],
                'status' => 1,
            ]);
        }
    }

    /** @param Collection<int, InvoiceDetail> $details */
    private function downstreamStockReason(Collection $details): ?string
    {
        if ($details->isEmpty()) {
            return null;
        }

        $detailIds = $details->pluck('id')->all();
        if (StockMutationDetail::query()->whereIn('id_lgs_faktur_detail', $detailIds)->where('status', 1)->exists()) {
            return 'Faktur memiliki item yang sudah diproses pada Mutasi Barang.';
        }

        $stockLogsByDetail = StockLog::query()
            ->whereIn('id_lgs_faktur_detail', $detailIds)
            ->where('status', 1)
            ->lockForUpdate()
            ->get()
            ->groupBy('id_lgs_faktur_detail');

        $stockLogIds = [];
        foreach ($details as $detail) {
            $logs = $stockLogsByDetail->get($detail->id, collect());
            if ($logs->count() !== 1) {
                return 'Saldo stok penerimaan faktur sudah berubah.';
            }
            $log = $logs->first();
            if ($log === null || (int) $log->qty !== (int) $detail->qty) {
                return 'Saldo stok penerimaan faktur sudah berkurang atau disesuaikan.';
            }
            $stockLogIds[] = $log->id;
        }

        if ($stockLogIds !== []) {
            if (GoodsIssueDetail::query()->whereIn('id_lgs_log_stok', $stockLogIds)->where('status', 1)->exists()) {
                return 'Stok faktur sudah digunakan pada Pengeluaran Barang atau Penjualan Bebas.';
            }
            if (StockOpnameCount::query()->whereIn('id_lgs_log_stok', $stockLogIds)->exists()) {
                return 'Stok faktur sudah memiliki catatan Stok Opname.';
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, InvoiceDetail>  $existingDetails
     * @param  list<array{
     *     medicine_id: int,
     *     qty: int,
     *     harga_beli: float,
     *     item_discount: float,
     *     ed: string,
     *     batch: string,
     *     repackaged_status: int,
     *     harga_jual: float,
     * }>  $newItems
     */
    private function itemsMatchExisting(
        Invoice $invoice,
        Collection $existingDetails,
        int $warehouseId,
        string $taxType,
        array $newItems,
    ): bool {
        $existingTaxType = ((float) ($invoice->ppn ?? 0)) > 0 ? 'ppn_11' : 'non_tax';
        if ($existingTaxType !== $taxType || $existingDetails->count() !== count($newItems)) {
            return false;
        }

        $stockLogs = StockLog::query()
            ->whereIn('id_lgs_faktur_detail', $existingDetails->pluck('id')->all())
            ->where('status', 1)
            ->get()
            ->keyBy('id_lgs_faktur_detail');

        foreach ($existingDetails->values() as $index => $detail) {
            $next = $newItems[$index] ?? null;
            $log = $stockLogs->get($detail->id);
            if ($next === null || $log === null) {
                return false;
            }
            $breakdown = $detail->discountBreakdown((float) $invoice->diskon);

            if ((int) $log->id_gudang !== $warehouseId
                || (int) $detail->id_obat !== $next['medicine_id']
                || (int) $detail->qty !== $next['qty']
                || round((float) $detail->harga_beli, 2) !== round($next['harga_beli'], 2)
                || round($breakdown['discount_amount'], 2) !== round($next['item_discount'], 2)
                || (string) $detail->ed !== $next['ed']
                || (string) $detail->batch !== $next['batch']
                || (int) ($detail->repackaged_status ?? 0) !== $next['repackaged_status']
                || round((float) $log->harga_jual, 2) !== round($next['harga_jual'], 2)) {
                return false;
            }
        }

        return true;
    }
}
