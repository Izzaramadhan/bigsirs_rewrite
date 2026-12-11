<?php

namespace App\Actions\Examination;

use App\Enums\DeletedMarker;
use App\Models\Billing\BillingDetail;
use App\Models\Examination\ProcedureMedicalFee;
use App\Models\Examination\ProcedureOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeleteVisitProcedure
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $orderId): void
    {
        DB::transaction(function () use ($visitId, $orderId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $order = ProcedureOrder::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof ProcedureOrder) {
                throw (new ModelNotFoundException)->setModel(ProcedureOrder::class, [$orderId]);
            }

            $billed = BillingDetail::query()
                ->where('ref_id_trx_tindakan', $order->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();

            if ($billed) {
                throw ValidationException::withMessages([
                    'procedure_id' => ['Tindakan sudah tercatat pada rincian billing dan tidak dapat dibatalkan/dihapus.'],
                ]);
            }

            $vkLinked = DB::table('trx_tindakan_waktu_penatalasana_vk')
                ->where('id_trx_tindakan', $order->id)
                ->where('status', 1)
                ->where(static function ($q): void {
                    $q->whereNull('deleted_at')->orWhere('deleted_at', DeletedMarker::ZERO);
                })
                ->exists();

            if ($vkLinked) {
                throw ValidationException::withMessages([
                    'procedure_id' => ['Tindakan masih dirujuk pada catatan waktu penatalaksanaan VK.'],
                ]);
            }

            $fees = ProcedureMedicalFee::query()
                ->where('id_trx_tindakan', $order->id)
                ->where('status', 1)
                ->lockForUpdate()
                ->get();

            foreach ($fees as $fee) {
                $fee->status = 0;
                $fee->save();
                $fee->delete();
            }

            $order->status = 0;
            $order->save();
            $order->delete();
        });
    }
}
