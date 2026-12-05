<?php

namespace App\Actions\MasterData\Regency;

use App\Actions\MasterData\NextRegionId;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRegency
{
    public function __construct(private readonly NextRegionId $nextRegionId) {}

    /** @param array{id_provinsi: string, nama: string, kode_kabupaten: string} $columns */
    public function handle(array $columns, ?Regency $regency = null): Regency
    {
        return DB::transaction(function () use ($columns, $regency): Regency {
            $locked = $regency === null
                ? null
                : Regency::query()->lockForUpdate()->findOrFail($regency->id);

            if ($locked?->id_provinsi !== $columns['id_provinsi']
                && Province::query()->where('status', 1)->lockForUpdate()->find($columns['id_provinsi']) === null) {
                throw ValidationException::withMessages(['province_id' => 'Provinsi yang dipilih tidak aktif atau tidak ditemukan.']);
            }

            $id = $locked->id ?? $this->nextRegionId->handle(Regency::query()->withDeleted(), 9_999, 'kabupaten/kota');
            $this->ensureCodeAvailable($columns['kode_kabupaten'], $locked?->id);

            $record = $locked ?? new Regency(['id' => $id, 'status' => 1]);
            $record->fill($columns)->save();

            return $record;
        }, 5);
    }

    private function ensureCodeAvailable(string $code, ?string $currentId): void
    {
        if ($code === '') {
            return;
        }

        $query = Regency::query()->whereRaw('LOWER(kode_kabupaten) = LOWER(?)', [$code]);
        if ($currentId !== null) {
            $query->whereKeyNot($currentId);
        }
        if ($query->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['code' => 'Kode kabupaten/kota sudah digunakan.']);
        }
    }
}
