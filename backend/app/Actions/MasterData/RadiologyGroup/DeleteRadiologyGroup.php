<?php

namespace App\Actions\MasterData\RadiologyGroup;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RadiologyGroup;
use App\Models\MasterData\RadiologyGroupItemGroup;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyGroup
{
    public function __construct(private readonly RadiologyGroupReferences $references) {}

    public function handle(RadiologyGroup $group): void
    {
        DB::transaction(function () use ($group): void {
            $locked = RadiologyGroup::query()->lockForUpdate()->findOrFail($group->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Grup radiologi masih digunakan oleh transaksi pemeriksaan radiologi. Gunakan fitur nonaktifkan status.');
            }

            $pivots = RadiologyGroupItemGroup::query()
                ->where('id_grup_rad', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($pivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
