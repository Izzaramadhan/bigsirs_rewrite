<?php

namespace App\Actions\MasterData\ProcedurePackage;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use Illuminate\Support\Facades\DB;

final class DeleteProcedurePackage
{
    public function __construct(private readonly ProcedurePackageReferences $references) {}

    public function handle(ProcedurePackage $package): void
    {
        DB::transaction(function () use ($package): void {
            $locked = ProcedurePackage::query()->lockForUpdate()->findOrFail($package->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Paket tindakan masih digunakan pada transaksi pelayanan. Gunakan fitur nonaktifkan status.');
            }

            $pivots = ProcedurePackageItem::query()
                ->where('id_ref_paket_tindakan', $locked->id)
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
