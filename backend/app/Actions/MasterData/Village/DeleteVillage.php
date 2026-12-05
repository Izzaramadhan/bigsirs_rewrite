<?php

namespace App\Actions\MasterData\Village;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Village;
use Illuminate\Support\Facades\DB;

final class DeleteVillage
{
    public function __construct(private readonly VillageReferences $references) {}

    public function handle(Village $village): void
    {
        DB::transaction(function () use ($village): void {
            $locked = Village::query()->lockForUpdate()->findOrFail($village->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kelurahan masih digunakan pada data pasien atau data SIMRS terkait.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
