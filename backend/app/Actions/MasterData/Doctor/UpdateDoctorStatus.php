<?php

namespace App\Actions\MasterData\Doctor;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Doctor;
use Illuminate\Support\Facades\DB;

final class UpdateDoctorStatus
{
    public function handle(Doctor $doctor, bool $isActive): Doctor
    {
        return DB::transaction(function () use ($doctor, $isActive): Doctor {
            $locked = Doctor::query()->whereKey($doctor->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => $isActive ? ActiveFlag::Active : ActiveFlag::Inactive,
            ]);

            return $locked;
        }, 3);
    }
}
