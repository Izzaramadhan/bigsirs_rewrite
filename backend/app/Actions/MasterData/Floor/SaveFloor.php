<?php

namespace App\Actions\MasterData\Floor;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Building;
use App\Models\MasterData\Floor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveFloor
{
    public function __construct(private readonly FloorReferences $references) {}

    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Floor $floor = null): Floor
    {
        return DB::transaction(function () use ($columns, $floor): Floor {
            $locked = $floor === null
                ? null
                : Floor::query()->lockForUpdate()->findOrFail($floor->id);

            $targetBuildingId = array_key_exists('id_gedung', $columns)
                ? (int) $columns['id_gedung']
                : (int) ($locked->id_gedung ?? 0);

            if ($locked === null || (int) $locked->id_gedung !== $targetBuildingId) {
                if (Building::query()->where('status', ActiveFlag::Active)->lockForUpdate()->find($targetBuildingId) === null) {
                    throw ValidationException::withMessages(['building_id' => 'Gedung yang dipilih tidak aktif atau tidak ditemukan.']);
                }

                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['building_id' => 'Gedung tidak bisa diganti karena lantai masih digunakan pada data bangsal.']);
                }
            }

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = Floor::query()
                    ->where('id_gedung', $targetBuildingId)
                    ->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);

                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama lantai sudah digunakan pada gedung yang dipilih.']);
                }
            }

            $record = $locked ?? new Floor([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
