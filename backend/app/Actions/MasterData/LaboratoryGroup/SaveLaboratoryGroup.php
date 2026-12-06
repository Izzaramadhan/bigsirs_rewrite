<?php

namespace App\Actions\MasterData\LaboratoryGroup;

use App\Enums\ActiveFlag;
use App\Models\MasterData\LaboratoryCategory;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLaboratoryGroup
{
    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, int>|null  $itemIds
     */
    public function handle(array $columns, ?array $itemIds = null, ?LaboratoryGroup $group = null): LaboratoryGroup
    {
        return DB::transaction(function () use ($columns, $itemIds, $group): LaboratoryGroup {
            $locked = $group === null
                ? null
                : LaboratoryGroup::query()->lockForUpdate()->findOrFail($group->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = LaboratoryGroup::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama grup lab sudah digunakan.']);
                }
            }

            if (array_key_exists('id_kategori_lab', $columns)) {
                $categoryId = (int) $columns['id_kategori_lab'];
                $category = LaboratoryCategory::query()->lockForUpdate()->find($categoryId);
                if ($category === null) {
                    throw ValidationException::withMessages(['laboratory_category_id' => 'Kategori lab yang dipilih tidak ditemukan.']);
                }

                $keepingExistingCategory = $locked !== null && (int) $locked->id_kategori_lab === $categoryId;
                if (! $keepingExistingCategory && ! $category->isActive()) {
                    throw ValidationException::withMessages(['laboratory_category_id' => 'Kategori lab yang dipilih sudah dinonaktifkan.']);
                }
            }

            if ($itemIds !== null) {
                $existingPivots = $locked === null
                    ? collect()
                    : LaboratoryGroupItem::query()
                        ->where('id_grup', $locked->id)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_item');

                $existingItemIds = $existingPivots->keys()->map(static fn (mixed $id): int => (int) $id)->all();
                $masterItems = LaboratoryItem::query()
                    ->whereIn('id', $itemIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($itemIds as $itemId) {
                    $masterItem = $masterItems->get($itemId);
                    if ($masterItem === null) {
                        throw ValidationException::withMessages(['laboratory_item_ids' => 'Item lab yang dipilih tidak ditemukan.']);
                    }

                    $keepingExistingItem = in_array($itemId, $existingItemIds, true);
                    if (! $keepingExistingItem && ! $masterItem->isActive()) {
                        throw ValidationException::withMessages(['laboratory_item_ids' => 'Item lab yang dipilih sudah dinonaktifkan.']);
                    }
                }
            } else {
                $existingPivots = collect();
            }

            $record = $locked ?? new LaboratoryGroup([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            if ($itemIds !== null) {
                $this->syncItems($record, $itemIds, $existingPivots);
            }

            return $record->refresh();
        }, 5);
    }

    /**
     * @param  array<int, int>  $itemIds
     * @param  Collection<int|string, LaboratoryGroupItem>  $existingPivots
     */
    private function syncItems(LaboratoryGroup $group, array $itemIds, Collection $existingPivots): void
    {
        foreach ($existingPivots as $pivot) {
            if (! in_array((int) $pivot->id_item, $itemIds, true)) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }

        foreach ($itemIds as $itemId) {
            $existing = $existingPivots->get($itemId);
            if ($existing !== null) {
                if ($existing->status !== ActiveFlag::Active) {
                    $existing->update(['status' => ActiveFlag::Active]);
                }

                continue;
            }

            LaboratoryGroupItem::create([
                'id_grup' => $group->id,
                'id_item' => $itemId,
                'status' => ActiveFlag::Active,
            ]);
        }
    }
}
