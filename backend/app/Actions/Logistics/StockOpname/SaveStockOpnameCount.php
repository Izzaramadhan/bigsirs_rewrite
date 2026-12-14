<?php

namespace App\Actions\Logistics\StockOpname;

use App\Models\Logistics\StockLog;
use App\Models\Logistics\StockOpnameCount;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveStockOpnameCount
{
    /** @param array{system_quantity: int, counted_quantity: int, notes: string} $columns */
    public function create(int $stockId, array $columns): StockOpnameCount
    {
        return DB::transaction(function () use ($stockId, $columns): StockOpnameCount {
            $stock = $this->lockCountableStock($stockId, $columns['system_quantity']);
            $existing = StockOpnameCount::query()
                ->where('id_lgs_log_stok', $stock->id)
                ->whereNull('applied_at')
                ->lockForUpdate()
                ->first();

            abort_if($existing !== null, 409, 'Batch ini sudah memiliki draf. Buka Riwayat Opname untuk mengubahnya.');

            return StockOpnameCount::create($columns + [
                'id_lgs_log_stok' => $stock->id,
                'version' => 1,
                'created_by' => Editor::id(),
                'recorder_verified' => true,
            ]);
        }, 5);
    }

    /** @param array{system_quantity: int, counted_quantity: int, notes: string} $columns */
    public function update(int $id, int $version, array $columns): StockOpnameCount
    {
        return DB::transaction(function () use ($id, $version, $columns): StockOpnameCount {
            $count = $this->lockDraft($id);
            $this->checkVersion($count, $version);
            $this->lockCountableStock($count->id_lgs_log_stok, $columns['system_quantity']);
            $count->update($columns + ['version' => $count->version + 1]);

            return $count;
        }, 5);
    }

    public function apply(int $id, int $version): StockOpnameCount
    {
        return DB::transaction(function () use ($id, $version): StockOpnameCount {
            $count = StockOpnameCount::query()->lockForUpdate()->findOrFail($id);
            if ($count->applied_at !== null && $count->version === $version + 1) {
                return $count;
            }
            abort_if($count->applied_at !== null, 409, 'Opname ini sudah diterapkan.');
            $this->checkVersion($count, $version);

            $stock = $this->lockCountableStock($count->id_lgs_log_stok, $count->system_quantity);
            $stock->qty = $count->counted_quantity;
            $stock->save();

            $count->update([
                'applied_at' => now(),
                'applied_by' => Editor::id(),
                'version' => $count->version + 1,
            ]);

            return $count;
        }, 5);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $this->lockDraft($id)->delete();
        }, 5);
    }

    private function lockDraft(int $id): StockOpnameCount
    {
        $count = StockOpnameCount::query()->lockForUpdate()->findOrFail($id);
        abort_if($count->applied_at !== null, 409, 'Hanya draf opname yang bisa diubah atau dihapus.');

        return $count;
    }

    private function checkVersion(StockOpnameCount $count, int $version): void
    {
        abort_if($count->version !== $version, 409, 'Draf telah diperbarui. Muat ulang catatan sebelum melanjutkan.');
    }

    private function lockCountableStock(int $stockId, int $expectedQuantity): StockLog
    {
        $stock = StockLog::query()->where('status', 1)
            ->whereHas('fakturDetail', static fn ($detail) => $detail->where('status', 1)->whereNull('deleted_at'))
            ->lockForUpdate()->find($stockId);

        if ($stock === null) {
            throw ValidationException::withMessages(['stock_id' => 'Batch stok tidak ditemukan atau sudah tidak aktif.']);
        }

        abort_if($stock->qty !== $expectedQuantity, 409, 'Saldo stok berubah. Muat ulang dan periksa kembali jumlah fisik sebelum menyimpan atau menerapkan opname.');

        return $stock;
    }
}
