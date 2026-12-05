<?php

namespace App\Http\Resources\MasterData;

use App\Enums\ActiveFlag;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReportGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MedicalProcedure */
final class MedicalProcedureResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => ($this->kode === null || $this->kode === '') ? null : $this->kode,
            'name' => (string) $this->nama,
            'unit' => ($this->satuan === null || $this->satuan === '') ? null : $this->satuan,
            'price' => $this->harga,
            'is_visible' => $this->status === '1',
            'status' => $this->status,
            'procedure_category_id' => $this->id_kategori,
            'primary_tariff_type_id' => $this->id_jenis_tarif,
            'icd9_cm_id' => $this->whenLoaded('icd9Cm', fn (): ?int => $this->icd9Cm?->id),
            'category' => $this->whenLoaded('category', fn (): ?array => $this->category !== null ? [
                'id' => $this->category->id,
                'code' => ($this->category->kode === null || $this->category->kode === '') ? null : $this->category->kode,
                'name' => $this->category->nama,
            ] : null),
            'icd9_cm' => $this->whenLoaded('icd9Cm', fn (): ?array => $this->icd9Cm !== null ? [
                'id' => $this->icd9Cm->id,
                'code' => $this->icd9Cm->kode,
                'name' => $this->icd9Cm->nama,
                'is_active' => $this->icd9Cm->status === 1,
            ] : null),
            'polyclinics' => $this->whenLoaded('polyclinics', fn (): array => $this->polyclinics->map(
                static fn (Polyclinic $polyclinic): array => [
                    'id' => $polyclinic->id,
                    'code' => ($polyclinic->kode === null || $polyclinic->kode === '') ? null : $polyclinic->kode,
                    'name' => $polyclinic->nama,
                    'is_active' => $polyclinic->status === ActiveFlag::Active,
                ],
            )->values()->all()),
            'report_groups' => $this->whenLoaded('reportGroups', fn (): array => $this->reportGroups->map(
                static fn (ReportGroup $group): array => [
                    'id' => $group->id,
                    'name' => (string) ($group->nama ?? ''),
                    'description' => ($group->deskripsi === null || $group->deskripsi === '') ? null : $group->deskripsi,
                    'type' => $group->type ?? $group->tipe,
                    'is_active' => $group->status === ActiveFlag::Active,
                ],
            )->values()->all()),
            'tariffs' => $this->whenLoaded('tariffComponents', fn (): array => $this->formatTariffs()),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function formatTariffs(): array
    {
        /** @var array<int, array<string, mixed>> $grouped */
        $grouped = [];

        foreach ($this->tariffComponents as $pivot) {
            /** @var MedicalProcedureTariffComponent $pivot */
            $ttc = $pivot->tariffTypeComponent;
            if ($ttc === null || $ttc->id_jenis_tarif === null) {
                continue;
            }

            $tariffTypeId = (int) $ttc->id_jenis_tarif;

            if (! isset($grouped[$tariffTypeId])) {
                $tt = $ttc->tariffType;
                $grouped[$tariffTypeId] = [
                    'id' => $tariffTypeId,
                    'tariff_type_id' => $tariffTypeId,
                    'total_amount' => 0,
                    'tariff_type' => $tt !== null ? [
                        'id' => $tt->id,
                        'code' => ($tt->kode === null || $tt->kode === '') ? null : $tt->kode,
                        'name' => $tt->nama,
                    ] : null,
                    'components' => [],
                ];
            }

            $amount = (int) ($pivot->harga ?? 0);
            $grouped[$tariffTypeId]['total_amount'] += $amount;
            $grouped[$tariffTypeId]['components'][] = [
                'id' => $pivot->id,
                'tariff_component_id' => (int) ($ttc->id_komponen ?? 0),
                'percentage_snapshot' => (float) ($ttc->persen ?? 0),
                'amount' => $amount,
                'tariff_component' => $ttc->component !== null ? [
                    'id' => $ttc->component->id,
                    'code' => ($ttc->component->kode === null || $ttc->component->kode === '') ? null : $ttc->component->kode,
                    'name' => $ttc->component->nama,
                ] : null,
            ];
        }

        if ($grouped === [] && $this->relationLoaded('primaryTariffType') && $this->primaryTariffType !== null) {
            $tt = $this->primaryTariffType;

            return [[
                'id' => $tt->id,
                'tariff_type_id' => $tt->id,
                'total_amount' => (int) ($this->harga ?? 0),
                'tariff_type' => [
                    'id' => $tt->id,
                    'code' => ($tt->kode === null || $tt->kode === '') ? null : $tt->kode,
                    'name' => $tt->nama,
                ],
                'components' => [],
            ]];
        }

        return array_values($grouped);
    }
}
