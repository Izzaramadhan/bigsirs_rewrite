<?php

namespace App\Actions\MasterData\MedicalProcedure;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Icd9Cm;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ProcedureCategory;
use App\Models\MasterData\ReportGroup;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveMedicalProcedure
{
    public const RESOURCE_RELATIONS = [
        'category:id,kode,nama,status',
        'primaryTariffType:id,kode,nama,status',
        'icd9Cm:id,kode,nama,status',
        'polyclinics:id,kode,nama,jenis,status',
        'reportGroups:id,nama,deskripsi,tipe,type,status',
        'tariffComponents.tariffTypeComponent.tariffType:id,kode,nama,status',
        'tariffComponents.tariffTypeComponent.component:id,kode,nama,status',
    ];

    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, int>|null  $polyclinicIds
     * @param  array<int, int>|null  $reportGroupIds
     * @param  array<int, array{tariff_type_id: int, components: array<int, array{id: int|null, tariff_component_id: int, amount: int}>}>|null  $tariffs
     */
    public function handle(
        array $columns,
        ?int $procedureCategoryId = null,
        bool $hasIcd9CmId = false,
        ?int $icd9CmId = null,
        ?array $polyclinicIds = null,
        ?array $reportGroupIds = null,
        ?array $tariffs = null,
        ?MedicalProcedure $procedure = null,
    ): MedicalProcedure {
        return DB::transaction(function () use (
            $columns,
            $procedureCategoryId,
            $hasIcd9CmId,
            $icd9CmId,
            $polyclinicIds,
            $reportGroupIds,
            $tariffs,
            $procedure,
        ): MedicalProcedure {
            $locked = $procedure === null
                ? null
                : MedicalProcedure::query()->lockForUpdate()->findOrFail($procedure->id);

            $this->ensureUniqueFields($columns, $locked);

            if ($procedureCategoryId !== null) {
                $this->validateCategory($procedureCategoryId, $locked);
            }

            if ($hasIcd9CmId) {
                $columns['icd9_code'] = $this->resolveIcd9Code($icd9CmId, $locked);
            }

            $resolvedTariffs = null;
            $existingTariffPivots = new EloquentCollection;

            if ($tariffs !== null) {
                if ($locked !== null) {
                    $existingTariffPivots = MedicalProcedureTariffComponent::query()
                        ->where('id_tarif_tindakan', $locked->id)
                        ->with('tariffTypeComponent:id,id_jenis_tarif,id_komponen,persen,status')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');
                }

                $resolvedTariffs = $this->resolveTariffs($tariffs, $locked, $existingTariffPivots);
                $columns['id_jenis_tarif'] = $resolvedTariffs['primary_tariff_type_id'];
                $columns['harga'] = $resolvedTariffs['primary_total'];
            }

            $record = $locked ?? new MedicalProcedure([
                'status' => '1',
            ]);
            $record->fill($columns)->save();

            if ($resolvedTariffs !== null) {
                $this->syncTariffComponents($record, $resolvedTariffs['rows'], $existingTariffPivots);
            }

            if ($polyclinicIds !== null) {
                $this->syncPolyclinics($record, $polyclinicIds);
            }

            if ($reportGroupIds !== null) {
                $this->syncReportGroups($record, $reportGroupIds);
            }

            return $record->refresh()->load(self::RESOURCE_RELATIONS);
        }, 5);
    }

    /** @param array<string, mixed> $columns */
    private function ensureUniqueFields(array $columns, ?MedicalProcedure $locked): void
    {
        $name = $columns['nama'] ?? null;
        if (is_string($name) && $name !== '') {
            $nameQuery = MedicalProcedure::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
            if ($locked !== null) {
                $nameQuery->whereKeyNot($locked->id);
            }

            if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['name' => 'Nama tindakan sudah digunakan.']);
            }
        }

        if (array_key_exists('kode', $columns) && is_string($columns['kode']) && $columns['kode'] !== '') {
            $codeQuery = MedicalProcedure::query()->whereRaw('LOWER(kode) = LOWER(?)', [$columns['kode']]);
            if ($locked !== null) {
                $codeQuery->whereKeyNot($locked->id);
            }

            if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                throw ValidationException::withMessages(['code' => 'Kode tindakan sudah digunakan.']);
            }
        }
    }

    private function validateCategory(int $categoryId, ?MedicalProcedure $locked): void
    {
        $category = ProcedureCategory::query()->lockForUpdate()->find($categoryId);
        if ($category === null) {
            throw ValidationException::withMessages(['procedure_category_id' => 'Kategori tindakan tidak ditemukan.']);
        }

        $isChanged = $locked === null || $locked->id_kategori !== $category->id;
        if ($isChanged && $category->status !== 1) {
            throw ValidationException::withMessages(['procedure_category_id' => 'Kategori tindakan tidak aktif.']);
        }
    }

    private function resolveIcd9Code(?int $icd9CmId, ?MedicalProcedure $locked): ?string
    {
        if ($icd9CmId === null) {
            return null;
        }

        $icd9 = Icd9Cm::query()->lockForUpdate()->find($icd9CmId);
        if ($icd9 === null) {
            throw ValidationException::withMessages(['icd9_cm_id' => 'Kode ICD-9-CM tidak ditemukan.']);
        }

        $isChanged = $locked === null || $locked->icd9_code !== $icd9->kode;
        if ($isChanged && $icd9->status !== 1) {
            throw ValidationException::withMessages(['icd9_cm_id' => 'Kode ICD-9-CM tidak aktif.']);
        }

        return $icd9->kode;
    }

    /**
     * @param  array<int, array{tariff_type_id: int, components: array<int, array{id: int|null, tariff_component_id: int, amount: int}>}>  $tariffs
     * @param  EloquentCollection<int, MedicalProcedureTariffComponent>  $existingPivots
     * @return array{primary_tariff_type_id: int, primary_total: int, rows: array<int, array{id: int|null, tariff_type_component_id: int, amount: int}>}
     */
    private function resolveTariffs(
        array $tariffs,
        ?MedicalProcedure $locked,
        EloquentCollection $existingPivots,
    ): array {
        $tariffTypeIds = array_values(array_unique(array_column($tariffs, 'tariff_type_id')));
        $masterTypes = TariffType::query()
            ->with(['components' => fn ($query) => $query->orderBy('id')])
            ->whereIn('id', $tariffTypeIds)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $existingTypeIds = $existingPivots
            ->map(static fn (MedicalProcedureTariffComponent $pivot): ?int => $pivot->tariffTypeComponent?->id_jenis_tarif)
            ->filter()
            ->values()
            ->all();

        if ($locked !== null && $locked->id_jenis_tarif !== null) {
            $existingTypeIds[] = $locked->id_jenis_tarif;
        }
        $existingTypeIds = array_values(array_unique($existingTypeIds));

        $existingTtcIds = $existingPivots
            ->pluck('id_map_jenis_tarif_komponen')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $seenPivotIds = [];
        $rows = [];
        $primaryTariffTypeId = $tariffs[0]['tariff_type_id'];
        $primaryTotal = 0;

        foreach ($tariffs as $tIndex => $tariffData) {
            $ttId = $tariffData['tariff_type_id'];
            $tariffType = $masterTypes->get($ttId);

            if ($tariffType === null) {
                throw ValidationException::withMessages([
                    "tariffs.{$tIndex}.tariff_type_id" => 'Jenis tarif tidak ditemukan.',
                ]);
            }

            if (! in_array($ttId, $existingTypeIds, true) && $tariffType->status !== 1) {
                throw ValidationException::withMessages([
                    "tariffs.{$tIndex}.tariff_type_id" => 'Jenis tarif yang dipilih sudah tidak aktif.',
                ]);
            }

            $componentsByComponentId = $tariffType->components->keyBy('id_komponen');
            $tariffTotal = 0;

            foreach ($tariffData['components'] as $cIndex => $compData) {
                /** @var TariffTypeComponent|null $ttc */
                $ttc = $componentsByComponentId->get($compData['tariff_component_id']);

                if ($ttc === null) {
                    throw ValidationException::withMessages([
                        "tariffs.{$tIndex}.components.{$cIndex}.tariff_component_id" => 'Komponen tidak terdaftar pada jenis tarif ini.',
                    ]);
                }

                $isPreviouslySaved = in_array($ttc->id, $existingTtcIds, true);
                if (! $isPreviouslySaved && $ttc->status !== ActiveFlag::Active) {
                    throw ValidationException::withMessages([
                        "tariffs.{$tIndex}.components.{$cIndex}.tariff_component_id" => 'Komponen pada jenis tarif ini tidak aktif.',
                    ]);
                }

                if ($compData['id'] !== null) {
                    if (! $existingPivots->has($compData['id'])) {
                        throw ValidationException::withMessages([
                            "tariffs.{$tIndex}.components.{$cIndex}.id" => 'Data rincian komponen tarif tidak ditemukan pada tindakan ini.',
                        ]);
                    }

                    if (in_array($compData['id'], $seenPivotIds, true)) {
                        throw ValidationException::withMessages([
                            "tariffs.{$tIndex}.components.{$cIndex}.id" => 'ID rincian komponen tarif tidak boleh duplikat.',
                        ]);
                    }

                    $seenPivotIds[] = $compData['id'];
                }

                if ($tariffTotal + $compData['amount'] > 2147483647) {
                    throw ValidationException::withMessages([
                        "tariffs.{$tIndex}.components" => 'Total biaya tarif melebihi batas maksimum integer SIMRS.',
                    ]);
                }

                $tariffTotal += $compData['amount'];
                $rows[] = [
                    'id' => $compData['id'],
                    'tariff_type_component_id' => $ttc->id,
                    'amount' => $compData['amount'],
                ];
            }

            if ($tIndex === 0) {
                $primaryTotal = $tariffTotal;
            }
        }

        return [
            'primary_tariff_type_id' => $primaryTariffTypeId,
            'primary_total' => $primaryTotal,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, array{id: int|null, tariff_type_component_id: int, amount: int}>  $rows
     * @param  EloquentCollection<int, MedicalProcedureTariffComponent>  $existingPivots
     */
    private function syncTariffComponents(
        MedicalProcedure $procedure,
        array $rows,
        EloquentCollection $existingPivots,
    ): void {
        $existingByTtcId = $existingPivots->keyBy('id_map_jenis_tarif_komponen');
        $keptIds = [];
        $pendingCreates = [];

        foreach ($rows as $row) {
            if ($row['id'] !== null) {
                $target = $existingPivots->get($row['id']);
                if ($target !== null) {
                    $target->update([
                        'id_map_jenis_tarif_komponen' => $row['tariff_type_component_id'],
                        'harga' => $row['amount'],
                        'status' => ActiveFlag::Active,
                    ]);
                    $keptIds[] = $target->id;

                    continue;
                }
            }

            $pendingCreates[] = $row;
        }

        foreach ($pendingCreates as $row) {
            $candidate = $existingByTtcId->get($row['tariff_type_component_id']);
            if ($candidate !== null && ! in_array($candidate->id, $keptIds, true)) {
                $candidate->update([
                    'id_map_jenis_tarif_komponen' => $row['tariff_type_component_id'],
                    'harga' => $row['amount'],
                    'status' => ActiveFlag::Active,
                ]);
                $keptIds[] = $candidate->id;

                continue;
            }

            $created = MedicalProcedureTariffComponent::create([
                'id_tarif_tindakan' => $procedure->id,
                'id_map_jenis_tarif_komponen' => $row['tariff_type_component_id'],
                'harga' => $row['amount'],
                'status' => ActiveFlag::Active,
            ]);
            $keptIds[] = $created->id;
        }

        foreach ($existingPivots as $pivot) {
            if (! in_array($pivot->id, $keptIds, true)) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }
    }

    /** @param array<int, int> $polyclinicIds */
    private function syncPolyclinics(MedicalProcedure $procedure, array $polyclinicIds): void
    {
        $existingPivots = MedicalProcedurePolyclinic::query()
            ->where('id_ref_tarif_tindakan', $procedure->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id_poliklinik');

        if ($polyclinicIds !== []) {
            if ($procedure->id > 32767) {
                throw new BusinessRuleException('ID tindakan melebihi batas kapasitas pemetaan poliklinik SIMRS.');
            }

            $masters = Polyclinic::query()
                ->whereIn('id', $polyclinicIds)
                ->lockForUpdate()
                ->get(['id', 'status'])
                ->keyBy('id');

            foreach ($polyclinicIds as $index => $polyclinicId) {
                $polyclinic = $masters->get($polyclinicId);
                $isExisting = $existingPivots->has($polyclinicId);

                if ($polyclinic === null || (! $isExisting && $polyclinic->status !== ActiveFlag::Active)) {
                    throw ValidationException::withMessages([
                        "polyclinics.{$index}" => 'Poliklinik tidak ditemukan atau tidak aktif.',
                    ]);
                }
            }
        }

        foreach ($existingPivots as $polyclinicId => $pivot) {
            if (in_array((int) $polyclinicId, $polyclinicIds, true)) {
                $pivot->update(['status' => ActiveFlag::Active]);
            } else {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }

        foreach ($polyclinicIds as $polyclinicId) {
            if (! $existingPivots->has($polyclinicId)) {
                MedicalProcedurePolyclinic::create([
                    'id_ref_tarif_tindakan' => $procedure->id,
                    'id_poliklinik' => $polyclinicId,
                    'status' => ActiveFlag::Active,
                ]);
            }
        }
    }

    /** @param array<int, int> $reportGroupIds */
    private function syncReportGroups(MedicalProcedure $procedure, array $reportGroupIds): void
    {
        $existingPivots = MedicalProcedureReportGroup::query()
            ->where('id_ref_tarif_tindakan', $procedure->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id_kelompok_laporan');

        if ($reportGroupIds !== []) {
            if ($procedure->id > 32767) {
                throw new BusinessRuleException('ID tindakan melebihi batas kapasitas pemetaan kelompok laporan SIMRS.');
            }

            $masters = ReportGroup::query()
                ->whereIn('id', $reportGroupIds)
                ->lockForUpdate()
                ->get(['id', 'status'])
                ->keyBy('id');

            foreach ($reportGroupIds as $index => $reportGroupId) {
                $group = $masters->get($reportGroupId);
                $isExisting = $existingPivots->has($reportGroupId);

                if ($group === null || (! $isExisting && $group->status !== ActiveFlag::Active)) {
                    throw ValidationException::withMessages([
                        "report_groups.{$index}" => 'Kelompok laporan tidak ditemukan atau tidak aktif.',
                    ]);
                }
            }
        }

        foreach ($existingPivots as $reportGroupId => $pivot) {
            if (in_array((int) $reportGroupId, $reportGroupIds, true)) {
                $pivot->update(['status' => ActiveFlag::Active]);
            } else {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }
        }

        foreach ($reportGroupIds as $reportGroupId) {
            if (! $existingPivots->has($reportGroupId)) {
                MedicalProcedureReportGroup::create([
                    'id_ref_tarif_tindakan' => $procedure->id,
                    'id_kelompok_laporan' => $reportGroupId,
                    'status' => ActiveFlag::Active,
                ]);
            }
        }
    }
}
