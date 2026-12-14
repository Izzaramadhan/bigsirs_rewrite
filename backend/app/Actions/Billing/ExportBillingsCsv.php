<?php

namespace App\Actions\Billing;

use App\Http\Requests\Billing\ListBillingsRequest;
use App\Models\Admission\Visit;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Mengekspor daftar billing rawat jalan terfilter ke format CSV yang aman dari injeksi formula.
 */
final class ExportBillingsCsv
{
    public function __construct(
        private readonly ListBillings $listBillings,
        private readonly BillingReconciler $reconciler,
    ) {}

    public function handle(ListBillingsRequest $request): StreamedResponse
    {
        $query = $request->apply($this->listBillings->buildQuery());
        $filename = 'billing-rawat-jalan-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM untuk Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Visit ID',
                'No. Kunjungan',
                'No. Invoice',
                'Tanggal Layanan',
                'No. Antrean',
                'No. RM',
                'Nama Pasien',
                'Poliklinik',
                'DPJP',
                'Penjamin',
                'Status Pemeriksaan',
                'Status Farmasi',
                'Status Tagihan',
                'Subtotal Item',
                'Diskon Tagihan',
                'Total Tagihan Bersih',
                'Sudah Dibayar',
                'Sisa Tagihan',
            ]);

            foreach ($query->lazy(200) as $visit) {
                /** @var Visit $visit */
                $row = $this->reconciler->reconcile($visit, includeItems: false, readOnlyContext: false);

                fputcsv($out, [
                    $row['visit_id'],
                    $this->safeCell($row['visit_number'] ?? ''),
                    $this->safeCell($row['invoice_number'] ?? ''),
                    $this->safeCell($row['service_date'] ?? ''),
                    $this->safeCell($row['queue_number'] ?? ''),
                    $this->safeCell($row['medical_record_number'] ?? ''),
                    $this->safeCell($row['patient_name'] ?? ''),
                    $this->safeCell($row['polyclinic'] ?? ''),
                    $this->safeCell($row['doctor'] ?? ''),
                    $this->safeCell($row['guarantor'] ?? ''),
                    $this->safeCell($row['exam_status'] ?? ''),
                    $this->safeCell($row['pharmacy_status'] ?? ''),
                    $this->safeCell($row['status'] ?? ''),
                    (int) ($row['verified_subtotal'] ?? 0),
                    (int) ($row['bill_discount'] ?? 0),
                    (int) ($row['net_total'] ?? 0),
                    (int) ($row['paid_amount'] ?? 0),
                    (int) ($row['remaining_balance'] ?? 0),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
