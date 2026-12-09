<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use App\Models\Logistics\GoodsIssueDetail;
use Illuminate\Support\Facades\DB;

final class GetGoodsIssueSummary
{
    public function __construct(private readonly QueryGoodsIssues $queryAction) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ListGoodsIssuesRequest $request): array
    {
        $filteredQuery = $request->apply($this->queryAction->handle());
        $filteredIds = (clone $filteredQuery)->reorder()->select('lgs_pengeluaran.id');

        $totalDocuments = (clone $filteredQuery)->reorder()->count();
        $todayCount = (clone $filteredQuery)->reorder()->whereDate('tanggal', now()->toDateString())->count();

        $totalQuantity = (float) GoodsIssueDetail::query()
            ->whereIn('id_lgs_pengeluaran', clone $filteredIds)
            ->where('status', 1)
            ->sum('jumlah');

        $estimatedValue = (float) (DB::table('lgs_pengeluaran_detail as d')
            ->join('lgs_log_stok as s', 'd.id_lgs_log_stok', '=', 's.id')
            ->leftJoin('lgs_faktur_detail as fd', 's.id_lgs_faktur_detail', '=', 'fd.id')
            ->leftJoin('ref_obat as o', 'fd.id_obat', '=', 'o.id')
            ->whereIn('d.id_lgs_pengeluaran', clone $filteredIds)
            ->whereNull('d.deleted_at')
            ->where('d.status', 1)
            ->selectRaw('COALESCE(SUM(ROUND(CAST(COALESCE(d.jumlah, 0) AS DECIMAL(20, 6)) * CAST((CASE WHEN s.harga_jual > 0 THEN s.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual ELSE 0 END) AS DECIMAL(20, 6)), 2)), 0) as total_val')
            ->value('total_val') ?? 0);

        $damagedCount = (clone $filteredQuery)->reorder()->where('keperluan', 'like', '%rusak%')->count();
        $expiredCount = (clone $filteredQuery)->reorder()->where(static function ($q): void {
            $q->where('keperluan', 'like', '%kedaluwarsa%')
                ->orWhere('keperluan', 'like', '%pemusnahan%');
        })->count();

        return [
            'total_documents' => $totalDocuments,
            'today_issues' => $todayCount,
            'total_item_out' => round($totalQuantity, 2),
            'estimated_value' => round($estimatedValue, 2),
            'formatted_estimated_value' => 'Rp'.number_format($estimatedValue, 0, ',', '.'),
            'damaged_goods_count' => $damagedCount,
            'expired_goods_count' => $expiredCount,
            'price_is_estimated' => true,
            'price_source' => 'current_stock_or_master',
        ];
    }
}
