<?php

namespace App\Http\Resources\Examination;

use App\Models\Admission\Visit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource detail kunjungan pemeriksaan per visit, mencakup histori kunjungan pasien
 * dan ketersediaan tenaga / skema per peran klinis.
 */
final class ExaminationDetailResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var array{visit: Visit, visit_history: list<array<string, mixed>>, staff_availability: array<string, bool>, hais_mapping?: array<string, mixed>} $payload */
        $payload = $this->resource;

        $base = ExaminationResource::make($payload['visit'])->toArray($request);

        return [
            ...$base,
            'visit_history' => $payload['visit_history'],
            'staff_availability' => $payload['staff_availability'],
            'hais_mapping' => $payload['hais_mapping'] ?? null,
        ];
    }
}
