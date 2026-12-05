<?php

namespace App\Actions\MasterData\Employee;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\MasterData\Employee;
use Illuminate\Support\Facades\DB;

final class UpdateEmployeeStatus
{
    public function handle(Employee $employee, bool $isActive): Employee
    {
        return DB::transaction(function () use ($employee, $isActive): Employee {
            $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $locked->update([
                'status' => $isActive ? ActiveFlag::Active : ActiveFlag::Inactive,
                'deleted_at' => DeletedMarker::ZERO,
            ]);

            return $locked;
        }, 3);
    }
}
