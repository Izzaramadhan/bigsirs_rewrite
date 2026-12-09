<?php

namespace App\Actions\Logistics\PosSale;

use App\Actions\Logistics\LogisticsSummary;
use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;

final class GetPosSaleSummary
{
    public function __construct(private readonly QueryPosSales $queryAction) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ListPosSalesRequest $request): array
    {
        return LogisticsSummary::withSnapshot(function () use ($request): array {
            $filteredQuery = $request->apply($this->queryAction->handle());
            $filteredIds = (clone $filteredQuery)->reorder()->select('lgs_pengeluaran.id');

            $totalTransactions = (clone $filteredQuery)->reorder()->count();
            $todayTransactions = (clone $filteredQuery)->reorder()->whereDate('tanggal', now()->toDateString())->count();

            ['quantity' => $totalItemsSold, 'value' => $totalSales] = LogisticsSummary::outgoingTotals($filteredIds);

            $averageValue = $totalTransactions > 0 ? round($totalSales / $totalTransactions, 2) : 0.0;

            return [
                'total_transactions' => $totalTransactions,
                'today_transactions' => $todayTransactions,
                'total_items_sold' => $totalItemsSold,
                'total_sales' => $totalSales,
                'formatted_total_sales' => 'Rp'.number_format($totalSales, 0, ',', '.'),
                'average_transaction_value' => $averageValue,
                'price_is_estimated' => true,
                'price_source' => 'current_stock_or_master',
            ];
        });
    }
}
