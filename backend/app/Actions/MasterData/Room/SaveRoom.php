<?php

namespace App\Actions\MasterData\Room;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Ward;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRoom
{
    public function __construct(private readonly RoomReferences $references) {}

    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Room $room = null): Room
    {
        return DB::transaction(function () use ($columns, $room): Room {
            $locked = $room === null
                ? null
                : Room::query()->lockForUpdate()->findOrFail($room->id);

            $targetWardId = array_key_exists('id_bangsal', $columns)
                ? (int) $columns['id_bangsal']
                : (int) ($locked->id_bangsal ?? 0);

            if ($locked === null || (int) $locked->id_bangsal !== $targetWardId) {
                $activeWard = Ward::query()
                    ->tap(static fn (Builder $query) => Ward::constrainOperationalActive($query))
                    ->lockForUpdate()
                    ->find($targetWardId);

                if ($activeWard === null) {
                    throw ValidationException::withMessages(['ward_id' => 'Bangsal atau induknya (lantai/gedung) tidak aktif atau tidak ditemukan.']);
                }

                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['ward_id' => 'Bangsal tidak bisa diganti karena kamar masih digunakan pada data bed atau ruang.']);
                }
            }

            if (array_key_exists('id_kelas', $columns) && $columns['id_kelas'] !== null) {
                $targetClassId = (int) $columns['id_kelas'];

                if ($locked === null || $locked->id_kelas === null || (int) $locked->id_kelas !== $targetClassId) {
                    if (RoomClass::query()->where('status', ActiveFlag::Active)->lockForUpdate()->find($targetClassId) === null) {
                        throw ValidationException::withMessages(['room_class_id' => 'Kelas yang dipilih tidak aktif atau tidak ditemukan.']);
                    }

                    // Aturan sinkronisasi kelas: tolak perubahan kelas selama ref_ruang aktif masih merujuk kamar ini agar kelas dua tabel tetap konsisten.
                    if ($locked !== null && $this->references->hasRuang($locked->id)) {
                        throw ValidationException::withMessages(['room_class_id' => 'Kelas tidak bisa diganti karena kamar masih digunakan pada data ruang.']);
                    }
                }
            }

            $code = array_key_exists('kode', $columns) ? $columns['kode'] : null;
            if (is_string($code) && $code !== '') {
                $codeQuery = Room::query()->whereRaw('LOWER(kode) = LOWER(?)', [$code]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode kamar sudah digunakan.']);
                }
            }

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = Room::query()
                    ->where('id_bangsal', $targetWardId)
                    ->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);

                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kamar sudah digunakan pada bangsal yang dipilih.']);
                }
            }

            $record = $locked ?? new Room([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
