<?php

namespace App\Actions\MasterData\TariffComponent;

use App\Enums\ActiveFlag;
use App\Models\MasterData\TariffComponent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveTariffComponent
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?TariffComponent $component = null): TariffComponent
    {
        return DB::transaction(function () use ($columns, $component): TariffComponent {
            $locked = $component === null
                ? null
                : TariffComponent::query()->lockForUpdate()->findOrFail($component->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = TariffComponent::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama komponen sudah digunakan.']);
                }
            }

            if (array_key_exists('kode', $columns) && is_string($columns['kode']) && $columns['kode'] !== '') {
                $codeQuery = TariffComponent::query()->whereRaw('LOWER(kode) = LOWER(?)', [$columns['kode']]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode komponen sudah digunakan.']);
                }
            }

            $record = $locked ?? new TariffComponent(['status' => ActiveFlag::Active]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
