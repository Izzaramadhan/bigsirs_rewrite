<?php

namespace App\Actions\MasterData\ProcedurePackage;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedurePackage;
use App\Models\MasterData\ProcedurePackageItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveProcedurePackage
{
    public const LIST_RELATIONS = [
        'items.procedure:id,kode,nama,harga,satuan,id_kategori,id_jenis_tarif,status,created_at,updated_at',
    ];

    public const DETAIL_RELATIONS = [
        'items.procedure:id,kode,nama,harga,satuan,id_kategori,id_jenis_tarif,icd9_code,status,created_at,updated_at',
        'items.procedure.category:id,kode,nama,status',
        'items.procedure.primaryTariffType:id,kode,nama,status',
        'items.procedure.icd9Cm:id,kode,nama,status',
        'items.procedure.tariffComponents.tariffTypeComponent.tariffType:id,kode,nama,status',
        'items.procedure.tariffComponents.tariffTypeComponent.component:id,kode,nama,status',
    ];

    /**
     * @param  array<string, mixed>  $columns
     * @param  array<int, array{id: int|null, medical_procedure_id: int}>|null  $items
     */
    public function handle(
        array $columns,
        ?array $items = null,
        ?ProcedurePackage $package = null,
    ): ProcedurePackage {
        return DB::transaction(function () use ($columns, $items, $package): ProcedurePackage {
            $locked = $package === null
                ? null
                : ProcedurePackage::query()->lockForUpdate()->findOrFail($package->id);

            $name = $columns['nama'] ?? null;
            if (is_string($name) && $name !== '') {
                $nameQuery = ProcedurePackage::query()->whereRaw('LOWER(nama) = LOWER(?)', [$name]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama paket tindakan sudah digunakan.']);
                }
            }

            $record = $locked ?? new ProcedurePackage([
                'status' => ActiveFlag::Active,
            ]);
            $record->fill($columns)->save();

            if ($items !== null) {
                $this->syncItems($record, $items);
            }

            return $record->refresh()->load(self::DETAIL_RELATIONS);
        }, 5);
    }

    /** @param array<int, array{id: int|null, medical_procedure_id: int}> $items */
    private function syncItems(ProcedurePackage $package, array $items): void
    {
        if ($package->id > 32767) {
            throw new BusinessRuleException('ID paket tindakan melebihi batas kapasitas tipe data SIMRS.');
        }

        $existingPivots = ProcedurePackageItem::query()
            ->where('id_ref_paket_tindakan', $package->id)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        $existingProcedureIds = $existingPivots
            ->pluck('id_ref_tarif_tindakan')
            ->filter()
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $procedureIds = array_values(array_unique(array_column($items, 'medical_procedure_id')));
        $masterProcedures = MedicalProcedure::query()
            ->whereIn('id', $procedureIds)
            ->lockForUpdate()
            ->get(['id', 'status'])
            ->keyBy('id');

        $seenPivotIds = [];
        foreach ($items as $index => $item) {
            if ($item['id'] !== null && ! $existingPivots->has($item['id'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.id" => 'Item tindakan tidak ditemukan pada paket ini.',
                ]);
            }

            if ($item['id'] !== null) {
                if (in_array($item['id'], $seenPivotIds, true)) {
                    throw ValidationException::withMessages([
                        "items.{$index}.id" => 'ID item paket tindakan tidak boleh duplikat.',
                    ]);
                }

                $seenPivotIds[] = $item['id'];
            }

            $procId = $item['medical_procedure_id'];
            $procedure = $masterProcedures->get($procId);

            if ($procedure === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.medical_procedure_id" => 'Tindakan yang dipilih tidak ditemukan.',
                ]);
            }

            if (! in_array($procId, $existingProcedureIds, true) && $procedure->status !== '1') {
                throw ValidationException::withMessages([
                    "items.{$index}.medical_procedure_id" => 'Tindakan yang dipilih sudah dinonaktifkan.',
                ]);
            }
        }

        $existingByProcId = $existingPivots->keyBy('id_ref_tarif_tindakan');
        $keptIds = [];
        $pendingCreates = [];

        foreach ($items as $item) {
            if ($item['id'] !== null) {
                /** @var ProcedurePackageItem $target */
                $target = $existingPivots->get($item['id']);
                $target->update([
                    'id_ref_tarif_tindakan' => $item['medical_procedure_id'],
                    'status' => ActiveFlag::Active,
                ]);
                $keptIds[] = $target->id;

                continue;
            }

            $pendingCreates[] = $item;
        }

        foreach ($pendingCreates as $item) {
            $candidate = $existingByProcId->get($item['medical_procedure_id']);

            if ($candidate !== null && ! in_array($candidate->id, $keptIds, true)) {
                $candidate->update([
                    'id_ref_tarif_tindakan' => $item['medical_procedure_id'],
                    'status' => ActiveFlag::Active,
                ]);
                $keptIds[] = $candidate->id;

                continue;
            }

            $created = ProcedurePackageItem::create([
                'id_ref_paket_tindakan' => $package->id,
                'id_ref_tarif_tindakan' => $item['medical_procedure_id'],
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
}
