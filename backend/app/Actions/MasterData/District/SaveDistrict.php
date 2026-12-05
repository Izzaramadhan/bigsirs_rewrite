<?php

namespace App\Actions\MasterData\District;

use App\Actions\MasterData\NextRegionId;
use App\Models\MasterData\District;
use App\Models\MasterData\Regency;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveDistrict
{
    public function __construct(
        private readonly DistrictReferences $references,
        private readonly NextRegionId $nextRegionId,
    ) {}

    /** @param array{id_kabupaten: string, nama: string, kode_kecamatan: string} $columns */
    public function handle(array $columns, ?District $district = null): District
    {
        return DB::transaction(function () use ($columns, $district): District {
            $locked = $district === null
                ? null
                : District::query()->lockForUpdate()->findOrFail($district->id);

            if ($locked?->id_kabupaten !== $columns['id_kabupaten']) {
                if (Regency::query()->where('status', 1)->lockForUpdate()->find($columns['id_kabupaten']) === null) {
                    throw ValidationException::withMessages(['regency_id' => 'Kabupaten/kota yang dipilih tidak aktif atau tidak ditemukan.']);
                }
                if ($locked !== null && $this->references->exist($locked->id)) {
                    throw ValidationException::withMessages(['regency_id' => 'Kabupaten/kota tidak bisa diganti karena kecamatan masih digunakan pada data terkait.']);
                }
            }

            $id = $locked->id ?? $this->nextRegionId->handle(District::query()->withDeleted(), 9_999_999, 'kecamatan');
            $this->ensureAvailable($columns, $locked?->id);

            $record = $locked ?? new District(['id' => $id, 'status' => 1]);
            $record->fill($columns)->save();

            return $record;
        }, 5);
    }

    /** @param array{id_kabupaten: string, nama: string, kode_kecamatan: string} $columns */
    private function ensureAvailable(array $columns, ?string $currentId): void
    {
        $query = District::query();
        if ($currentId !== null) {
            $query->whereKeyNot($currentId);
        }

        $code = $columns['kode_kecamatan'];
        if ($code !== '' && (clone $query)->whereRaw('LOWER(kode_kecamatan) = LOWER(?)', [$code])->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['code' => 'Kode kecamatan sudah digunakan.']);
        }

        if ($query->where('id_kabupaten', $columns['id_kabupaten'])
            ->whereRaw('LOWER(nama) = LOWER(?)', [$columns['nama']])->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['name' => 'Nama kecamatan sudah digunakan pada kabupaten/kota ini.']);
        }
    }
}
