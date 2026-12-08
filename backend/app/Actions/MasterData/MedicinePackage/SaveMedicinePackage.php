<?php

namespace App\Actions\MasterData\MedicinePackage;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Medicine;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicinePackage
{
    /** @var array<int, string> */
    public const RELATIONS = [
        'items.medicine:id,kode,nama,id_satuan_obat,harga_jual,status',
        'items.medicine.unit:id,nama',
    ];

    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, array{id: int|null, medicine_id: int, quantity: int, unit_price: float, subtotal: int}>|null  $items
     */
    public function handle(
        array $columns,
        ?array $items = null,
        ?MedicinePackage $package = null,
    ): MedicinePackage {
        return DB::transaction(function () use ($columns, $items, $package): MedicinePackage {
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

            $record = $locked ?? new MedicinePackage([
                'status' => ActiveFlag::Active,
                'created_at' => (float) now()->timestamp,
            ]);
            $record->fill($columns)->save();

            if ($items !== null) {
                $this->syncItems($record, $items);
            }

            return $record->refresh()->load(self::RELATIONS);
        }, 5);
    }

    /** @param array<int, array{id: int|null, medicine_id: int, quantity: int, unit_price: float, subtotal: int}> $items */
    private function syncItems(MedicinePackage $package, array $items): void
    {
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
        $masterMedicines = Medicine::query()
            ->whereIn('id', $medicineIds)
            ->lockForUpdate()
            ->get(['id', 'status'])
            ->keyBy('id');

        $seenPivotIds = [];
        foreach ($items as $index => $item) {
            if ($item['id'] !== null && ! $existingPivots->has($item['id'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.id" => 'Item obat tidak ditemukan pada paket ini.',
                ]);
            }

            if ($item['id'] !== null) {
                if (in_array($item['id'], $seenPivotIds, true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => 'ID item paket obat tidak boleh duplikat.',
                    ]);
                }

                $seenPivotIds[] = $item['id'];
            }

            $medId = $item['medicine_id'];
            $medicine = $masterMedicines->get($medId);

            if ($medicine === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => 'Obat yang dipilih tidak ditemukan.',
                ]);
            }

            if (! in_array($medId, $existingMedicineIds, true) && ! $medicine->isActive()) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => 'Obat yang dipilih sudah dinonaktifkan.',
                ]);
            }
        }

        $existingByMedId = $existingPivots->keyBy('id_ref_obat');
        $keptIds = [];
        $pendingCreates = [];

        foreach ($items as $item) {
            if ($item['id'] !== null) {
                /** @var MedicinePackageItem $target */
                $target = $existingPivots->get($item['id']);
                $target->update([
                    'id_ref_obat' => $item['medicine_id'],
                    'jumlah' => $item['quantity'],
                    'sub_total' => $this->resolveUpdatedSubtotal($target, $item),
                ]);
                $keptIds[] = $target->id;

                continue;
            }

            $pendingCreates[] = $item;
        }

        foreach ($pendingCreates as $item) {
            $candidate = $existingByMedId->get($item['medicine_id']);

            if ($candidate !== null && ! in_array($candidate->id, $keptIds, true)) {
                $candidate->update([
                    'id_ref_obat' => $item['medicine_id'],
                    'jumlah' => $item['quantity'],
                    'sub_total' => $this->resolveUpdatedSubtotal($candidate, $item),
                ]);
                $keptIds[] = $candidate->id;

                continue;
            }

            $created = MedicinePackageItem::create([
                'id_ref_paket_obat' => $package->id,
                'id_ref_obat' => $item['medicine_id'],
                'jumlah' => $item['quantity'],
                'sub_total' => $item['subtotal'],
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
     * Kembalikan sub_total lama jika obat, kuantitas, dan harga satuan tampilan
     * (pembulatan sub_total / jumlah) tidak berubah; null jika item baru atau diubah.
     */
    public static function unchangedSubtotal(
        MedicinePackageItem $target,
        int $medicineId,
        int $quantity,
        float $unitPrice,
    ): ?int {
        if (
            (int) $target->id_ref_obat !== $medicineId
            || $target->jumlah === null
            || (int) $target->jumlah !== $quantity
            || $target->sub_total === null
            || $quantity <= 0
        ) {
            return null;
        }

        $displayedUnitPrice = (int) round((float) $target->sub_total / $quantity);

        return $unitPrice === (float) $displayedUnitPrice ? (int) $target->sub_total : null;
    }

    /**
     * Pertahankan sub_total lama ketika kuantitas dan harga satuan tampilan
     * (pembulatan unit_price dari sub_total / jumlah) tidak diubah saat edit nama/header.
     *
     * @param  array{id: int|null, medicine_id: int, quantity: int, unit_price: float|int, subtotal: int}  $item
     */
    private function resolveUpdatedSubtotal(MedicinePackageItem $target, array $item): int
    {
        return self::unchangedSubtotal(
            $target,
            $item['medicine_id'],
            $item['quantity'],
            (float) $item['unit_price'],
        ) ?? $item['subtotal'];
    }
}
