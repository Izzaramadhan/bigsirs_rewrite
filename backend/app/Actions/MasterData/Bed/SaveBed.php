<?php

namespace App\Actions\MasterData\Bed;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveBed
{
    public function __construct(private readonly BedReferences $references) {}

    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Bed $bed = null): Bed
    {
        return DB::transaction(function () use ($columns, $bed): Bed {
            $locked = $bed === null
                ? null
                : Bed::query()->lockForUpdate()->findOrFail($bed->id);

            $targetRoomId = array_key_exists('id_kamar', $columns)
                ? (int) $columns['id_kamar']
                : (int) ($locked->id_kamar ?? 0);

            if ($locked === null || (int) $locked->id_kamar !== $targetRoomId) {
                $activeRoom = Room::query()
                    ->tap(static fn (Builder $query) => Room::constrainOperationalActive($query))
                    ->lockForUpdate()
                    ->find($targetRoomId);

                if ($activeRoom === null) {
                    throw ValidationException::withMessages(['room_id' => 'Kamar atau induknya (bangsal/lantai/gedung) tidak aktif atau tidak ditemukan.']);
                }

                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['room_id' => 'Kamar tidak bisa diganti karena bed masih digunakan pada transaksi rawat inap atau jadwal operasi.']);
                }
            }

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = Bed::query()
                    ->where('id_kamar', $targetRoomId)
                    ->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);

                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama bed sudah digunakan pada kamar yang dipilih.']);
                }
            }

            $record = $locked ?? new Bed([
                'status' => ActiveFlag::Active,
            ]);
            if ($locked === null) {
                $record->tersedia = 'kosong';
            }
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
