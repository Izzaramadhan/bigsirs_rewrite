<?php

namespace App\Actions\MasterData\RadiologyGroup;

use App\Enums\ActiveFlag;
use App\Models\MasterData\ActivityType;
use App\Models\MasterData\RadiologyCategory;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use App\Models\MasterData\RadiologyItemGroup;
use App\Models\MasterData\RadiologyType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyGroup
{
    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, int>|null  $itemGroupIds
     */
    public function handle(array $columns, ?array $itemGroupIds = null, ?RadiologyGroup $group = null): RadiologyGroup
    {
        return DB::transaction(function () use ($columns, $itemGroupIds, $group): RadiologyGroup {
            $locked = $group === null
                ? null
                : RadiologyGroup::query()->lockForUpdate()->findOrFail($group->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = RadiologyGroup::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama grup radiologi sudah digunakan.']);
                }
            }

            if (array_key_exists('id_kategori_rad', $columns)) {
                $categoryId = (int) $columns['id_kategori_rad'];
                $category = RadiologyCategory::query()->lockForUpdate()->find($categoryId);
                if ($category === null) {
                    throw ValidationException::withMessages(['radiology_category_id' => 'Kategori radiologi yang dipilih tidak ditemukan.']);
                }

                $keepingExisting = $locked !== null && (int) $locked->id_kategori_rad === $categoryId;
                if (! $keepingExisting && ! $category->isActive()) {
                    throw ValidationException::withMessages(['radiology_category_id' => 'Kategori radiologi yang dipilih sudah dinonaktifkan.']);
                }
            }

            if (array_key_exists('id_tipe_rad', $columns)) {
                $typeId = (int) $columns['id_tipe_rad'];
                $type = RadiologyType::query()->lockForUpdate()->find($typeId);
                if ($type === null) {
                    throw ValidationException::withMessages(['radiology_type_id' => 'Tipe radiologi yang dipilih tidak ditemukan.']);
                }

                $keepingExisting = $locked !== null && (int) $locked->id_tipe_rad === $typeId;
                if (! $keepingExisting && ! $type->isActive()) {
                    throw ValidationException::withMessages(['radiology_type_id' => 'Tipe radiologi yang dipilih sudah dinonaktifkan.']);
                }
            }

            if (array_key_exists('id_ref_jenis_kegiatan', $columns)) {
                $activityTypeId = (int) $columns['id_ref_jenis_kegiatan'];
                $activityType = ActivityType::query()->lockForUpdate()->find($activityTypeId);
                if ($activityType === null) {
                    throw ValidationException::withMessages(['activity_type_id' => 'Jenis kegiatan yang dipilih tidak ditemukan.']);
                }

                $keepingExisting = $locked !== null && (int) $locked->id_ref_jenis_kegiatan === $activityTypeId;
                if (! $keepingExisting && ! $activityType->isActive()) {
                    throw ValidationException::withMessages(['activity_type_id' => 'Jenis kegiatan yang dipilih sudah dinonaktifkan.']);
                }
            }

            if ($itemGroupIds !== null) {
                $existingPivots = $locked === null
                    ? collect()
                    : RadiologyGroupItemGroup::query()
                        ->where('id_grup_rad', $locked->id)
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id_kelompok_rad');

                $existingIds = $existingPivots
                    ->filter(static fn (RadiologyGroupItemGroup $pivot): bool => $pivot->status === ActiveFlag::Active)
                    ->keys()
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->all();
                $masterItemGroups = RadiologyItemGroup::query()
                    ->whereIn('id', $itemGroupIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($itemGroupIds as $itemGroupId) {
                    $masterItemGroup = $masterItemGroups->get($itemGroupId);
                    if ($masterItemGroup === null) {
                        throw ValidationException::withMessages(['radiology_item_group_ids' => 'Kelompok item radiologi yang dipilih tidak ditemukan.']);
                    }

                    $keepingExisting = in_array($itemGroupId, $existingIds, true);
                    if (! $keepingExisting && ! $masterItemGroup->isActive()) {
                        throw ValidationException::withMessages(['radiology_item_group_ids' => 'Kelompok item radiologi yang dipilih sudah dinonaktifkan.']);
                    }
                }
            } else {
                $existingPivots = collect();
            }

            $record = $locked ?? new RadiologyGroup([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            if ($itemGroupIds !== null) {
                $this->syncItemGroups($record, $itemGroupIds, $existingPivots);
            }

            return $record->refresh();
        }, 5);
    }

    /**
     * @param  array<int, int>  $itemGroupIds
     * @param  Collection<int|string, RadiologyGroupItemGroup>  $existingPivots
     */
    private function syncItemGroups(RadiologyGroup $group, array $itemGroupIds, Collection $existingPivots): void
    {
        foreach ($existingPivots as $pivot) {
            if ($pivot->status === ActiveFlag::Active && ! in_array((int) $pivot->id_kelompok_rad, $itemGroupIds, true)) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }

        foreach ($itemGroupIds as $itemGroupId) {
            $existing = $existingPivots->get($itemGroupId);
            if ($existing !== null) {
                if ($existing->status !== ActiveFlag::Active) {
                    $existing->update(['status' => ActiveFlag::Active]);
                }

                continue;
            }

            RadiologyGroupItemGroup::create([
                'id_grup_rad' => $group->id,
                'id_kelompok_rad' => $itemGroupId,
                'status' => ActiveFlag::Active,
            ]);
        }
    }
}
