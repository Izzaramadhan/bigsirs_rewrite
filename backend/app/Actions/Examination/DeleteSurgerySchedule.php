<?php

namespace App\Actions\Examination;

use App\Models\Examination\SurgerySchedule;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeleteSurgerySchedule
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $scheduleId): void
    {
        DB::transaction(function () use ($visitId, $scheduleId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $schedule = SurgerySchedule::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->find($scheduleId);

            if (! $schedule instanceof SurgerySchedule) {
                throw (new ModelNotFoundException)->setModel(SurgerySchedule::class, [$scheduleId]);
            }

            SaveSurgerySchedule::assertScheduleEditable($visit, $schedule);

            $schedule->status = 0;
            $schedule->save();
            $schedule->delete();
        });
    }
}
