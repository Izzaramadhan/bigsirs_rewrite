<?php

namespace App\Actions\MasterData\Village;

use App\Models\MasterData\District;
use App\Models\MasterData\Village;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveVillage
{
    public function __construct(private readonly VillageReferences $references) {}

    /** @param array{id_kecamatan: string, nama: string, kode_kelurahan: ?string} $columns */
    public function handle(array $columns, ?Village $village = null): Village
    {
        return DB::transaction(function () use ($columns, $village): Village {
            $locked = $village === null
                ? null
                : Village::query()->lockForUpdate()->findOrFail($village->id);

            if ($locked?->id_kecamatan !== $columns['id_kecamatan']) {
                if (District::query()->where('status', 1)->lockForUpdate()->find($columns['id_kecamatan']) === null) {
                    throw ValidationException::withMessages(['district_id' => 'Kecamatan yang dipilih tidak aktif atau tidak ditemukan.']);
                }
                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['district_id' => 'Kecamatan tidak bisa diganti karena kelurahan masih digunakan pada data terkait.']);
                }
            }

            $this->ensureAvailable($columns, $locked?->id);

            $record = $locked ?? new Village(['status' => 1]);
            $record->fill($columns)->save();

            return $record;
        }, 5);
    }

    /** @param array{id_kecamatan: string, nama: string, kode_kelurahan: ?string} $columns */
    private function ensureAvailable(array $columns, ?int $currentId): void
    {
        $query = Village::query();
        if ($currentId !== null) {
            $query->whereKeyNot($currentId);
        }

        $code = $columns['kode_kelurahan'];
        if ($code !== null && $code !== ''
            && (clone $query)->whereRaw('LOWER(kode_kelurahan) = LOWER(?)', [$code])->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['code' => 'Kode kelurahan sudah digunakan.']);
        }

        if ($query->where('id_kecamatan', $columns['id_kecamatan'])
            ->whereRaw('LOWER(nama) = LOWER(?)', [$columns['nama']])->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['name' => 'Nama kelurahan sudah digunakan pada kecamatan ini.']);
        }
    }
}
