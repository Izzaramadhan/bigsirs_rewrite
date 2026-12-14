<?php

namespace App\Actions\Logistics\Mutation;

use App\Actions\Logistics\LogisticsSummary;
use App\Http\Requests\Logistics\Mutation\ListStockMutationsRequest;
use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockMutation;
use App\Models\Logistics\StockMutationDetail;
use App\Models\Logistics\StockMutationState;
use App\Models\MasterData\Warehouse;
use Illuminate\Database\Eloquent\Builder;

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
        return LogisticsSummary::withSnapshot(function () use ($request): array {
            $filteredQuery = $request->apply(StockMutation::query()->where('status', 1))
                ->where(static function (Builder $query): void {
                    $query->whereDoesntHave('state')
                        ->orWhereHas('state', static fn (Builder $state) => $state->whereIn('status', [
                            StockMutationState::SHIPPED,
                            StockMutationState::RECEIVED,
                        ]));
                })
                ->reorder();
            $filteredIdsQuery = (clone $filteredQuery)->select('lgs_mutasi.id');

            $totalCount = (int) (clone $filteredQuery)->count();

            $estimatedValue = $this->estimatedValue($filteredIdsQuery);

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
                'estimated_value' => $estimatedValue,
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
        });
    }

    /** @param Builder<StockMutation> $mutationIds */
    private function estimatedValue(Builder $mutationIds): float
    {
        $rows = StockMutationDetail::query()
            ->join('lgs_mutasi as m', 'm.id', '=', 'lgs_mutasi_detail.id_mutasi')
            ->leftJoin('lgs_mutasi_detail_lots as mdl', 'mdl.id_mutasi_detail', '=', 'lgs_mutasi_detail.id')
            ->leftJoin('lgs_faktur_detail as fd', 'fd.id', '=', 'lgs_mutasi_detail.id_lgs_faktur_detail')
            ->leftJoin('ref_obat as o', 'o.id', '=', 'fd.id_obat')
            ->whereIn('lgs_mutasi_detail.id_mutasi', $mutationIds)
            ->select('lgs_mutasi_detail.qty as qty')
            ->selectRaw(<<<'SQL'
                CASE
                    WHEN mdl.id IS NOT NULL THEN CASE WHEN mdl.harga_satuan > 0 THEN mdl.harga_satuan ELSE 0 END
                    ELSE COALESCE(
                        (
                            SELECT s.harga_jual FROM lgs_log_stok AS s
                            WHERE s.id = COALESCE(
                                (
                                    SELECT MIN(src.id) FROM lgs_log_stok AS src
                                    WHERE src.id_lgs_faktur_detail = fd.id AND src.id_gudang = m.id_gudang_asal
                                        AND src.deleted_at IS NULL AND src.status = 1 AND src.harga_jual > 0
                                ),
                                (
                                    SELECT MIN(alt.id) FROM lgs_log_stok AS alt
                                    WHERE alt.id_lgs_faktur_detail = fd.id
                                        AND alt.deleted_at IS NULL AND alt.status = 1 AND alt.harga_jual > 0
                                )
                            )
                        ),
                        CASE WHEN o.harga_jual > 0 THEN o.harga_jual END,
                        CASE WHEN fd.harga_beli > 0 THEN fd.harga_beli END,
                        0
                    )
                END AS unit_price
                SQL)
            ->toBase();

        return LogisticsSummary::totals($rows)['value'];
    }
}
