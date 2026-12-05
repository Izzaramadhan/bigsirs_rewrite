<?php

namespace App\Actions\MasterData\Occupation;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Occupation;
use Illuminate\Support\Facades\DB;

final class DeleteOccupation
{
    public function __construct(private readonly OccupationReferences $references) {}

    public function handle(Occupation $occupation): void
    {
        DB::transaction(function () use ($occupation): void {
            $locked = Occupation::query()->lockForUpdate()->findOrFail($occupation->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Pekerjaan masih digunakan pada data pasien, dokter, atau pegawai.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
