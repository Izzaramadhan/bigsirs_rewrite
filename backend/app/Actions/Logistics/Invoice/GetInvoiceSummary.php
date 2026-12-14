<?php

namespace App\Actions\Logistics\Invoice;

use App\Http\Requests\Logistics\Invoice\ListInvoicesRequest;
use App\Models\Logistics\Invoice;

final class GetInvoiceSummary
{
    /**
     * @return array{
     *     total_count: int,
     *     total_amount: float,
     *     paid_count: int,
     *     paid_amount: float,
     *     overpayment_amount: float,
     *     paid_percentage: string,
     *     unpaid_count: int,
     *     unpaid_amount: float,
     *     unpaid_percentage: string,
     *     overdue_count: int,
     * }
     */
    public function handle(ListInvoicesRequest $request): array
    {
        $today = now()->toDateString();

        $query = $request->apply(Invoice::query())->reorder();

        $isPaidExpr = '(lunas = 1 OR ROUND(COALESCE(total, 0), 2) = 0)';
        $isUnpaidExpr = '((lunas IS NULL OR lunas != 1) AND ROUND(COALESCE(total, 0), 2) != 0)';
        $rowPaidExpr = 'CASE '
            .'WHEN jumlah_bayar IS NOT NULL THEN jumlah_bayar '
            ."WHEN {$isPaidExpr} THEN COALESCE(total, 0) "
            .'ELSE 0 '
            .'END';
        $nonNegativeTotalExpr = '(CASE WHEN COALESCE(total, 0) > 0 THEN COALESCE(total, 0) ELSE 0 END)';
        $rowOverpaymentExpr = 'CASE '
            ."WHEN ({$rowPaidExpr}) > {$nonNegativeTotalExpr} THEN ({$rowPaidExpr}) - {$nonNegativeTotalExpr} "
            .'ELSE 0 '
            .'END';
        $rowRemainingExpr = 'CASE '
            ."WHEN {$isPaidExpr} THEN 0 "
            .'WHEN COALESCE(total, 0) - COALESCE(jumlah_bayar, 0) <= 0 THEN 0 '
            .'ELSE COALESCE(total, 0) - COALESCE(jumlah_bayar, 0) '
            .'END';

        /** @var object{
         *     total_count: int|string|null,
         *     total_amount: float|string|null,
         *     paid_count: int|string|null,
         *     paid_amount: float|string|null,
         *     overpayment_amount: float|string|null,
         *     unpaid_count: int|string|null,
         *     unpaid_amount: float|string|null,
         *     overdue_count: int|string|null,
         * }|null $stats
         */
        $stats = $query->selectRaw(
            'COUNT(*) as total_count, '
            .'COALESCE(SUM(total), 0) as total_amount, '
            ."SUM(CASE WHEN {$isPaidExpr} THEN 1 ELSE 0 END) as paid_count, "
            ."COALESCE(SUM({$rowPaidExpr}), 0) as paid_amount, "
            ."COALESCE(SUM({$rowOverpaymentExpr}), 0) as overpayment_amount, "
            ."SUM(CASE WHEN {$isUnpaidExpr} THEN 1 ELSE 0 END) as unpaid_count, "
            ."COALESCE(SUM({$rowRemainingExpr}), 0) as unpaid_amount, "
            ."SUM(CASE WHEN {$isUnpaidExpr} AND jatuh_tempo IS NOT NULL AND jatuh_tempo >= '1000-01-01' AND jatuh_tempo < ? THEN 1 ELSE 0 END) as overdue_count",
            [$today],
        )->first();

        $totalCount = (int) ($stats->total_count ?? 0);
        $totalAmount = round((float) ($stats->total_amount ?? 0), 2);
        $paidCount = (int) ($stats->paid_count ?? 0);
        $paidAmount = round((float) ($stats->paid_amount ?? 0), 2);
        $overpaymentAmount = round((float) ($stats->overpayment_amount ?? 0), 2);
        $unpaidCount = (int) ($stats->unpaid_count ?? 0);
        $unpaidAmount = round((float) ($stats->unpaid_amount ?? 0), 2);
        $overdueCount = (int) ($stats->overdue_count ?? 0);

        $paidPercentage = $totalCount > 0 ? number_format(($paidCount / $totalCount) * 100, 1) : '0';
        $unpaidPercentage = $totalCount > 0 ? number_format(($unpaidCount / $totalCount) * 100, 1) : '0';

        return [
            'total_count' => $totalCount,
            'total_amount' => $totalAmount,
            'paid_count' => $paidCount,
            'paid_amount' => $paidAmount,
            'overpayment_amount' => $overpaymentAmount,
            'paid_percentage' => $paidPercentage,
            'unpaid_count' => $unpaidCount,
            'unpaid_amount' => $unpaidAmount,
            'unpaid_percentage' => $unpaidPercentage,
            'overdue_count' => $overdueCount,
        ];
    }
}
