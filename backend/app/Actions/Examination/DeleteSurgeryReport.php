<?php

namespace App\Actions\Examination;

use App\Models\Examination\SurgeryReport;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeleteSurgeryReport
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $reportId): void
    {
        DB::transaction(function () use ($visitId, $reportId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $report = SurgeryReport::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->find($reportId);

            if (! $report instanceof SurgeryReport) {
                throw (new ModelNotFoundException)->setModel(SurgeryReport::class, [$reportId]);
            }

            $report->status = 0;
            $report->save();
            $report->delete();
        });
    }
}
