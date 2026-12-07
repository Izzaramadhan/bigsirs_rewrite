<?php

namespace App\Actions\MasterData\RoomClass;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RoomClass;
use Illuminate\Support\Facades\DB;

final class DeleteRoomClass
{
    public function __construct(private readonly RoomClassReferences $references) {}

    public function handle(RoomClass $roomClass): void
    {
        DB::transaction(function () use ($roomClass): void {
            $locked = RoomClass::query()->lockForUpdate()->findOrFail($roomClass->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kelas masih digunakan pada data kamar atau ruang. Gunakan kelas lain atau arsipkan kamar terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
