<?php

namespace App\Actions\MasterData\TariffType;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\TariffComponent;
use App\Models\MasterData\TariffType;
use App\Models\MasterData\TariffTypeComponent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveTariffType
{
    public function __construct(private readonly TariffTypeReferences $references) {}

    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, array{id: int|null, tariff_component_id: int, percentage: float}>|null  $components
     */
    public function handle(array $columns, ?array $components = null, ?TariffType $tariffType = null): TariffType
    {
        return DB::transaction(function () use ($columns, $components, $tariffType): TariffType {
            $locked = $tariffType === null
                ? null
                : TariffType::query()->lockForUpdate()->findOrFail($tariffType->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = TariffType::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama jenis tarif sudah digunakan.']);
                }
            }

            if (array_key_exists('kode', $columns) && is_string($columns['kode']) && $columns['kode'] !== '') {
                $codeQuery = TariffType::query()->whereRaw('LOWER(kode) = LOWER(?)', [$columns['kode']]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode jenis tarif sudah digunakan.']);
                }
            }

            $record = $locked ?? new TariffType([
                'deskripsi' => '',
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            if ($components !== null) {
                $this->syncComponents($record, $components);
            }

            return $record->refresh()->load('components.component:id,kode,nama,status');
        }, 5);
    }

    /** @param array<int, array{id: int|null, tariff_component_id: int, percentage: float}> $components */
    private function syncComponents(TariffType $tariffType, array $components): void
    {
        $totalPercentage = array_sum(array_column($components, 'percentage'));
        if (abs($totalPercentage - 100) > 0.000001) {
            throw ValidationException::withMessages([
                'components_total' => 'Total persentase komponen harus 100%.',
            ]);
        }

        $existingPivots = TariffTypeComponent::query()
            ->where('id_jenis_tarif', $tariffType->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $existingComponentIds = $existingPivots
            ->pluck('id_komponen')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $componentIds = array_values(array_unique(array_column($components, 'tariff_component_id')));
        $masterComponents = TariffComponent::query()
            ->whereIn('id', $componentIds)
            ->lockForUpdate()
            ->get(['id', 'status'])
            ->keyBy('id');

        $seenPivotIds = [];
        foreach ($components as $index => $item) {
            if ($item['id'] !== null && ! $existingPivots->has($item['id'])) {
                throw ValidationException::withMessages([
                    "components.{$index}.id" => 'Data rincian komponen tidak ditemukan pada jenis tarif ini.',
                ]);
            }

            if ($item['id'] !== null) {
                if (in_array($item['id'], $seenPivotIds, true)) {
                    throw ValidationException::withMessages([
                        "components.{$index}.id" => 'ID rincian komponen tidak boleh duplikat.',
                    ]);
                }
                $seenPivotIds[] = $item['id'];
            }

            $master = $masterComponents->get($item['tariff_component_id']);
            $alreadyLinked = in_array($item['tariff_component_id'], $existingComponentIds, true);
            if ($master === null || ($master->status !== ActiveFlag::Active && ! $alreadyLinked)) {
                throw ValidationException::withMessages([
                    "components.{$index}.tariff_component_id" => 'Komponen yang dipilih tidak aktif atau tidak ditemukan.',
                ]);
            }
        }

        $removedPivots = $existingPivots->filter(
            static fn (TariffTypeComponent $pivot): bool => ! in_array($pivot->id, $seenPivotIds, true),
        );
        $removedIds = $removedPivots->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
        if ($this->references->pivotsInUse($removedIds)) {
            throw new BusinessRuleException('Komponen yang dihapus masih digunakan pada rincian tarif tindakan.');
        }

        $reassignedIds = [];
        foreach ($components as $item) {
            if ($item['id'] === null) {
                continue;
            }

            /** @var TariffTypeComponent $pivot */
            $pivot = $existingPivots->get($item['id']);
            if ($pivot->id_komponen !== $item['tariff_component_id']) {
                $reassignedIds[] = $pivot->id;
            }
        }

        if ($this->references->pivotsInUse($reassignedIds)) {
            throw new BusinessRuleException('Komponen yang masih digunakan pada rincian tarif tindakan tidak dapat diganti.');
        }

        foreach ($removedPivots as $pivot) {
            $pivot->update(['status' => ActiveFlag::Inactive]);
            $pivot->delete();
        }

        foreach ($components as $item) {
            if ($item['id'] !== null) {
                /** @var TariffTypeComponent $pivot */
                $pivot = $existingPivots->get($item['id']);
                $pivot->update([
                    'id_komponen' => $item['tariff_component_id'],
                    'persen' => $item['percentage'],
                    'status' => ActiveFlag::Active,
                ]);
            } else {
                TariffTypeComponent::create([
                    'id_jenis_tarif' => $tariffType->id,
                    'id_komponen' => $item['tariff_component_id'],
                    'persen' => $item['percentage'],
                    'status' => ActiveFlag::Active,
                ]);
            }
        }
    }
}
