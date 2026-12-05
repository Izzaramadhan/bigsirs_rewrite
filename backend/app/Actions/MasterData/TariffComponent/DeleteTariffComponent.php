<?php

namespace App\Actions\MasterData\TariffComponent;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\TariffComponent;
use Illuminate\Support\Facades\DB;

final class DeleteTariffComponent
{
    public function __construct(private readonly TariffComponentReferences $references) {}

    public function handle(TariffComponent $component): void
    {
        DB::transaction(function () use ($component): void {
            $locked = TariffComponent::query()->lockForUpdate()->findOrFail($component->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Komponen tindakan masih digunakan oleh jenis tarif. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
