<?php

namespace App\Actions\MasterData\MedicinePackage;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicinePackage
{
    public const MAX_INT32 = 2147483647;

    /** @var array<int, string> */
    public const RELATIONS = [
        'items.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
        'items.medicine.unit:id,nama',
    ];

    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null}>|null  $items
     * @param  array{upsert: array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null, has_expected_quantity: bool, expected_quantity: int|null, has_expected_subtotal: bool, expected_subtotal: int|null}>, remove_ids: array<int, int>}|null  $itemChanges
     */
    public function handle(
        array $columns,
        ?array $items = null,
        ?MedicinePackage $package = null,
        ?array $itemChanges = null,
        ?string $expectedVersion = null,
    ): MedicinePackage {
        return DB::transaction(function () use ($columns, $items, $package, $itemChanges, $expectedVersion): MedicinePackage {
            $locked = $package === null
                ? null
                : MedicinePackage::query()->lockForUpdate()->findOrFail($package->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = MedicinePackage::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama paket obat sudah digunakan.']);
                }
            }

            if ($locked !== null && $expectedVersion !== null && ($items !== null || $itemChanges !== null)) {
                $lockedItems = MedicinePackageItem::query()
                    ->where('id_ref_paket_obat', $locked->id)
                    ->lockForUpdate()
                    ->get();

                if (! hash_equals($locked->stateVersion($lockedItems), $expectedVersion)) {
                    throw $this->conflictException('Data paket obat telah diubah oleh pengguna lain. Muat ulang detail terbaru sebelum menyimpan.');
                }
            }

            $record = $locked ?? new MedicinePackage([
                'status' => ActiveFlag::Active,
                'created_at' => (float) now()->timestamp,
            ]);
            $record->fill($columns)->save();

            if ($itemChanges !== null) {
                $this->applyItemChanges($record, $itemChanges, ! array_key_exists('harga', $columns));
            } elseif ($items !== null) {
                $this->syncItems($record, $items);
            }

            return $record->refresh()->load(self::RELATIONS);
        }, 5);
    }

    /**
     * @param  array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null}>  $items
     * @return array<int, MedicinePackageItem>
     */
    private function loadAndValidateItemReferences(
        MedicinePackage $package,
        array $items,
        string $errorPrefix = 'items',
        bool $allowDuplicateTargetInPayload = false,
    ): array {
        /** @var EloquentCollection<int, MedicinePackageItem> $existingPivots */
        $existingPivots = MedicinePackageItem::query()
            ->where('id_ref_paket_obat', $package->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $existingMedicineIds = $existingPivots
            ->pluck('id_ref_obat')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $medicineIds = array_values(array_unique(array_column($items, 'medicine_id')));
        $masterMedicines = $medicineIds === []
            ? new EloquentCollection
            : Medicine::query()
                ->whereIn('id', $medicineIds)
                ->lockForUpdate()
                ->get(['id', 'status'])
                ->keyBy('id');

        $seenPivotIds = [];
        foreach ($items as $index => $item) {
            if ($item['id'] !== null && ! $existingPivots->has($item['id'])) {
                if ($errorPrefix !== 'items') {
                    throw $this->conflictException('Item paket obat yang diubah sudah tidak tersedia atau diubah oleh pengguna lain.');
                }

                throw ValidationException::withMessages([
                    "{$errorPrefix}.{$index}.id" => 'Item obat tidak ditemukan pada paket ini.',
                ]);
            }

            if ($item['id'] !== null && ! $allowDuplicateTargetInPayload) {
                if (in_array($item['id'], $seenPivotIds, true)) {
                    throw ValidationException::withMessages([
                        "{$errorPrefix}.{$index}.id" => 'ID item paket obat tidak boleh duplikat.',
                    ]);
                }

                $seenPivotIds[] = $item['id'];
            }

            $medId = $item['medicine_id'];
            $medicine = $masterMedicines->get($medId);

            if ($medicine === null) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}.{$index}.medicine_id" => 'Obat yang dipilih tidak ditemukan.',
                ]);
            }

            if (! in_array($medId, $existingMedicineIds, true) && ! $medicine->isActive()) {
                throw ValidationException::withMessages([
                    "{$errorPrefix}.{$index}.medicine_id" => 'Obat yang dipilih sudah dinonaktifkan.',
                ]);
            }
        }

        return $existingPivots->all();
    }

    /** @param array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null}> $items */
    private function syncItems(MedicinePackage $package, array $items): void
    {
        $existingPivots = new EloquentCollection(
            $this->loadAndValidateItemReferences($package, $items, 'items')
        );

        $existingByMedId = $existingPivots->keyBy('id_ref_obat');
        $keptIds = [];
        $pendingCreates = [];

        foreach ($items as $index => $item) {
            if ($item['id'] !== null) {
                /** @var MedicinePackageItem $target */
                $target = $existingPivots->get($item['id']);
                $resolved = $this->resolvePersistedValues($target, $item, (int) $index);
                $target->update([
                    'id_ref_obat' => $item['medicine_id'],
                    'jumlah' => $resolved['quantity'],
                    'sub_total' => $resolved['subtotal'],
                ]);
                $keptIds[] = $target->id;

                continue;
            }

            $pendingCreates[] = ['index' => (int) $index, 'item' => $item];
        }

        foreach ($pendingCreates as $pending) {
            $index = $pending['index'];
            $item = $pending['item'];
            $candidate = $existingByMedId->get($item['medicine_id']);

            if ($candidate !== null && ! in_array($candidate->id, $keptIds, true)) {
                $resolved = $this->resolvePersistedValues($candidate, $item, $index);
                $candidate->update([
                    'id_ref_obat' => $item['medicine_id'],
                    'jumlah' => $resolved['quantity'],
                    'sub_total' => $resolved['subtotal'],
                ]);
                $keptIds[] = $candidate->id;

                continue;
            }

            $resolved = $this->resolvePersistedValues(null, $item, $index);
            $created = MedicinePackageItem::create([
                'id_ref_paket_obat' => $package->id,
                'id_ref_obat' => $item['medicine_id'],
                'jumlah' => $resolved['quantity'],
                'sub_total' => $resolved['subtotal'],
                'status' => ActiveFlag::Active,
            ]);
            $keptIds[] = $created->id;
        }

        foreach ($existingPivots as $pivot) {
            if (! in_array($pivot->id, $keptIds, true)) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }
    }

    /**
     * Terapkan perubahan per item tanpa menimpa baris lama yang tidak disentuh,
     * serta tolak konflik jika baris yang diubah sudah dimodifikasi oleh form lain.
     *
     * @param  array{upsert: array<int, array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null, has_expected_quantity: bool, expected_quantity: int|null, has_expected_subtotal: bool, expected_subtotal: int|null}>, remove_ids: array<int, int>}  $changes
     */
    private function applyItemChanges(MedicinePackage $package, array $changes, bool $syncHeaderPrice): void
    {
        $upserts = $changes['upsert'];
        $removeIds = $changes['remove_ids'];

        $existingPivots = new EloquentCollection(
            $this->loadAndValidateItemReferences($package, $upserts, 'item_changes.upsert')
        );
        $existingByMedId = $existingPivots->keyBy('id_ref_obat');

        foreach ($removeIds as $removeId) {
            $pivot = $existingPivots->get($removeId);
            if ($pivot === null) {
                throw $this->conflictException('Item paket obat yang akan dihapus sudah berubah oleh pengguna lain.');
            }

            $pivot->update(['status' => ActiveFlag::Inactive]);
            $pivot->delete();
            $existingPivots->forget($removeId);
        }

        $existingByMedId = $existingPivots->keyBy('id_ref_obat');

        foreach ($upserts as $index => $item) {
            $target = $item['id'] !== null
                ? $existingPivots->get($item['id'])
                : $existingByMedId->get($item['medicine_id']);

            if ($target !== null) {
                if (
                    ($item['has_expected_quantity'] && $target->jumlah !== $item['expected_quantity'])
                    || ($item['has_expected_subtotal'] && $target->sub_total !== $item['expected_subtotal'])
                ) {
                    throw $this->conflictException('Rincian item yang diubah sudah dimodifikasi oleh pengguna lain. Muat ulang detail terbaru.');
                }

                $resolved = $this->resolvePersistedValues($target, $item, (int) $index, 'item_changes.upsert');
                $target->update([
                    'id_ref_obat' => $item['medicine_id'],
                    'jumlah' => $resolved['quantity'],
                    'sub_total' => $resolved['subtotal'],
                ]);

                continue;
            }

            $resolved = $this->resolvePersistedValues(null, $item, (int) $index, 'item_changes.upsert');
            MedicinePackageItem::create([
                'id_ref_paket_obat' => $package->id,
                'id_ref_obat' => $item['medicine_id'],
                'jumlah' => $resolved['quantity'],
                'sub_total' => $resolved['subtotal'],
                'status' => ActiveFlag::Active,
            ]);
        }

        $remaining = MedicinePackageItem::query()
            ->where('id_ref_paket_obat', $package->id)
            ->lockForUpdate()
            ->get(['id', 'id_ref_obat', 'sub_total']);

        if ($remaining->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Paket obat harus memiliki minimal satu item obat.',
            ]);
        }

        $uniqueMedCount = $remaining->pluck('id_ref_obat')->filter()->unique()->count();
        if ($uniqueMedCount !== $remaining->count()) {
            throw ValidationException::withMessages([
                'item_changes.upsert.0.medicine_id' => 'Obat yang sama tidak boleh dipilih lebih dari sekali dalam satu paket.',
            ]);
        }

        if ($syncHeaderPrice) {
            $sumSubtotal = (float) $remaining->sum(static fn (MedicinePackageItem $item): int => (int) ($item->sub_total ?? 0));
            if ($sumSubtotal > self::MAX_INT32) {
                throw ValidationException::withMessages([
                    'price' => 'Harga paket melebihi batas maksimum kapasitas kolom.',
                ]);
            }

            $package->update(['harga' => (int) round($sumSubtotal)]);
        }
    }

    private function conflictException(string $message): HttpResponseException
    {
        return new HttpResponseException(response()->json(['message' => $message], 409));
    }

    /**
     * Tentukan apakah baris input masih identik dengan kondisi tersimpan di DB
     * (termasuk jumlah nol, sub_total NULL, maupun sub_total di batas INT32).
     */
    public static function matchesUnchangedPivot(
        MedicinePackageItem $target,
        int $medicineId,
        ?int $quantity,
        ?float $unitPrice,
        ?int $subtotal = null,
    ): bool {
        if ((int) $target->id_ref_obat !== $medicineId) {
            return false;
        }

        $targetQty = $target->jumlah;
        if ($targetQty === null ? $quantity !== null : $targetQty !== $quantity) {
            return false;
        }

        $targetSubTotal = $target->sub_total;
        if ($targetSubTotal === null) {
            return $unitPrice === null && $subtotal === null;
        }

        if ($targetQty !== null && $targetQty > 0) {
            $displayedUnitPrice = (float) ((int) round((float) $targetSubTotal / $targetQty));

            return $unitPrice !== null && $unitPrice === $displayedUnitPrice;
        }

        if ($targetQty === 0 && $targetSubTotal === 0) {
            return ($unitPrice === null || $unitPrice === 0.0)
                && ($subtotal === null || $subtotal === 0);
        }

        return $subtotal !== null && $subtotal === $targetSubTotal;
    }

    /**
     * Hitung nilai akhir yang akan disimpan setelah baris pivot dikunci di transaksi,
     * sambil menjaga baris lama yang tidak diubah dan menolak overflow INT32.
     *
     * @param  array{id: int|null, medicine_id: int, quantity: int|null, unit_price: float|null, subtotal: int|null}  $item
     * @return array{quantity: int|null, subtotal: int|null}
     */
    private function resolvePersistedValues(?MedicinePackageItem $target, array $item, int $index, string $errorPrefix = 'items'): array
    {
        if (
            $target !== null
            && self::matchesUnchangedPivot(
                $target,
                $item['medicine_id'],
                $item['quantity'],
                $item['unit_price'],
                $item['subtotal'],
            )
        ) {
            return [
                'quantity' => $target->jumlah,
                'subtotal' => $target->sub_total,
            ];
        }

        $quantity = $item['quantity'];
        if ($quantity === null) {
            throw ValidationException::withMessages([
                "{$errorPrefix}.{$index}.quantity" => 'Jumlah obat wajib diisi.',
            ]);
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                "{$errorPrefix}.{$index}.quantity" => 'Jumlah obat harus lebih dari 0.',
            ]);
        }

        $unitPrice = $item['unit_price'];
        if ($unitPrice === null) {
            throw ValidationException::withMessages([
                "{$errorPrefix}.{$index}.unit_price" => 'Harga satuan obat belum tersedia atau wajib diisi.',
            ]);
        }

        if ($unitPrice < 0) {
            throw ValidationException::withMessages([
                "{$errorPrefix}.{$index}.unit_price" => 'Harga satuan tidak boleh negatif.',
            ]);
        }

        $computedSubtotal = round((float) $quantity * $unitPrice);
        if (! is_finite($computedSubtotal) || $computedSubtotal < 0 || $computedSubtotal > self::MAX_INT32) {
            throw ValidationException::withMessages([
                "{$errorPrefix}.{$index}.subtotal" => 'Subtotal item melebihi batas maksimum kapasitas kolom.',
            ]);
        }

        return [
            'quantity' => $quantity,
            'subtotal' => (int) $computedSubtotal,
        ];
    }
}
