<?php

namespace App\Actions\MasterData\DoctorSchedule;

use App\Enums\ActiveFlag;
use App\Models\MasterData\DoctorSchedule;
use Illuminate\Support\Facades\DB;

final class DeleteDoctorSchedule
{
    public function handle(DoctorSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $locked = DoctorSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => ActiveFlag::Inactive,
                'deleted_at' => $locked->freshTimestampString(),
            ]);
        }, 3);
    }
}
