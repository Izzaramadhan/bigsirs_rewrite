<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
                ->where('status', ActiveFlag::Active)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $queue instanceof Queue) {
                throw ValidationException::withMessages([
                    'queue' => ['Kunjungan ini tidak memiliki nomor antrean aktif untuk dipanggil.'],
                ]);
            }

            if ((string) $queue->status_panggil !== '1') {
                $queue->status_panggil = '1';
                $queue->save();
            }

            return $visit->fresh(VisitFinder::listRelations()) ?? $visit;
        });
    }
}
