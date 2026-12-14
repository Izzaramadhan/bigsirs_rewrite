<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\GoodsIssueState;
use App\Support\SimpleXlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportGoodsIssuesCsv
{
    public function __construct(private readonly QueryGoodsIssues $queryAction) {}

    public function handle(ListGoodsIssuesRequest $request): StreamedResponse
    {
        $issues = $request->apply($this->queryAction->handle())->get();
        $filename = 'pengeluaran-barang-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(static function () use ($issues): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'No',
                'Tanggal',
                'Petugas',
                'Keperluan',
                'Penerima',
                'Jumlah Item',
                'Total Kuantitas',
                'Estimasi Nilai',
                'Status',
            ]);

            foreach ($issues as $index => $issue) {
                $employee = $issue->employee;
                $person = $employee !== null ? $employee->person : null;
                $officerName = $person !== null && trim((string) $person->nama) !== ''
                    ? $person->nama
                    : ($issue->id_pegawai > 0 ? 'Pegawai #'.$issue->id_pegawai : '-');

                $state = $issue->goodsIssueState;
                $recipientName = $state?->recipient_name;
                if (($recipientName === null || trim($recipientName) === '') && $state?->recipientEmployee?->person !== null) {
                    $recipientName = $state->recipientEmployee->person->nama;
                }
                $recipientDisplay = $recipientName !== null && trim($recipientName) !== '' ? $recipientName : '-';

                $totalQty = 0.0;
                $totalValue = 0.0;
                foreach ($issue->items as $detail) {
                    /** @var GoodsIssueDetail $detail */
                    $qty = (float) ($detail->jumlah ?? 0);
                    $unitPrice = $detail->recordedGoodsIssuePrice() ?? $detail->resolveUnitPrice();
                    $totalQty += $qty;
                    $totalValue += round($qty * $unitPrice, 2);
                }

                fputcsv($handle, [
                    (string) ($index + 1),
                    SimpleXlsxWriter::sanitizeFormula($issue->formattedDate()),
                    SimpleXlsxWriter::sanitizeFormula($officerName),
                    SimpleXlsxWriter::sanitizeFormula($issue->keperluan),
                    SimpleXlsxWriter::sanitizeFormula($recipientDisplay),
                    (string) $issue->items->count(),
                    (string) round($totalQty, 2),
                    (string) round($totalValue, 2),
                    GoodsIssueState::label($state->status ?? GoodsIssueState::HISTORICAL),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
