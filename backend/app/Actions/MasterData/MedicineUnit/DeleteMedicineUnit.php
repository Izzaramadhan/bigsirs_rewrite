<?php

namespace App\Actions\MasterData\MedicineUnit;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicineUnit;
use Illuminate\Support\Facades\DB;

final class DeleteMedicineUnit
{
    public function __construct(private readonly MedicineUnitReferences $references) {}

    public function handle(MedicineUnit $unit): void
    {
        DB::transaction(function () use ($unit): void {
            $locked = MedicineUnit::query()->lockForUpdate()->findOrFail($unit->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Satuan obat masih digunakan oleh data obat. Gunakan data satuan lain atau arsipkan obat terkait terlebih dahulu.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
