<?php

namespace App\Actions\Logistics\Invoice;

use App\Http\Requests\Logistics\Invoice\ListInvoicesRequest;
use App\Models\Logistics\Invoice;
use App\Support\SimpleXlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportInvoicesCsv
{
    public function handle(ListInvoicesRequest $request): StreamedResponse
    {
        $invoices = $request->apply(
            Invoice::query()->with(SaveInvoice::LIST_RELATIONS)
        )->get();

        $filename = 'data-faktur-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(static function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'No',
                'Nomor Faktur',
                'Tanggal Faktur',
                'Supplier',
                'Gudang',
                'Subtotal (IDR)',
                'Diskon (IDR)',
                'PPN (IDR)',
                'Total (IDR)',
                'Status',
                'Jatuh Tempo',
            ]);

            foreach ($invoices as $index => $invoice) {
                $firstStockLog = $invoice->items->first()?->stockLog;
                $warehouseName = $firstStockLog?->warehouse?->nama;
                $isPaid = $invoice->isPaid();
                $dueDate = $isPaid ? '-' : ($invoice->formattedDueDate() ?? '-');

                $supplierName = $invoice->supplier !== null
                    ? ($invoice->supplier->nama ?? ('Supplier #'.$invoice->id_supplier))
                    : ('Supplier #'.$invoice->id_supplier);

                fputcsv($handle, [
                    $index + 1,
                    SimpleXlsxWriter::sanitizeFormula($invoice->nomor),
                    SimpleXlsxWriter::sanitizeFormula($invoice->formattedInvoiceDate()),
                    SimpleXlsxWriter::sanitizeFormula($supplierName),
                    SimpleXlsxWriter::sanitizeFormula($warehouseName),
                    (string) $invoice->jumlah,
                    (string) $invoice->diskon,
                    (string) ($invoice->ppn ?? 0),
                    (string) $invoice->total,
                    $isPaid ? 'Lunas' : 'Belum Lunas',
                    SimpleXlsxWriter::sanitizeFormula($dueDate),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
