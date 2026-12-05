<?php

namespace App\Actions\MasterData\Position;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Position;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SavePosition
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Position $position = null): Position
    {
        return DB::transaction(function () use ($columns, $position): Position {
            $locked = $position === null
                ? null
                : Position::query()->lockForUpdate()->findOrFail($position->id);

            $name = $columns['jabatan'] ?? $locked?->jabatan;
            if (is_string($name) && $name !== '') {
                $nameQuery = Position::query()->whereRaw('LOWER(jabatan) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama jabatan sudah digunakan.']);
                }
            }

            if (array_key_exists('kode', $columns) && is_string($columns['kode']) && $columns['kode'] !== '') {
                $codeQuery = Position::query()->whereRaw('LOWER(kode) = LOWER(?)', [$columns['kode']]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode jabatan sudah digunakan.']);
                }
            }

            $record = $locked ?? new Position(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
