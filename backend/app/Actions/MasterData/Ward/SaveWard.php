<?php

namespace App\Actions\MasterData\Ward;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Floor;
use App\Models\MasterData\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveWard
{
    public function __construct(private readonly WardReferences $references) {}

    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Ward $ward = null): Ward
    {
        return DB::transaction(function () use ($columns, $ward): Ward {
            $locked = $ward === null
                ? null
                : Ward::query()->lockForUpdate()->findOrFail($ward->id);

            $targetFloorId = array_key_exists('id_lantai', $columns)
                ? (int) $columns['id_lantai']
                : (int) ($locked->id_lantai ?? 0);

            if ($locked === null || (int) $locked->id_lantai !== $targetFloorId) {
                $activeFloor = Floor::query()
                    ->tap(static fn (Builder $query) => Floor::constrainOperationalActive($query))
                    ->lockForUpdate()
                    ->find($targetFloorId);

                if ($activeFloor === null) {
                    throw ValidationException::withMessages(['floor_id' => 'Lantai atau gedungnya tidak aktif atau tidak ditemukan.']);
                }

                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['floor_id' => 'Lantai tidak bisa diganti karena bangsal masih digunakan pada data kamar atau ruang.']);
                }
            }

            $code = array_key_exists('kode', $columns) ? $columns['kode'] : null;
            if (is_string($code) && $code !== '') {
                $codeQuery = Ward::query()->whereRaw('LOWER(kode) = LOWER(?)', [$code]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode bangsal sudah digunakan.']);
                }
            }

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = Ward::query()
                    ->where('id_lantai', $targetFloorId)
                    ->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);

                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama bangsal sudah digunakan pada lantai yang dipilih.']);
                }
            }

            $record = $locked ?? new Ward([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
