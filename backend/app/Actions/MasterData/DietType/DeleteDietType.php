<?php

namespace App\Actions\MasterData\DietType;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\DietType;
use Illuminate\Support\Facades\DB;

final class DeleteDietType
{
    public function __construct(private readonly DietTypeReferences $references) {}

    public function handle(DietType $dietType): void
    {
        DB::transaction(function () use ($dietType): void {
            $locked = DietType::query()->lockForUpdate()->findOrFail($dietType->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Asuhan gizi masih digunakan pada data diet pasien.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
