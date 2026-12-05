<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedureUserMapping;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicalProcedure */
final class ProcedureUserMappingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'procedure' => [
                'id' => $this->id,
                'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
                'name' => (string) $this->nama,
                'is_visible' => $this->status === '1',
            ],
            'employees' => $this->whenLoaded('userMappings', fn (): array => $this->userMappings
                ->map(static fn (ProcedureUserMapping $mapping): ?Employee => $mapping->employee)
                ->filter()
                ->map(static fn (Employee $employee): array => [
                    'id' => $employee->id,
                    'code' => $employee->nip,
                    'name' => $employee->person?->nama,
                    'position_id' => $employee->id_jabatan,
                    'profession' => $employee->position?->jabatan,
                    'is_active' => $employee->status === ActiveFlag::Active,
                ])
                ->values()
                ->all()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
