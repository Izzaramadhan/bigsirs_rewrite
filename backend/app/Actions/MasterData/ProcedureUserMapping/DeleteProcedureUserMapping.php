<?php

namespace App\Actions\MasterData\ProcedureUserMapping;

use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedureUserMapping;
use Illuminate\Support\Facades\DB;

final class DeleteProcedureUserMapping
{
    public function handle(MedicalProcedure $procedure): void
    {
        DB::transaction(function () use ($procedure): void {
            $locked = MedicalProcedure::query()->lockForUpdate()->findOrFail($procedure->id);

            $pivots = ProcedureUserMapping::query()
                ->where('id_ref_tindakan', $locked->id)
                ->lockForUpdate()
                ->get();

            if ($pivots->isEmpty()) {
                abort(404);
            }

            foreach ($pivots as $pivot) {
                $pivot->update(['status' => 0]);
                $pivot->delete();
            }
        }, 5);
    }
}
