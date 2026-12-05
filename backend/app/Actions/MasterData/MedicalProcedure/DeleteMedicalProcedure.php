<?php

namespace App\Actions\MasterData\MedicalProcedure;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\MedicalProcedurePolyclinic;
use App\Models\MasterData\MedicalProcedureReportGroup;
use App\Models\MasterData\MedicalProcedureTariffComponent;
use Illuminate\Support\Facades\DB;

final class DeleteMedicalProcedure
{
    public function __construct(private readonly MedicalProcedureReferences $references) {}

    public function handle(MedicalProcedure $procedure): void
    {
        DB::transaction(function () use ($procedure): void {
            $locked = MedicalProcedure::query()->lockForUpdate()->findOrFail($procedure->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Tindakan masih digunakan oleh paket, pemetaan user, atau transaksi pelayanan. Gunakan fitur nonaktifkan status.');
            }

            $tariffPivots = MedicalProcedureTariffComponent::query()
                ->where('id_tarif_tindakan', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($tariffPivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $polyclinicPivots = MedicalProcedurePolyclinic::query()
                ->where('id_ref_tarif_tindakan', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($polyclinicPivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $reportGroupPivots = MedicalProcedureReportGroup::query()
                ->where('id_ref_tarif_tindakan', $locked->id)
                ->lockForUpdate()
                ->get();

            foreach ($reportGroupPivots as $pivot) {
                $pivot->update(['status' => ActiveFlag::Inactive]);
                $pivot->delete();
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
