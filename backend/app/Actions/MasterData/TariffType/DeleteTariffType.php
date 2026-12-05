<?php

namespace App\Actions\MasterData\TariffType;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use Illuminate\Support\Facades\DB;

final class DeleteTariffType
{
    public function __construct(private readonly TariffTypeReferences $references) {}

    public function handle(TariffType $tariffType): void
    {
        DB::transaction(function () use ($tariffType): void {
            $locked = TariffType::query()->lockForUpdate()->findOrFail($tariffType->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Jenis tarif masih digunakan oleh data tindakan atau tarif lain. Gunakan fitur nonaktifkan status.');
            }

            $pivots = TariffTypeComponent::query()
                ->where('id_jenis_tarif', $locked->id)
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
