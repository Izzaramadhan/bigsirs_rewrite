<?php

namespace App\Actions\MasterData\Polyclinic;

use App\Models\MasterData\Polyclinic;
use Illuminate\Support\Facades\DB;

final class CreatePolyclinic
{
    public function __construct(private readonly EnsurePolyclinicCodeIsAvailable $checkCode) {}

    /** @param array<string, mixed> $columns */
    public function handle(array $columns): Polyclinic
    {
        return DB::transaction(function () use ($columns): Polyclinic {
            $this->checkCode->handle((string) $columns['kode']);

            return Polyclinic::create($columns)->refresh();
        }, 3);
    }
}
