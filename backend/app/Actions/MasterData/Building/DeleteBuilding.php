<?php

namespace App\Actions\MasterData\Building;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Building;
use Illuminate\Support\Facades\DB;

final class DeleteBuilding
{
    public function __construct(private readonly BuildingReferences $references) {}

    public function handle(Building $building): void
    {
        DB::transaction(function () use ($building): void {
            $locked = Building::query()->lockForUpdate()->findOrFail($building->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Gedung masih digunakan pada data lantai. Gunakan gedung lain atau arsipkan lantai terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
