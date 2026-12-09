<?php

namespace App\Actions\Logistics\PosSale;

use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use App\Models\Logistics\GoodsIssueDetail;
use Illuminate\Support\Facades\DB;

final class GetPosSaleSummary
{
    public function __construct(private readonly QueryPosSales $queryAction) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(ListPosSalesRequest $request): array
    {
        $filteredQuery = $request->apply($this->queryAction->handle());
        $filteredIds = (clone $filteredQuery)->reorder()->select('lgs_pengeluaran.id');

        $totalTransactions = (clone $filteredQuery)->reorder()->count();
        $todayTransactions = (clone $filteredQuery)->reorder()->whereDate('tanggal', now()->toDateString())->count();

        $totalItemsSold = (float) GoodsIssueDetail::query()
            ->whereIn('id_lgs_pengeluaran', clone $filteredIds)
            ->where('status', 1)
            ->sum('jumlah');

        $totalSales = (float) (DB::table('lgs_pengeluaran_detail as d')
            ->join('lgs_log_stok as s', 'd.id_lgs_log_stok', '=', 's.id')
            ->leftJoin('lgs_faktur_detail as fd', 's.id_lgs_faktur_detail', '=', 'fd.id')
            ->leftJoin('ref_obat as o', 'fd.id_obat', '=', 'o.id')
            ->whereIn('d.id_lgs_pengeluaran', clone $filteredIds)
            ->whereNull('d.deleted_at')
            ->where('d.status', 1)
            ->selectRaw('COALESCE(SUM(ROUND(CAST(COALESCE(d.jumlah, 0) AS DECIMAL(20, 6)) * CAST((CASE WHEN s.harga_jual > 0 THEN s.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual ELSE 0 END) AS DECIMAL(20, 6)), 2)), 0) as total_val')
            ->value('total_val') ?? 0);

        $averageValue = $totalTransactions > 0 ? round($totalSales / $totalTransactions, 2) : 0.0;

        return [
            'total_transactions' => $totalTransactions,
            'today_transactions' => $todayTransactions,
            'total_items_sold' => round($totalItemsSold, 2),
            'total_sales' => round($totalSales, 2),
            'formatted_total_sales' => 'Rp'.number_format($totalSales, 0, ',', '.'),
            'average_transaction_value' => $averageValue,
            'price_is_estimated' => true,
            'price_source' => 'current_stock_or_master',
        ];
    }
}
