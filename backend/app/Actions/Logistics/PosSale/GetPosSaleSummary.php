<?php

namespace App\Actions\Logistics\PosSale;

use App\Http\Requests\Logistics\PosSale\ListPosSalesRequest;
use Illuminate\Support\Collection;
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

        $totalItemsSold = 0.0;
        $totalSales = 0.0;
        DB::table('lgs_pengeluaran_detail as d')
            ->leftJoin('lgs_log_stok as s', 'd.id_lgs_log_stok', '=', 's.id')
            ->leftJoin('lgs_faktur_detail as fd', 's.id_lgs_faktur_detail', '=', 'fd.id')
            ->leftJoin('ref_obat as o', 'fd.id_obat', '=', 'o.id')
            ->whereIn('d.id_lgs_pengeluaran', clone $filteredIds)
            ->whereNull('d.deleted_at')
            ->where('d.status', 1)
            ->selectRaw('d.id as id, COALESCE(d.jumlah, 0) as qty, (CASE WHEN s.harga_jual > 0 THEN s.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual ELSE 0 END) as unit_price')
            ->chunkById(2000, static function (Collection $rows) use (&$totalItemsSold, &$totalSales): void {
                foreach ($rows as $row) {
                    /** @var object{qty: int|float|string|null, unit_price: int|float|string|null} $row */
                    $qty = (float) ($row->qty ?? 0);
                    $unitPrice = (float) ($row->unit_price ?? 0);
                    $totalItemsSold += $qty;
                    $totalSales += round($qty * $unitPrice, 2);
                }
            }, 'd.id', 'id');

        $totalSales = round($totalSales, 2);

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
