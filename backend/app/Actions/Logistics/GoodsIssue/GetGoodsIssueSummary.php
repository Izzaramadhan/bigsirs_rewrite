<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Actions\Logistics\LogisticsSummary;
use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use App\Models\Logistics\GoodsIssueState;
use Illuminate\Database\Eloquent\Builder;

final class GetGoodsIssueSummary
{
    public function __construct(private readonly QueryGoodsIssues $queryAction) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ListGoodsIssuesRequest $request): array
    {
        return LogisticsSummary::withSnapshot(function () use ($request): array {
            $filteredQuery = $request->apply($this->queryAction->handle());
            $filteredQuery->where(static function (Builder $query): void {
                $query->whereDoesntHave('goodsIssueState')
                    ->orWhereHas('goodsIssueState', static fn (Builder $state) => $state->where('status', GoodsIssueState::COMPLETED));
            });
            $filteredIds = (clone $filteredQuery)->reorder()->select('lgs_pengeluaran.id');

            $totalDocuments = (clone $filteredQuery)->reorder()->count();
            $todayCount = (clone $filteredQuery)->reorder()->whereDate('tanggal', now()->toDateString())->count();

            ['quantity' => $totalQuantity, 'value' => $estimatedValue] = LogisticsSummary::outgoingTotals($filteredIds, useGoodsIssuePrices: true);
            $estimated = (clone $filteredQuery)->doesntHave('goodsIssueState')->exists()
                || (clone $filteredQuery)->whereHas('items', static fn ($query) => $query->where('status', 1)->doesntHave('goodsIssuePrice'))->exists();

            $damagedCount = (clone $filteredQuery)->reorder()->where('keperluan', 'like', '%rusak%')->count();
            $expiredCount = (clone $filteredQuery)->reorder()->where(static function ($q): void {
                $q->where('keperluan', 'like', '%kedaluwarsa%')
                    ->orWhere('keperluan', 'like', '%pemusnahan%');
            })->count();

            return [
                'total_documents' => $totalDocuments,
                'today_issues' => $todayCount,
                'total_item_out' => $totalQuantity,
                'estimated_value' => $estimatedValue,
                'formatted_estimated_value' => 'Rp'.number_format($estimatedValue, 0, ',', '.'),
                'damaged_goods_count' => $damagedCount,
                'expired_goods_count' => $expiredCount,
                'price_is_estimated' => $estimated,
                'price_source' => $estimated ? 'current_stock_or_master' : 'recorded',
            ];
        });
    }
}
