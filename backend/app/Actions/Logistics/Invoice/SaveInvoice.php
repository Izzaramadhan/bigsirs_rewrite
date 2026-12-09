<?php

namespace App\Actions\Logistics\Invoice;

use App\Models\Logistics\Invoice;
use App\Models\Logistics\InvoiceDetail;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\Supplier;
use App\Models\MasterData\Warehouse;
use Carbon\Carbon;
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
            $duplicateNumber = Invoice::query()
                ->withDeleted()
                ->where('nomor', $columns['nomor'])
                ->lockForUpdate()
                ->exists();

            if ($duplicateNumber) {
                throw ValidationException::withMessages([
                    'invoice_number' => ['Nomor faktur sudah pernah digunakan.'],
                ]);
            }

            $supplier = Supplier::query()
                ->lockForUpdate()
                ->find($columns['id_supplier']);

            if ($supplier === null || ! $supplier->isActive()) {
                throw ValidationException::withMessages([
                    'supplier_id' => ['Supplier tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $warehouse = Warehouse::query()
                ->lockForUpdate()
                ->find($columns['warehouse_id']);

            if ($warehouse === null || ! $warehouse->isActive()) {
                throw ValidationException::withMessages([
                    'warehouse_id' => ['Gudang penerima tidak ditemukan atau sudah tidak aktif.'],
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
            $ppn = $columns['tax_type'] === 'ppn_11' ? round($dpp * 0.11, 2) : 0.0;
            $totalAmount = round($dpp + $ppn, 2);
            $isPaid = $columns['lunas'] === 1;

            $invoice = Invoice::create([
                'nomor' => $columns['nomor'],
                'id_supplier' => $supplier->id,
                'tanggal' => $columns['tanggal'],
                'jumlah' => $subtotalGross,
                'diskon' => $totalDiscount,
                'ppn' => $ppn,
                'total' => $totalAmount,
                'lunas' => $isPaid ? 1 : 0,
                'jatuh_tempo' => $isPaid ? null : $columns['jatuh_tempo'],
                'keterangan' => $columns['keterangan'],
                'status' => 1,
                'tanggal_lunas' => $isPaid ? Carbon::today()->toDateString() : null,
                'jumlah_bayar' => $isPaid ? $totalAmount : 0.0,
            ]);

            $transactionTimestamp = Carbon::parse($columns['tanggal'])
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
                    'id_gudang' => $warehouse->id,
                    'qty' => $prepared['qty'],
                    'tanggal_transaksi' => $transactionTimestamp,
                    'harga_jual' => $prepared['harga_jual'],
                    'status' => 1,
                ]);
            }

            return $invoice->load(self::DETAIL_RELATIONS);
        });
    }
}
