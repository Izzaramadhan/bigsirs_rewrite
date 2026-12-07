<?php

namespace App\Actions\MasterData\RadiologyItem;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RadiologyItem;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyItem
{
    public function __construct(private readonly RadiologyItemReferences $references) {}

    public function handle(RadiologyItem $item): void
    {
        DB::transaction(function () use ($item): void {
            $locked = RadiologyItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Item radiologi masih digunakan oleh transaksi radiologi. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
