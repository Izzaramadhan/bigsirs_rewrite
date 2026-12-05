<?php

namespace App\Actions\MasterData\Polyclinic;

use App\Models\MasterData\Polyclinic;
use Illuminate\Support\Facades\DB;

final class UpdatePolyclinic
{
    public function __construct(private readonly EnsurePolyclinicCodeIsAvailable $checkCode) {}

    /** @param array<string, mixed> $columns */
    public function handle(Polyclinic $polyclinic, array $columns): Polyclinic
    {
        return DB::transaction(function () use ($polyclinic, $columns): Polyclinic {
            $locked = Polyclinic::query()->whereKey($polyclinic->id)->lockForUpdate()->firstOrFail();

            if (isset($columns['kode'])) {
                $this->checkCode->handle((string) $columns['kode'], $locked);
            }

            $locked->update($columns);

            return $locked;
        }, 3);
    }
}
