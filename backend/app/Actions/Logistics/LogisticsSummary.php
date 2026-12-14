<?php

namespace App\Actions\Logistics;

use App\Models\Logistics\GoodsIssue;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use PDO;

final class LogisticsSummary
{
    /**
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    public static function withSnapshot(Closure $read): mixed
    {
        $connection = DB::connection();

        if ($connection->transactionLevel() === 0 && in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ, READ ONLY');
        }

        return $connection->transaction($read);
    }

    /**
     * @param  EloquentBuilder<GoodsIssue>  $documentIds
     * @return array{quantity: float, value: float}
     */
    public static function outgoingTotals(EloquentBuilder $documentIds, bool $usePosSalePrices = false, bool $useGoodsIssuePrices = false): array
    {
        $rows = DB::table('lgs_pengeluaran_detail as d')
            ->leftJoin('lgs_log_stok as s', 'd.id_lgs_log_stok', '=', 's.id')
            ->leftJoin('lgs_faktur_detail as fd', 's.id_lgs_faktur_detail', '=', 'fd.id')
            ->leftJoin('ref_obat as o', 'fd.id_obat', '=', 'o.id')
            ->whereIn('d.id_lgs_pengeluaran', $documentIds)
            ->whereNull('d.deleted_at')
            ->where('d.status', 1);

        $price = 'CASE WHEN s.harga_jual > 0 THEN s.harga_jual WHEN o.harga_jual > 0 THEN o.harga_jual ELSE 0 END';
        if ($usePosSalePrices) {
            $rows->leftJoin('lgs_pos_sale_item_prices as psp', 'psp.id_lgs_pengeluaran_detail', '=', 'd.id');
            $price = 'COALESCE(psp.unit_price, '.$price.')';
        } elseif ($useGoodsIssuePrices) {
            $rows->leftJoin('lgs_goods_issue_item_prices as gip', 'gip.id_lgs_pengeluaran_detail', '=', 'd.id');
            $price = 'COALESCE(gip.unit_price, '.$price.')';
        }

        return self::totals($rows->selectRaw('d.jumlah as qty, '.$price.' as unit_price'));
    }

    /** @return array{quantity: float, value: float} */
    public static function totals(Builder $query): array
    {
        $connection = $query->getConnection();
        $pdo = $connection instanceof Connection && in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            ? $connection->getPdo()
            : null;
        $buffered = (bool) $pdo?->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);

        // PDO MySQL otherwise buffers the full result even when Laravel uses a cursor.
        $pdo?->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);

        $quantity = 0.0;
        $value = 0.0;

        try {
            foreach ($query->useWritePdo()->cursor() as $row) {
                /** @var object{qty: int|float|string|null, unit_price: int|float|string|null} $row */
                $qty = (float) ($row->qty ?? 0);
                $unitPrice = (float) ($row->unit_price ?? 0);
                $quantity += $qty;
                $value += round($qty * $unitPrice, 2);
            }
        } finally {
            $pdo?->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
        }

        return ['quantity' => round($quantity, 2), 'value' => round($value, 2)];
    }
}
