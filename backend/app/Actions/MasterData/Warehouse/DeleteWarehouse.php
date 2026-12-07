<?php

namespace App\Actions\MasterData\Warehouse;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Warehouse;
use Illuminate\Support\Facades\DB;

final class DeleteWarehouse
{
    public function __construct(private readonly WarehouseReferences $references) {}

    public function handle(Warehouse $warehouse): void
    {
        DB::transaction(function () use ($warehouse): void {
            $locked = Warehouse::query()->lockForUpdate()->findOrFail($warehouse->id);

            if ($this->references->usedByPolyclinic($locked->id)) {
                throw new BusinessRuleException('Gudang tidak dapat dihapus karena masih digunakan sebagai gudang default pada poliklinik.');
            }

            if ($this->references->usedByLogistics($locked->id)) {
                throw new BusinessRuleException('Gudang masih digunakan pada data stok atau mutasi logistik. Arsipkan transaksi terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
