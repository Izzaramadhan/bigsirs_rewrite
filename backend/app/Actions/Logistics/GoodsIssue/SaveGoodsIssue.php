<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Enums\ActiveFlag;
use App\Models\Logistics\GoodsIssue;
use App\Models\Logistics\GoodsIssueDetail;
use App\Models\Logistics\GoodsIssueState;
use App\Models\Logistics\Invoice;
use App\Models\Logistics\StockLog;
use App\Models\MasterData\Employee;
use App\Support\Editor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveGoodsIssue
{
    /**
     * @param  array{tanggal: string, id_pegawai: int, keperluan: string}  $columns
     * @param  array{recipient_name: string|null, recipient_employee_id: int|null}  $recipient
     */
    public function create(array $columns, array $recipient = ['recipient_name' => null, 'recipient_employee_id' => null]): GoodsIssue
    {
        return DB::transaction(function () use ($columns, $recipient): GoodsIssue {
            $resolvedRecipient = $this->resolveRecipient($recipient);
            $issue = GoodsIssue::create($columns + ['flag' => GoodsIssue::FLAG_PENGELUARAN, 'status' => 1]);
            $issue->goodsIssueState()->create([
                'status' => GoodsIssueState::DRAFT,
                'recipient_name' => $resolvedRecipient['recipient_name'],
                'recipient_employee_id' => $resolvedRecipient['recipient_employee_id'],
            ]);

            return $issue;
        }, 5);
    }

    /**
     * @param  array{tanggal: string, id_pegawai: int, keperluan: string}  $columns
     * @param  array{recipient_name: string|null, recipient_employee_id: int|null}  $recipient
     */
    public function update(int $id, array $columns, array $recipient = ['recipient_name' => null, 'recipient_employee_id' => null]): GoodsIssue
    {
        return DB::transaction(function () use ($id, $columns, $recipient): GoodsIssue {
            $issue = $this->lockDraft($id);
            $resolvedRecipient = $this->resolveRecipient($recipient);
            $issue->update($columns);
            $issue->goodsIssueState()->update([
                'recipient_name' => $resolvedRecipient['recipient_name'],
                'recipient_employee_id' => $resolvedRecipient['recipient_employee_id'],
            ]);

            return $issue;
        }, 5);
    }

    public function delete(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $issue = $this->lockDraft($id);
            $issue->items()->delete();
            $issue->delete();
        }, 5);
    }

    public function addItem(int $id, int $stockId, int $quantity, ?int $warehouseId): GoodsIssueDetail
    {
        return DB::transaction(function () use ($id, $stockId, $quantity, $warehouseId): GoodsIssueDetail {
            $issue = $this->lockDraft($id);
            if ($issue->items()->where('status', 1)->where('id_lgs_log_stok', $stockId)->exists()) {
                throw ValidationException::withMessages(['warehouse_stock_id' => 'Batch ini sudah ada. Ubah jumlah pada daftar sediaan.']);
            }
            $stock = $this->lockStocks([$stockId])->get($stockId);
            $unitPrice = $this->validateOutgoingStock($stock, $issue, $quantity, $warehouseId);
            $item = $issue->items()->create(['id_lgs_log_stok' => $stockId, 'jumlah' => $quantity, 'status' => 1]);
            $item->goodsIssuePrice()->create(['unit_price' => $unitPrice]);
            $issue->save();

            return $item;
        }, 5);
    }

    public function updateItem(int $id, int $itemId, int $quantity): GoodsIssueDetail
    {
        return DB::transaction(function () use ($id, $itemId, $quantity): GoodsIssueDetail {
            $issue = $this->lockDraft($id);
            $item = $issue->items()->where('status', 1)->lockForUpdate()->findOrFail($itemId);
            $stock = $this->lockStocks([$item->id_lgs_log_stok])->get($item->id_lgs_log_stok);
            $unitPrice = $this->validateOutgoingStock($stock, $issue, $quantity);
            $item->update(['jumlah' => $quantity]);
            $item->goodsIssuePrice()->updateOrCreate([], ['unit_price' => $unitPrice]);
            $issue->save();

            return $item;
        }, 5);
    }

    public function deleteItem(int $id, int $itemId): void
    {
        DB::transaction(function () use ($id, $itemId): void {
            $issue = $this->lockDraft($id);
            $issue->items()->where('status', 1)->lockForUpdate()->findOrFail($itemId)->delete();
            $issue->save();
        }, 5);
    }

    public function finalize(int $id): GoodsIssue
    {
        return DB::transaction(function () use ($id): GoodsIssue {
            $issue = $this->lockIssue($id);
            $state = $issue->goodsIssueState()->lockForUpdate()->first();
            if ($state?->status === GoodsIssueState::COMPLETED) {
                return $issue;
            }
            abort_unless($state?->status === GoodsIssueState::DRAFT, 409, 'Hanya draf yang dapat difinalisasi.');

            $hasRecipient = $state->recipient_employee_id !== null
                || ($state->recipient_name !== null && trim($state->recipient_name) !== '');
            if (! $hasRecipient) {
                throw ValidationException::withMessages(['recipient_name' => 'Penerima atau unit penerima wajib diisi sebelum finalisasi.']);
            }

            $items = $issue->items()->where('status', 1)->orderBy('id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Tambahkan setidaknya satu sediaan sebelum finalisasi.']);
            }
            $stocks = $this->lockStocks($items->pluck('id_lgs_log_stok')->all());
            foreach ($items as $item) {
                $stock = $stocks->get($item->id_lgs_log_stok);
                $quantity = (int) $item->jumlah;
                $unitPrice = $this->validateOutgoingStock($stock, $issue, $quantity);
                $stock->qty -= $quantity;
                $stock->save();
                $item->goodsIssuePrice()->updateOrCreate([], ['unit_price' => $unitPrice]);
            }
            $state->update(['status' => GoodsIssueState::COMPLETED, 'completed_at' => now(), 'completed_by' => Editor::id()]);
            $issue->save();

            return $issue;
        }, 5);
    }

    public function cancel(int $id, string $reason): GoodsIssue
    {
        return DB::transaction(function () use ($id, $reason): GoodsIssue {
            $issue = $this->lockIssue($id);
            $state = $issue->goodsIssueState()->lockForUpdate()->first();
            if ($state?->status === GoodsIssueState::CANCELLED) {
                return $issue;
            }
            abort_unless($state?->status === GoodsIssueState::COMPLETED, 409, 'Hanya pengeluaran yang difinalisasi di Rewrite yang dapat dibatalkan.');

            $items = $issue->items()->where('status', 1)->orderBy('id')->lockForUpdate()->get();
            $stocks = $this->lockStocks($items->pluck('id_lgs_log_stok')->all());
            foreach ($items as $item) {
                $stock = $stocks->get($item->id_lgs_log_stok);
                $quantity = (int) $item->jumlah;
                if ($stock === null || $quantity < 1 || $stock->qty + $quantity > 2147483647) {
                    throw ValidationException::withMessages(['items' => 'Stok asal tidak dapat dipulihkan. Periksa batch yang tercatat pada pengeluaran.']);
                }
                $stock->qty += $quantity;
                $stock->save();
            }
            $state->update([
                'status' => GoodsIssueState::CANCELLED,
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => Editor::id(),
            ]);
            $issue->save();

            return $issue;
        }, 5);
    }

    private function lockIssue(int $id): GoodsIssue
    {
        return GoodsIssue::query()->pengeluaran()->where('status', 1)->lockForUpdate()->findOrFail($id);
    }

    private function lockDraft(int $id): GoodsIssue
    {
        $issue = $this->lockIssue($id);
        abort_unless($issue->goodsIssueState()->lockForUpdate()->first()?->status === GoodsIssueState::DRAFT, 409, 'Hanya draf yang dapat diubah atau dihapus.');

        return $issue;
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, StockLog>
     */
    private function lockStocks(array $ids): Collection
    {
        return StockLog::query()->whereIn('id', $ids)->where('status', 1)
            ->orderBy('id')->lockForUpdate()->with(['warehouse', 'fakturDetail.medicine'])->get()->keyBy('id');
    }

    /** @phpstan-assert StockLog $stock */
    private function validateOutgoingStock(?StockLog $stock, GoodsIssue $issue, int $quantity, ?int $warehouseId = null): float
    {
        $detail = $stock?->fakturDetail;
        $medicine = $detail?->medicine;
        $warehouse = $stock?->warehouse;
        if ($stock === null || $detail === null || $detail->isDeleted() || $detail->status !== 1
            || $medicine === null || ! $medicine->isActive() || $medicine->isDeleted()
            || $warehouse === null || ! $warehouse->isActive() || $warehouse->isDeleted()) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Batch stok, sediaan, atau gudang sudah tidak aktif.']);
        }
        if ($warehouseId !== null && $warehouseId !== $stock->id_gudang) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Batch stok tidak berasal dari gudang yang dipilih.']);
        }
        $expiration = Invoice::normalizeDateValue($detail->ed);
        $issueDate = Invoice::normalizeDateValue($issue->tanggal);
        if ($expiration !== null && $issueDate !== null && $expiration < $issueDate) {
            throw ValidationException::withMessages(['warehouse_stock_id' => 'Batch '.$detail->batch.' sudah kedaluwarsa pada tanggal pengeluaran.']);
        }
        if ($quantity < 1 || $quantity > $stock->qty) {
            throw ValidationException::withMessages(['quantity' => 'Jumlah melebihi saldo yang tersedia untuk batch '.$detail->batch.'.']);
        }

        return $stock->posSaleUnitPrice();
    }

    /**
     * @param  array{recipient_name: string|null, recipient_employee_id: int|null}  $recipient
     * @return array{recipient_name: string|null, recipient_employee_id: int|null}
     */
    private function resolveRecipient(array $recipient): array
    {
        $employeeId = $recipient['recipient_employee_id'];
        $recipientName = $recipient['recipient_name'];

        if ($employeeId === null) {
            return ['recipient_name' => $recipientName, 'recipient_employee_id' => null];
        }

        $employee = Employee::query()
            ->where('status', ActiveFlag::Active->value)
            ->with('person:id,nama')
            ->lockForUpdate()
            ->find($employeeId);

        $employeeName = trim($employee->person->nama ?? '');
        if ($employee === null || $employeeName === '') {
            throw ValidationException::withMessages(['recipient_employee_id' => 'Pegawai penerima tidak ditemukan atau sudah tidak aktif.']);
        }

        return [
            'recipient_name' => $recipientName ?? $employeeName,
            'recipient_employee_id' => $employee->id,
        ];
    }
}
