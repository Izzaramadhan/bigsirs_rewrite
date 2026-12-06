<?php

namespace App\Actions\MasterData\LaboratoryItem;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Support\Facades\DB;

final class DeleteLaboratoryItem
{
    public function __construct(private readonly LaboratoryItemReferences $references) {}

    public function handle(LaboratoryItem $item): void
    {
        DB::transaction(function () use ($item): void {
            $locked = LaboratoryItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Item lab masih digunakan oleh grup lab atau transaksi pemeriksaan. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
