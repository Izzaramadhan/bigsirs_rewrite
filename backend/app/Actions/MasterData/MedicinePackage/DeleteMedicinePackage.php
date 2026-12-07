<?php

namespace App\Actions\MasterData\MedicinePackage;

use App\Enums\ActiveFlag;
use App\Models\MasterData\MedicinePackage;
use App\Models\MasterData\MedicinePackageItem;
use Illuminate\Support\Facades\DB;

final class DeleteMedicinePackage
{
    public function handle(MedicinePackage $package): void
    {
        DB::transaction(function () use ($package): void {
            $locked = MedicinePackage::query()->lockForUpdate()->findOrFail($package->id);

            $pivots = MedicinePackageItem::query()
                ->where('id_ref_paket_obat', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($pivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
