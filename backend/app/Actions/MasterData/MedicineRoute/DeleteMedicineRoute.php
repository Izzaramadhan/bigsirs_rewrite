<?php

namespace App\Actions\MasterData\MedicineRoute;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicineRoute;
use Illuminate\Support\Facades\DB;

final class DeleteMedicineRoute
{
    public function __construct(private readonly MedicineRouteReferences $references) {}

    public function handle(MedicineRoute $route): void
    {
        DB::transaction(function () use ($route): void {
            $locked = MedicineRoute::query()->lockForUpdate()->findOrFail($route->id);

            if ($this->references->usedByMedicines($locked->id)) {
                throw new BusinessRuleException('Jalur masuk obat tidak dapat dihapus karena masih digunakan oleh data obat. Arsipkan data obat terkait terlebih dahulu.');
            }

            if ($this->references->usedByPrescriptions($locked->id)) {
                throw new BusinessRuleException('Jalur masuk obat tidak dapat dihapus karena masih digunakan pada transaksi racikan atau resep. Arsipkan data terkait terlebih dahulu.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
