<?php

namespace App\Actions\MasterData\Floor;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Floor;
use Illuminate\Support\Facades\DB;

final class DeleteFloor
{
    public function __construct(private readonly FloorReferences $references) {}

    public function handle(Floor $floor): void
    {
        DB::transaction(function () use ($floor): void {
            $locked = Floor::query()->lockForUpdate()->findOrFail($floor->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Lantai masih digunakan pada data bangsal. Gunakan lantai lain atau arsipkan bangsal terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
