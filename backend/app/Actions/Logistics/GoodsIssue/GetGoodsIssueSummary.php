<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Http\Requests\Logistics\GoodsIssue\ListGoodsIssuesRequest;
use Illuminate\Support\Collection;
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

        $totalQuantity = 0.0;
        $estimatedValue = 0.0;
        DB::table('lgs_pengeluaran_detail as d')
            ->leftJoin('lgs_log_stok as s', 'd.id_lgs_log_stok', '=', 's.id')
            ->leftJoin('lgs_faktur_detail as fd', 's.id_lgs_faktur_detail', '=', 'fd.id')
            ->leftJoin('ref_obat as o', 'fd.id_obat', '=', 'o.id')
            ->whereIn('d.id_lgs_pengeluaran', clone $filteredIds)
            ->whereNull('d.deleted_at')
            ->where('d.status', 1)
            ->selectRaw('d.id as id, COALESCE(d.jumlah, 0) as qty, (CASE WHEN s.harga_jual > 0 THEN s.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual ELSE 0 END) as unit_price')
            ->chunkById(2000, static function (Collection $rows) use (&$totalQuantity, &$estimatedValue): void {
                foreach ($rows as $row) {
                    /** @var object{qty: int|float|string|null, unit_price: int|float|string|null} $row */
                    $qty = (float) ($row->qty ?? 0);
                    $unitPrice = (float) ($row->unit_price ?? 0);
                    $totalQuantity += $qty;
                    $estimatedValue += round($qty * $unitPrice, 2);
                }
            }, 'd.id', 'id');

        $estimatedValue = round($estimatedValue, 2);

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
