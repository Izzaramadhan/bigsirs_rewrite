<?php

namespace App\Actions\Logistics\PosSale;

use App\Enums\ActiveFlag;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\PosSaleState;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Employee;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePosSale
{
    public function create(string $date, int $customerId, int $officerId): GoodsIssue
    {
        return DB::transaction(function () use ($date, $customerId, $officerId): GoodsIssue {
            $sale = GoodsIssue::create([
                'tanggal' => $date,
                'pembeli' => $this->buyerName($customerId),
                'id_pegawai' => $officerId,
                'flag' => GoodsIssue::FLAG_POS_SALE,
                'status' => 1,
            ]);
            $sale->posSaleState()->create(['status' => PosSaleState::DRAFT, 'customer_id' => $customerId]);

            return $sale;
        }, 5);
    }

    public function update(int $id, string $date, int $customerId): GoodsIssue
    {
        return DB::transaction(function () use ($id, $date, $customerId): GoodsIssue {
            $sale = $this->lockDraft($id);
            $sale->update(['tanggal' => $date, 'pembeli' => $this->buyerName($customerId)]);
            $sale->posSaleState()->update(['customer_id' => $customerId]);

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

    public function finalize(int $id, string $paymentMethod, ?float $paidAmount = null): GoodsIssue
    {
        return DB::transaction(function () use ($id, $paymentMethod, $paidAmount): GoodsIssue {
            $sale = $this->lockSale($id);
            $state = $sale->posSaleState()->lockForUpdate()->first();
            if ($state?->status === PosSaleState::COMPLETED && $state->payment_method === $paymentMethod) {
                if ($paidAmount === null || $state->paid_amount === null || round((float) $state->paid_amount, 2) === round($paidAmount, 2)) {
                    return $sale;
                }
            }
            abort_unless($state?->status === PosSaleState::DRAFT, 409, 'Hanya draf yang dapat diselesaikan.');

            if ($state->customer_id === null) {
                throw ValidationException::withMessages(['customer_id' => 'Edit draf dan pilih pembeli dari referensi pegawai sebelum menyelesaikan penjualan.']);
            }

            $items = $sale->items()->where('status', 1)->orderBy('id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Tambahkan setidaknya satu sediaan sebelum menyelesaikan penjualan.']);
            }

            $stocks = $this->lockedStocks($items->pluck('id_lgs_log_stok')->all());
            $totalAmount = 0.0;
            $stockDeductions = [];
            foreach ($items as $item) {
                $stock = $stocks->get($item->id_lgs_log_stok);
                $quantity = (int) $item->jumlah;
                $price = $this->validateStock($stock, $sale, $quantity);
                $totalAmount += round($quantity * $price, 2);
                $stockDeductions[] = [$item, $stock, $quantity, $price];
            }
            $totalAmount = round($totalAmount, 2);

            if ($paymentMethod === 'tunai') {
                if ($paidAmount === null) {
                    throw ValidationException::withMessages(['paid_amount' => 'Nominal tunai wajib diisi untuk pembayaran tunai.']);
                }
                if ($paidAmount < $totalAmount) {
                    throw ValidationException::withMessages(['paid_amount' => 'Nominal tunai tidak boleh kurang dari total penjualan.']);
                }
                $recordedPaid = round($paidAmount, 2);
                $changeAmount = round($recordedPaid - $totalAmount, 2);
            } else {
                if ($paidAmount !== null && $paidAmount < $totalAmount) {
                    throw ValidationException::withMessages(['paid_amount' => 'Nominal pembayaran tidak boleh kurang dari total penjualan.']);
                }
                $recordedPaid = $paidAmount !== null ? round($paidAmount, 2) : $totalAmount;
                $changeAmount = round(max(0.0, $recordedPaid - $totalAmount), 2);
            }

            foreach ($stockDeductions as [$item, $stock, $quantity, $price]) {
                $stock->qty -= $quantity;
                $stock->save();
                $item->posSalePrice()->updateOrCreate([], ['unit_price' => $price]);
            }

            $state->update([
                'status' => PosSaleState::COMPLETED,
                'payment_method' => $paymentMethod,
                'paid_amount' => $recordedPaid,
                'change_amount' => $changeAmount,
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

    private function buyerName(int $customerId): string
    {
        $customer = Employee::query()
            ->where('status', ActiveFlag::Active->value)
            ->with('person:id,nama')
            ->lockForUpdate()
            ->find($customerId);
        $name = trim($customer->person->nama ?? '');
        if ($name === '') {
            throw ValidationException::withMessages(['customer_id' => 'Pembeli tidak ditemukan atau pegawai sudah tidak aktif.']);
        }

        return $name;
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
        if ($price <= 0) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Harga jual sediaan atau lot ini belum ditetapkan (Rp0) sehingga tidak dapat dijual.']);
        }
        if (! is_finite($price) || $price >= 100000000000000) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Harga lot melebihi kapasitas penyimpanan transaksi.']);
        }

        return $price;
    }
}
