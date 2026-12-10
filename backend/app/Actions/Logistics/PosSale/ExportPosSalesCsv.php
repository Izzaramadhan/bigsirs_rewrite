<?php

namespace App\Actions\Logistics\PosSale;

use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\PosSaleState;
use App\Support\SimpleXlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportPosSalesCsv
{
    public function __construct(private readonly QueryPosSales $queryAction) {}

    public function handle(ListPosSalesRequest $request): StreamedResponse
    {
        $sales = $request->apply($this->queryAction->handle())->get();
        $filename = 'penjualan-bebas-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(static function () use ($sales): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No',
                'No Transaksi',
                'Tanggal',
                'Pembeli',
                'Jumlah Item',
                'Total Kuantitas',
                'Total',
                'Gudang',
                'Status',
                'Sumber Nominal',
            ]);

            foreach ($sales as $index => $sale) {
                $totalQty = 0.0;
                $totalAmount = 0.0;
                $warehouses = [];
                $state = $sale->posSaleState;
                $estimated = $state === null;

                foreach ($sale->items as $detail) {
                    /** @var GoodsIssueDetail $detail */
                    $qty = (float) ($detail->jumlah ?? 0);
                    $stock = $detail->stockLog;
                    $recordedPrice = $detail->recordedPosSalePrice();
                    $unitPrice = $recordedPrice ?? $detail->resolveUnitPrice();
                    $estimated = $estimated || $recordedPrice === null;
                    $totalQty += $qty;
                    $totalAmount += round($qty * $unitPrice, 2);

                    if ($stock !== null && $stock->warehouse !== null) {
                        $warehouses[$stock->id_gudang] = $stock->warehouse->nama ?? ('Gudang #'.$stock->id_gudang);
                    }
                }

                $dateStr = Invoice::normalizeDateValue($sale->tanggal);
                $txCode = 'POS-'.str_replace('-', '', $dateStr !== '' ? $dateStr : now()->format('Ymd')).'-'.str_pad((string) $sale->id, 4, '0', STR_PAD_LEFT);
                $buyerName = $sale->pembeli !== null && trim($sale->pembeli) !== '' ? $sale->pembeli : '-';
                $warehouseSummary = $warehouses !== [] ? implode(', ', $warehouses) : '-';

                fputcsv($handle, [
                    (string) ($index + 1),
                    SimpleXlsxWriter::sanitizeFormula($txCode),
                    SimpleXlsxWriter::sanitizeFormula($sale->formattedDate()),
                    SimpleXlsxWriter::sanitizeFormula($buyerName),
                    (string) $sale->items->count(),
                    (string) round($totalQty, 2),
                    (string) round($totalAmount, 2),
                    SimpleXlsxWriter::sanitizeFormula($warehouseSummary),
                    match ($state?->status) {
                        PosSaleState::DRAFT => 'Draf',
                        PosSaleState::COMPLETED => 'Selesai',
                        PosSaleState::CANCELLED => 'Dibatalkan',
                        default => 'Riwayat',
                    },
                    $estimated ? 'Estimasi harga saat ini' : 'Harga tercatat',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
