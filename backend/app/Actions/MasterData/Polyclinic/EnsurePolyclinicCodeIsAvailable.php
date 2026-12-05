<?php

namespace App\Actions\MasterData\Polyclinic;

use App\Models\MasterData\Polyclinic;
use Illuminate\Validation\ValidationException;

final class EnsurePolyclinicCodeIsAvailable
{
    /** Ulangi pengecekan di transaksi karena ref_poliklinik tidak punya indeks unik untuk kode. */
    public function handle(string $code, ?Polyclinic $current = null): void
    {
        $query = Polyclinic::query()->whereRaw('UPPER(kode) = ?', [$code]);

        if ($current !== null) {
            $query->whereKeyNot($current->getKey());
        }

        if ($query->lockForUpdate()->first(['id']) !== null) {
            throw ValidationException::withMessages(['code' => 'Kode poliklinik sudah digunakan.']);
        }
    }
}
