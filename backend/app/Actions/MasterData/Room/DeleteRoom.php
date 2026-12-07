<?php

namespace App\Actions\MasterData\Room;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Room;
use Illuminate\Support\Facades\DB;

final class DeleteRoom
{
    public function __construct(private readonly RoomReferences $references) {}

    public function handle(Room $room): void
    {
        DB::transaction(function () use ($room): void {
            $locked = Room::query()->lockForUpdate()->findOrFail($room->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kamar masih digunakan pada data bed atau ruang. Gunakan kamar lain atau arsipkan bed terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
