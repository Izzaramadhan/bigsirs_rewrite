<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class EmployeeOptionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Employee $employee */
        $employee = $this->resource;

        return [
            'id' => $employee->id,
            'code' => $employee->nip,
            'name' => $employee->person?->nama,
            'position_id' => $employee->id_jabatan,
            'profession' => $employee->position?->jabatan,
            'position' => $employee->position === null ? null : [
                'id' => $employee->position->id,
                'code' => $employee->position->kode,
                'name' => $employee->position->jabatan,
            ],
            'is_active' => $employee->status === ActiveFlag::Active,
        ];
    }
}
