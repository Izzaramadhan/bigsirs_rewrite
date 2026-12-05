<?php

namespace App\Actions\MasterData\District;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\District;
use Illuminate\Support\Facades\DB;

final class DeleteDistrict
{
    public function __construct(private readonly DistrictReferences $references) {}

    public function handle(District $district): void
    {
        DB::transaction(function () use ($district): void {
            $locked = District::query()->lockForUpdate()->findOrFail($district->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kecamatan masih digunakan pada data kelurahan/desa atau data SIMRS terkait.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
