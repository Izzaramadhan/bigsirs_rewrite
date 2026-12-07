<?php

namespace App\Actions\MasterData\RoomClass;

use App\Enums\ActiveFlag;
use App\Models\MasterData\RoomClass;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRoomClass
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?RoomClass $roomClass = null): RoomClass
    {
        return DB::transaction(function () use ($columns, $roomClass): RoomClass {
            $locked = $roomClass === null
                ? null
                : RoomClass::query()->lockForUpdate()->findOrFail($roomClass->id);

            $code = array_key_exists('kode', $columns) ? $columns['kode'] : null;
            if (is_string($code) && $code !== '') {
                $codeQuery = RoomClass::query()->whereRaw('LOWER(kode) = LOWER(?)', [$code]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode kelas sudah digunakan.']);
                }
            }

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = RoomClass::query()->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama kelas sudah terdaftar.']);
                }
            }

            $record = $locked ?? new RoomClass([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
