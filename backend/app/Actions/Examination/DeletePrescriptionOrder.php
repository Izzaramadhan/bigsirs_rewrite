<?php

namespace App\Actions\Examination;

use App\Models\Examination\PrescriptionCompound;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\PrescriptionOrderItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeletePrescriptionOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $prescriptionId): void
    {
        DB::transaction(function () use ($visitId, $prescriptionId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $order = PrescriptionOrder::query()
                ->with('details')
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($prescriptionId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof PrescriptionOrder) {
                throw (new ModelNotFoundException)->setModel(PrescriptionOrder::class, [$prescriptionId]);
            }

            SavePrescriptionOrder::assertEditable($order);

            $compoundIds = [];
            foreach ($order->details as $detail) {
                if ($detail->id_racikan !== null) {
                    $compoundIds[] = (int) $detail->id_racikan;
                }
                if ((int) $detail->status !== 1) {
                    continue;
                }
                $detail->status = 0;
                $detail->save();
                $detail->delete();
            }

            foreach (array_unique($compoundIds) as $cid) {
                $stillUsed = PrescriptionOrderItem::query()
                    ->where('id_racikan', $cid)
                    ->where('status', 1)
                    ->exists();
                if (! $stillUsed) {
                    $compound = PrescriptionCompound::query()->whereKey($cid)->lockForUpdate()->first();
                    if ($compound instanceof PrescriptionCompound) {
                        $compound->status = 0;
                        $compound->save();
                        $compound->delete();
                    }
                }
            }

            $order->status = 0;
            $order->save();
            $order->delete();
        });
    }
}
