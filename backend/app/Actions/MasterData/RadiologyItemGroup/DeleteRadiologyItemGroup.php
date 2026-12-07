<?php

namespace App\Actions\MasterData\RadiologyItemGroup;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RadiologyItemGroup;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyItemGroup
{
    public function __construct(private readonly RadiologyItemGroupReferences $references) {}

    public function handle(RadiologyItemGroup $group): void
    {
        DB::transaction(function () use ($group): void {
            $locked = RadiologyItemGroup::query()->lockForUpdate()->findOrFail($group->id);

            $reason = $this->references->blockingReason($locked->id);
            if ($reason !== null) {
                throw new BusinessRuleException($reason);
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
