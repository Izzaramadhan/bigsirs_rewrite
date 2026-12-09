<?php

namespace App\Actions\Logistics\Mutation;

use App\Http\Requests\Logistics\Mutation\ListStockMutationsRequest;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationDetail;
use App\Models\MasterData\Warehouse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class GetStockMutationSummary
{
    /**
     * @return array{
     *     total_count: int,
     *     total_transactions: string,
     *     estimated_value: float,
     *     formatted_estimated_value: string,
     *     top_source: string,
     *     top_source_count: int,
     *     top_source_subtitle: string,
     *     top_target: string,
     *     top_target_count: int,
     *     top_target_subtitle: string,
     *     integrity: string,
     *     integrity_badge: string,
     *     integrity_subtitle: string,
     *     integrity_ok: bool,
     * }
     */
    public function handle(ListStockMutationsRequest $request): array
    {
        $filteredQuery = $request->apply(StockMutation::query())->reorder();
        $filteredIdsQuery = (clone $filteredQuery)->select('lgs_mutasi.id');

        $totalCount = (int) (clone $filteredQuery)->count();

        $minPerWarehouseLot = DB::table('lgs_log_stok')
            ->selectRaw('id_lgs_faktur_detail, id_gudang, MIN(id) as min_id')
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->where('harga_jual', '>', 0)
            ->groupBy('id_lgs_faktur_detail', 'id_gudang');

        $sourceWarehousePrices = DB::table('lgs_log_stok as s')
            ->joinSub($minPerWarehouseLot, 'mw', static function ($join): void {
                $join->on('s.id', '=', 'mw.min_id');
            })
            ->select(['s.id_lgs_faktur_detail', 's.id_gudang', 's.harga_jual']);

        $minPerLot = DB::table('lgs_log_stok')
            ->selectRaw('id_lgs_faktur_detail, MIN(id) as min_id')
            ->whereNull('deleted_at')
            ->where('status', 1)
            ->where('harga_jual', '>', 0)
            ->groupBy('id_lgs_faktur_detail');

        $firstLotPrices = DB::table('lgs_log_stok as s')
            ->joinSub($minPerLot, 'ml', static function ($join): void {
                $join->on('s.id', '=', 'ml.min_id');
            })
            ->select(['s.id_lgs_faktur_detail', 's.harga_jual']);

        $estimatedValue = 0.0;
        StockMutationDetail::query()
            ->join('lgs_mutasi as m', 'm.id', '=', 'lgs_mutasi_detail.id_mutasi')
            ->join('lgs_faktur_detail as fd', 'fd.id', '=', 'lgs_mutasi_detail.id_lgs_faktur_detail')
            ->leftJoin('lgs_mutasi_detail_lots as mdl', 'mdl.id_mutasi_detail', '=', 'lgs_mutasi_detail.id')
            ->leftJoin('ref_obat as o', 'o.id', '=', 'fd.id_obat')
            ->leftJoinSub($sourceWarehousePrices, 'lss', static function ($join): void {
                $join->on('lss.id_lgs_faktur_detail', '=', 'lgs_mutasi_detail.id_lgs_faktur_detail')
                    ->on('lss.id_gudang', '=', 'm.id_gudang_asal');
            })
            ->leftJoinSub($firstLotPrices, 'lsf', static function ($join): void {
                $join->on('lsf.id_lgs_faktur_detail', '=', 'lgs_mutasi_detail.id_lgs_faktur_detail');
            })
            ->whereIn('lgs_mutasi_detail.id_mutasi', $filteredIdsQuery)
            ->selectRaw('lgs_mutasi_detail.id as id, lgs_mutasi_detail.qty as qty, (CASE WHEN mdl.id IS NOT NULL THEN (CASE WHEN mdl.harga_satuan > 0 THEN mdl.harga_satuan ELSE 0 END) WHEN lss.harga_jual > 0 THEN lss.harga_jual WHEN lsf.harga_jual > 0 THEN lsf.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual WHEN fd.harga_beli > 0 THEN fd.harga_beli ELSE 0 END) as unit_price')
            ->toBase()
            ->chunkById(2000, static function (Collection $rows) use (&$estimatedValue): void {
                foreach ($rows as $row) {
                    /** @var object{qty: int|float|string|null, unit_price: int|float|string|null} $row */
                    $estimatedValue += round((float) ($row->qty ?? 0) * (float) ($row->unit_price ?? 0), 2);
                }
            }, 'lgs_mutasi_detail.id', 'id');

        $estimatedValue = round($estimatedValue, 2);

        /** @var object{id_gudang_asal: int|string, total: int|string}|null $topSourceRow */
        $topSourceRow = (clone $filteredQuery)
            ->selectRaw('id_gudang_asal, COUNT(*) as total')
            ->groupBy('id_gudang_asal')
            ->orderByDesc('total')
            ->orderBy('id_gudang_asal')
            ->first();

        $topSourceName = '-';
        $topSourceCount = 0;
        $topSourceSubtitle = 'Belum ada mutasi keluar';
        if ($topSourceRow !== null) {
            /** @var Warehouse|null $sourceWarehouse */
            $sourceWarehouse = Warehouse::query()->withDeleted()->find((int) $topSourceRow->id_gudang_asal);
            $topSourceName = $sourceWarehouse !== null ? $sourceWarehouse->nama : ('Gudang #'.$topSourceRow->id_gudang_asal);
            $topSourceCount = (int) $topSourceRow->total;
            $topSourceSubtitle = 'Gudang pengirim paling aktif';
        }

        /** @var object{id_gudang_tujuan: int|string, total: int|string}|null $topTargetRow */
        $topTargetRow = (clone $filteredQuery)
            ->selectRaw('id_gudang_tujuan, COUNT(*) as total')
            ->groupBy('id_gudang_tujuan')
            ->orderByDesc('total')
            ->orderBy('id_gudang_tujuan')
            ->first();

        $topTargetName = '-';
        $topTargetCount = 0;
        $topTargetSubtitle = 'Belum ada mutasi masuk';
        if ($topTargetRow !== null) {
            /** @var Warehouse|null $targetWarehouse */
            $targetWarehouse = Warehouse::query()->withDeleted()->find((int) $topTargetRow->id_gudang_tujuan);
            $topTargetName = $targetWarehouse !== null ? $targetWarehouse->nama : ('Gudang #'.$topTargetRow->id_gudang_tujuan);
            $topTargetCount = (int) $topTargetRow->total;
            $topTargetSubtitle = 'Gudang penerima paling aktif';
        }

        $hasNegativeStock = StockLog::query()->where('qty', '<', 0)->exists();
        $integrityOk = ! $hasNegativeStock;

        return [
            'total_count' => $totalCount,
            'total_transactions' => "{$totalCount} Transaksi",
            'estimated_value' => round($estimatedValue, 2),
            'formatted_estimated_value' => 'Rp'.number_format($estimatedValue, 0, ',', '.'),
            'top_source' => $topSourceName,
            'top_source_count' => $topSourceCount,
            'top_source_subtitle' => $topSourceSubtitle,
            'top_target' => $topTargetName,
            'top_target_count' => $topTargetCount,
            'top_target_subtitle' => $topTargetSubtitle,
            'integrity' => $integrityOk ? '100%' : 'Perlu Audit',
            'integrity_badge' => $integrityOk ? 'Tersinkronisasi' : 'Perlu Audit',
            'integrity_subtitle' => $integrityOk
                ? 'Saldo lot stok valid tanpa kuantitas negatif'
                : 'Ditemukan saldo stok negatif di log stok',
            'integrity_ok' => $integrityOk,
        ];
    }
}
