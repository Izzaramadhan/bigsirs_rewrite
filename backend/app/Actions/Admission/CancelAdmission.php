<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Models\Admission\Admission;
use App\Models\Admission\AdmissionAuditLog;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class CancelAdmission
{
    public function __construct(private readonly QueueNumberAllocator $allocator) {}

    public function handle(int $admissionId, ?string $reason = null): void
    {
        $trimmedReason = trim((string) ($reason ?? ''));
        if (mb_strlen($trimmedReason) < 3) {
            throw ValidationException::withMessages([
                'reason' => ['Alasan pembatalan admisi wajib diisi minimal 3 karakter (BR-12).'],
            ]);
        }

        $this->allocator->withLock(function () use ($admissionId, $trimmedReason): void {
            DB::transaction(function () use ($admissionId, $trimmedReason): void {
                $admission = Admission::query()
                    ->whereKey($admissionId)
                    ->lockForUpdate()
                    ->first();

                if (! $admission instanceof Admission) {
                    throw new NotFoundHttpException('Data admisi tidak ditemukan.');
                }

                $visits = Visit::query()
                    ->where('id_admisi', $admission->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($visits as $visit) {
                    if (! $visit->canCancel()) {
                        throw ValidationException::withMessages([
                            'admission' => ['Admisi tidak dapat dibatalkan karena pasien sudah dalam pelayanan atau memiliki transaksi farmasi/billing.'],
                        ]);
                    }
                }

                $admission->update([
                    'status' => ActiveFlag::Inactive,
                    'alasan_aps' => $trimmedReason,
                ]);
                $admission->delete();

                $firstVisit = $visits->first();
                AdmissionAuditLog::create([
                    'id_admisi' => $admission->id,
                    'id_visit' => $firstVisit instanceof Visit ? $firstVisit->id : 0,
                    'id_user' => Auth::id(),
                    'action' => 'cancel',
                    'reason' => $trimmedReason,
                    'changes' => [
                        'status' => ['from' => 'Aktif', 'to' => 'Batal'],
                    ],
                ]);

                foreach ($visits as $visit) {
                    $visit->update(['status' => 0]);
                    $visit->delete();
                }

                $queues = Queue::query()
                    ->where('id_admisi', $admission->id)
                    ->lockForUpdate()
                    ->get();

                foreach ($queues as $queue) {
                    $queue->update(['status' => ActiveFlag::Inactive]);
                    $queue->delete();
                }
            });
        });
    }
}
