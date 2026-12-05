<?php

namespace App\Actions\MasterData\ActivityType;

use App\Models\MasterData\ActivityType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveActivityType
{
    /** @param array{nama?: string, parent_id?: ?int, tipe?: ?string, status?: bool} $columns */
    public function handle(array $columns, ?ActivityType $activityType = null): ActivityType
    {
        return DB::transaction(function () use ($columns, $activityType): ActivityType {
            $locked = $activityType === null
                ? null
                : ActivityType::query()->lockForUpdate()->findOrFail($activityType->id);

            $parentId = array_key_exists('parent_id', $columns)
                ? $columns['parent_id']
                : $locked?->parent_id;

            if ($locked !== null && $parentId !== null) {
                if ($parentId === $locked->id) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Jenis kegiatan tidak boleh menjadi induk untuk dirinya sendiri.',
                    ]);
                }

                if ($this->isDescendant($locked->id, $parentId)) {
                    throw ValidationException::withMessages([
                        'parent_id' => 'Induk tidak boleh berupa turunan dari jenis kegiatan ini sendiri.',
                    ]);
                }
            }

            if (array_key_exists('nama', $columns) || array_key_exists('parent_id', $columns)) {
                $nameToCheck = $columns['nama'] ?? $locked->nama ?? '';
                $duplicate = ActivityType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$nameToCheck]);
                if ($parentId === null) {
                    $duplicate->whereNull('parent_id');
                } else {
                    $duplicate->where('parent_id', $parentId);
                }
                if ($locked !== null) {
                    $duplicate->whereKeyNot($locked->id);
                }

                if ($duplicate->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama jenis kegiatan sudah digunakan pada induk yang sama.']);
                }
            }

            $record = $locked ?? new ActivityType(['status' => true]);
            $record->fill($columns)->save();

            return $record->refresh()->load('parent:id,nama');
        }, 5);
    }

    private function isDescendant(int $rootId, int $candidateParentId): bool
    {
        $visited = [$rootId => true];
        $queue = [$rootId];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            $children = ActivityType::query()
                ->where('parent_id', $currentId)
                ->lockForUpdate()
                ->pluck('id');

            foreach ($children as $childId) {
                $childInt = (int) $childId;
                if ($childInt === $candidateParentId) {
                    return true;
                }
                if (! isset($visited[$childInt])) {
                    $visited[$childInt] = true;
                    $queue[] = $childInt;
                }
            }
        }

        return false;
    }
}
