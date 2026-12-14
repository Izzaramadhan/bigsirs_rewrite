<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateExaminationStatus
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, string $targetServiceStatus): Visit
    {
        return DB::transaction(function () use ($visitId, $targetServiceStatus): Visit {
            $visit = $this->finder->findOrFail($visitId, ['admission'], lock: true);

            $currentStatus = strtolower((string) ($visit->status_dilayani ?? 'tidak'));
            $pharmacyLocked = strtolower((string) ($visit->cek_farmasi ?? 'tidak')) === 'ya';
            $billingLocked = strtolower((string) ($visit->cek_billing ?? 'tidak')) === 'ya';

            if ($pharmacyLocked || $billingLocked) {
                throw ValidationException::withMessages([
                    'status' => ['Status kunjungan tidak dapat diubah karena sudah diproses farmasi atau billing.'],
                ]);
            }

            if ($currentStatus === 'ya' && $targetServiceStatus !== 'Ya') {
                throw ValidationException::withMessages([
                    'status' => ['Pemeriksaan yang sudah selesai tidak dapat dikembalikan ke status sebelumnya.'],
                ]);
            }

            if ($currentStatus === 'proses' && $targetServiceStatus === 'Tidak') {
                throw ValidationException::withMessages([
                    'status' => ['Pemeriksaan yang sedang berlangsung tidak dapat dikembalikan ke Menunggu.'],
                ]);
            }

            $now = now('Asia/Jakarta');

            if ($targetServiceStatus === 'Ya') {
                $this->finder->assertReadyToComplete($visit);
            }

            $visit->status_dilayani = $targetServiceStatus;
            if ($targetServiceStatus === 'Proses' && ($visit->waktu_mulai_periksa === null || $currentStatus === 'tidak')) {
                $visit->waktu_mulai_periksa = $now;
            } elseif ($targetServiceStatus === 'Ya') {
                if ($visit->waktu_mulai_periksa === null) {
                    $visit->waktu_mulai_periksa = $now;
                }
                if ($visit->waktu_selesai_periksa === null) {
                    $visit->waktu_selesai_periksa = $now;
                }
            }
            $visit->save();

            if (in_array($targetServiceStatus, ['Proses', 'Ya'], true)) {
                $queue = Queue::query()
                    ->where('id_visit', $visit->id)
                    ->where('status', ActiveFlag::Active)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($queue instanceof Queue) {
                    $queue->dilayani = '1';
                    $queue->status_panggil = '1';
                    $queue->save();
                }
            }

            return $visit->fresh(VisitFinder::listRelations()) ?? $visit;
        });
    }
}
