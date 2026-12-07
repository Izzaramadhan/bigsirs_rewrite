<?php

namespace App\Actions\MasterData\LaboratoryGroup;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryGroupItem;
use Illuminate\Support\Facades\DB;

final class DeleteLaboratoryGroup
{
    public function __construct(private readonly LaboratoryGroupReferences $references) {}

    public function handle(LaboratoryGroup $group): void
    {
        DB::transaction(function () use ($group): void {
            $locked = LaboratoryGroup::query()->lockForUpdate()->findOrFail($group->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Grup lab masih digunakan oleh transaksi pemeriksaan, pemetaan lab, atau tagihan aktif. Gunakan fitur nonaktifkan status.');
            }

            $pivots = LaboratoryGroupItem::query()
                ->where('id_grup', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($pivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
