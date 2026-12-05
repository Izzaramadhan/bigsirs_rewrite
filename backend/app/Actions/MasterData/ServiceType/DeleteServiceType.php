<?php

namespace App\Actions\MasterData\ServiceType;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\ServiceType;
use Illuminate\Support\Facades\DB;

final class DeleteServiceType
{
    public function __construct(private readonly ServiceTypeReferences $references) {}

    public function handle(ServiceType $serviceType): void
    {
        DB::transaction(function () use ($serviceType): void {
            $locked = ServiceType::query()->lockForUpdate()->findOrFail($serviceType->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Jenis layanan masih digunakan pada data kunjungan.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
