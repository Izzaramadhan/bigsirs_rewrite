<?php

namespace App\Actions\Logistics\StockOpname;

use App\Http\Requests\Logistics\StockOpname\ListStockOpnamesRequest;
use App\Models\Logistics\Invoice;
use App\Support\SimpleXlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportStockOpnamesCsv
{
    public function __construct(private readonly QueryStockOpnames $queryAction) {}

    public function handle(ListStockOpnamesRequest $request): StreamedResponse
    {
        $stocks = $request->apply($this->queryAction->handle($request))->get();
        $filename = 'stok-opname-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(static function () use ($stocks): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'ID',
                'Gudang',
                'Kode Obat',
                'Nama Obat',
                'Satuan',
                'Nomor Batch',
                'Kedaluwarsa',
                'Harga Jual',
                'Stok Saat Ini',
            ]);

            foreach ($stocks as $stock) {
                $warehouse = $stock->warehouse;
                $detail = $stock->fakturDetail;
                $medicine = $detail !== null ? $detail->medicine : null;
                $unit = $medicine !== null ? $medicine->unit : null;

                $sellingPrice = (float) $stock->harga_jual;
                if ($sellingPrice <= 0 && $medicine !== null) {
                    $sellingPrice = (float) ($medicine->harga_jual ?? 0);
                }

                $expiredDate = $detail !== null ? Invoice::normalizeDateValue($detail->ed) : null;

                fputcsv($handle, [
                    (string) $stock->id,
                    SimpleXlsxWriter::sanitizeFormula($warehouse !== null ? $warehouse->nama : null),
                    SimpleXlsxWriter::sanitizeFormula($medicine !== null ? $medicine->kode : null),
                    SimpleXlsxWriter::sanitizeFormula($medicine !== null ? $medicine->nama : null),
                    SimpleXlsxWriter::sanitizeFormula($unit !== null ? $unit->nama : null),
                    SimpleXlsxWriter::sanitizeFormula($detail !== null ? $detail->batch : null),
                    SimpleXlsxWriter::sanitizeFormula($expiredDate),
                    (string) $sellingPrice,
                    (string) $stock->qty,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
