<?php

namespace App\Actions\Examination;

use App\Models\Examination\PatientIcd9;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeletePatientIcd9
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $recordId): void
    {
        DB::transaction(function () use ($visitId, $recordId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $record = PatientIcd9::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($recordId)
                ->lockForUpdate()
                ->first();

            if (! $record instanceof PatientIcd9) {
                throw (new ModelNotFoundException)->setModel(PatientIcd9::class, [$recordId]);
            }

            $record->status = 0;
            $record->save();
            $record->delete();
        });
    }
}
