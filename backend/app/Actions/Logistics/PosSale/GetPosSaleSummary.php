<?php

namespace App\Actions\Logistics\PosSale;

use App\Actions\Logistics\LogisticsSummary;
use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use App\Models\Logistics\PosSaleState;

final class GetPosSaleSummary
{
    public function __construct(private readonly QueryPosSales $queryAction) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ListPosSalesRequest $request): array
    {
        return LogisticsSummary::withSnapshot(function () use ($request): array {
            $filteredQuery = $request->apply($this->queryAction->handle())
                ->whereDoesntHave('posSaleState', static fn ($query) => $query->where('status', '!=', PosSaleState::COMPLETED));
            $filteredIds = (clone $filteredQuery)->reorder()->select('lgs_pengeluaran.id');

            $totalTransactions = (clone $filteredQuery)->reorder()->count();
            $todayTransactions = (clone $filteredQuery)->reorder()->whereDate('tanggal', now()->toDateString())->count();

            ['quantity' => $totalItemsSold, 'value' => $totalSales] = LogisticsSummary::outgoingTotals($filteredIds, usePosSalePrices: true);
            $estimated = (clone $filteredQuery)->doesntHave('posSaleState')->exists()
                || (clone $filteredQuery)->whereHas('items', static fn ($query) => $query->where('status', 1)->doesntHave('posSalePrice'))->exists();

            $averageValue = $totalTransactions > 0 ? round($totalSales / $totalTransactions, 2) : 0.0;

            return [
                'total_transactions' => $totalTransactions,
                'today_transactions' => $todayTransactions,
                'total_items_sold' => $totalItemsSold,
                'total_sales' => $totalSales,
                'formatted_total_sales' => 'Rp'.number_format($totalSales, 0, ',', '.'),
                'average_transaction_value' => $averageValue,
                'price_is_estimated' => $estimated,
                'price_source' => $estimated ? 'current_stock_or_master' : 'recorded',
            ];
        });
    }
}
