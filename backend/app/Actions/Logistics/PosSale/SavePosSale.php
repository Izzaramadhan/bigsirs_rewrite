<?php

namespace App\Actions\Logistics\PosSale;

use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\PosSaleState;
use App\Models\Logistics\StockLog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePosSale
{
    /** @param array{tanggal: string, pembeli: string} $columns */
    public function create(array $columns, int $officerId): GoodsIssue
    {
        return DB::transaction(function () use ($columns, $officerId): GoodsIssue {
            $sale = GoodsIssue::create($columns + [
                'id_pegawai' => $officerId,
                'flag' => GoodsIssue::FLAG_POS_SALE,
                'status' => 1,
            ]);
            $sale->posSaleState()->create(['status' => PosSaleState::DRAFT]);

            return $sale;
        }, 5);
    }

    /** @param array{tanggal: string, pembeli: string} $columns */
    public function update(int $id, array $columns): GoodsIssue
    {
        return DB::transaction(function () use ($id, $columns): GoodsIssue {
            $sale = $this->lockDraft($id);
            $sale->update($columns);

            return $sale;
        }, 5);
    }

    public function addItem(int $id, int $stockId, int $quantity): GoodsIssueDetail
    {
        return DB::transaction(function () use ($id, $stockId, $quantity): GoodsIssueDetail {
            $sale = $this->lockDraft($id);
            if ($sale->items()->where('status', 1)->where('id_lgs_log_stok', $stockId)->exists()) {
                throw ValidationException::withMessages(['warehouse_stock_id' => 'Lot ini sudah ada. Ubah jumlah pada daftar sediaan.']);
            }

            $stock = $this->lockedStocks([$stockId])->get($stockId);
            $price = $this->validateStock($stock, $sale, $quantity);

            $item = $sale->items()->create([
                'id_lgs_log_stok' => $stockId,
                'jumlah' => $quantity,
                'status' => 1,
            ]);
            $item->posSalePrice()->create(['unit_price' => $price]);

            return $item;
        }, 5);
    }

    public function updateItem(int $id, int $itemId, int $quantity): GoodsIssueDetail
    {
        return DB::transaction(function () use ($id, $itemId, $quantity): GoodsIssueDetail {
            $sale = $this->lockDraft($id);
            $item = $sale->items()->where('status', 1)->lockForUpdate()->findOrFail($itemId);
            $stock = $this->lockedStocks([$item->id_lgs_log_stok])->get($item->id_lgs_log_stok);
            $price = $this->validateStock($stock, $sale, $quantity);

            $item->update(['jumlah' => $quantity]);
            $item->posSalePrice()->updateOrCreate([], ['unit_price' => $price]);

            return $item;
        }, 5);
    }

    public function deleteItem(int $id, int $itemId): void
    {
        DB::transaction(function () use ($id, $itemId): void {
            $sale = $this->lockDraft($id);
            $sale->items()->where('status', 1)->lockForUpdate()->findOrFail($itemId)->delete();
        }, 5);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $sale = $this->lockDraft($id);
            foreach ($sale->items()->orderBy('id')->lockForUpdate()->get() as $item) {
                $item->delete();
            }
            $sale->delete();
        }, 5);
    }

    public function finalize(int $id, string $paymentMethod): GoodsIssue
    {
        return DB::transaction(function () use ($id, $paymentMethod): GoodsIssue {
            $sale = $this->lockSale($id);
            $state = $sale->posSaleState()->lockForUpdate()->first();
            if ($state?->status === PosSaleState::COMPLETED && $state->payment_method === $paymentMethod) {
                return $sale;
            }
            abort_unless($state?->status === PosSaleState::DRAFT, 409, 'Hanya draf yang dapat diselesaikan.');

            $items = $sale->items()->where('status', 1)->orderBy('id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Tambahkan setidaknya satu sediaan sebelum menyelesaikan penjualan.']);
            }

            $stocks = $this->lockedStocks($items->pluck('id_lgs_log_stok')->all());
            foreach ($items as $item) {
                $stock = $stocks->get($item->id_lgs_log_stok);
                $quantity = (int) $item->jumlah;
                $price = $this->validateStock($stock, $sale, $quantity);
                $stock->qty -= $quantity;
                $stock->save();
                $item->posSalePrice()->updateOrCreate([], ['unit_price' => $price]);
            }

            $state->update([
                'status' => PosSaleState::COMPLETED,
                'payment_method' => $paymentMethod,
                'completed_at' => now(),
            ]);
            $sale->save();

            return $sale;
        }, 5);
    }

    public function cancel(int $id, string $reason): GoodsIssue
    {
        return DB::transaction(function () use ($id, $reason): GoodsIssue {
            $sale = $this->lockSale($id);
            $state = $sale->posSaleState()->lockForUpdate()->first();
            if ($state?->status === PosSaleState::CANCELLED) {
                return $sale;
            }
            abort_unless($state?->status === PosSaleState::COMPLETED, 409, 'Hanya penjualan yang sudah selesai yang dapat dibatalkan.');

            $items = $sale->items()->where('status', 1)->orderBy('id')->lockForUpdate()->get();
            $stocks = $this->lockedStocks($items->pluck('id_lgs_log_stok')->all(), includeDeleted: true);
            foreach ($items as $item) {
                $stock = $stocks->get($item->id_lgs_log_stok);
                if ($stock === null || $stock->qty + (int) $item->jumlah > 2147483647) {
                    throw ValidationException::withMessages(['items' => 'Stok asal tidak dapat dipulihkan. Periksa lot yang tercatat pada penjualan.']);
                }
                $stock->qty += (int) $item->jumlah;
                $stock->save();
            }

            $state->update([
                'status' => PosSaleState::CANCELLED,
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
            ]);
            $sale->save();

            return $sale;
        }, 5);
    }

    private function lockDraft(int $id): GoodsIssue
    {
        $sale = $this->lockSale($id);
        $state = $sale->posSaleState()->lockForUpdate()->first();
        abort_unless($state?->status === PosSaleState::DRAFT, 409, 'Hanya draf yang dapat diubah atau dihapus.');

        return $sale;
    }

    private function lockSale(int $id): GoodsIssue
    {
        return GoodsIssue::query()->posSale()->where('status', 1)->lockForUpdate()->findOrFail($id);
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, StockLog>
     */
    private function lockedStocks(array $ids, bool $includeDeleted = false): Collection
    {
        $query = StockLog::query();
        if ($includeDeleted) {
            $query->withDeleted();
        }

        return $query->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->with(['warehouse', 'fakturDetail.medicine'])
            ->get()
            ->keyBy('id');
    }

    /** @phpstan-assert StockLog $stock */
    private function validateStock(?StockLog $stock, GoodsIssue $sale, int $quantity): float
    {
        $detail = $stock?->fakturDetail;
        $medicine = $detail?->medicine;
        $warehouse = $stock?->warehouse;
        if ($stock === null || $stock->status !== 1 || $detail === null || $detail->isDeleted() || $detail->status !== 1
            || $medicine === null || ! $medicine->isActive() || $medicine->isDeleted()
            || $warehouse === null || ! $warehouse->isActive() || $warehouse->isDeleted()) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Lot stok, sediaan, atau gudang sudah tidak aktif.']);
        }

        $expiration = Invoice::normalizeDateValue($detail->ed);
        $saleDate = Invoice::normalizeDateValue($sale->tanggal);
        if ($expiration !== null && $saleDate !== null && $expiration < $saleDate) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Lot stok sudah kedaluwarsa pada tanggal transaksi.']);
        }

        if ($quantity < 1 || $stock->qty < $quantity) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah melebihi stok yang tersedia untuk lot ini.']);
        }

        $price = $stock->posSaleUnitPrice();
        if (! is_finite($price) || $price >= 100000000000000) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Harga lot melebihi kapasitas penyimpanan transaksi.']);
        }

        return $price;
    }
}
