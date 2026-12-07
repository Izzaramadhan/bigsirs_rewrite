<?php

namespace App\Actions\MasterData\RadiologyType;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RadiologyType;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyType
{
    public function __construct(private readonly RadiologyTypeReferences $references) {}

    public function handle(RadiologyType $type): void
    {
        DB::transaction(function () use ($type): void {
            $locked = RadiologyType::query()->lockForUpdate()->findOrFail($type->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Tipe radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
