<?php

namespace App\Actions\Examination;

use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use Illuminate\Support\Facades\DB;

/**
 * Menandai antrean pasien telah dipanggil di server (AC-ANT-01).
 */
final class CallExaminationPatient
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId): Visit
    {
        return DB::transaction(function () use ($visitId): Visit {
            $visit = $this->finder->findOrFail($visitId, ['admission'], lock: true);

            $queue = Queue::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->first();

            if (! $queue instanceof Queue && (int) $visit->id_admisi > 0) {
                $queue = Queue::query()
                    ->where('id_admisi', $visit->id_admisi)
                    ->lockForUpdate()
                    ->first();
            }

            if ($queue instanceof Queue && (string) $queue->status_panggil !== '1') {
                $queue->status_panggil = '1';
                $queue->save();
            }

            return $visit->fresh(VisitFinder::listRelations()) ?? $visit;
        });
    }
}
