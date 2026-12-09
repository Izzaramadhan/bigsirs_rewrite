<?php

namespace App\Actions\Logistics\Mutation;

use App\Http\Requests\Logistics\Mutation\ListStockMutationsRequest;
use App\Models\Logistics\StockMutation;
use App\Support\SimpleXlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportStockMutationsCsv
{
    public function handle(ListStockMutationsRequest $request): StreamedResponse
    {
        $mutations = $request->apply(
            StockMutation::query()->with(SaveStockMutation::RELATIONS)
        )->get();

        $filename = 'data-mutasi-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(static function () use ($mutations): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'No',
                'Nomor Mutasi',
                'Tanggal',
                'Gudang Asal',
                'Gudang Tujuan',
                'Jumlah Item Lot',
                'Total Kuantitas',
                'Catatan',
            ]);

            foreach ($mutations as $index => $mutation) {
                $sourceName = $mutation->sourceWarehouse !== null
                    ? ($mutation->sourceWarehouse->nama ?? ('Gudang #'.$mutation->id_gudang_asal))
                    : ('Gudang #'.$mutation->id_gudang_asal);
                $targetName = $mutation->targetWarehouse !== null
                    ? ($mutation->targetWarehouse->nama ?? ('Gudang #'.$mutation->id_gudang_tujuan))
                    : ('Gudang #'.$mutation->id_gudang_tujuan);

                fputcsv($handle, [
                    $index + 1,
                    SimpleXlsxWriter::sanitizeFormula($mutation->mutationNumber()),
                    SimpleXlsxWriter::sanitizeFormula($mutation->formattedDate()),
                    SimpleXlsxWriter::sanitizeFormula($sourceName),
                    SimpleXlsxWriter::sanitizeFormula($targetName),
                    (string) $mutation->items->count(),
                    (string) $mutation->items->sum('qty'),
                    SimpleXlsxWriter::sanitizeFormula($mutation->note === '' ? null : $mutation->note),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
