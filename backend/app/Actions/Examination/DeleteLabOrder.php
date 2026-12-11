<?php

namespace App\Actions\Examination;

use App\Models\Examination\LabOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeleteLabOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $labId): void
    {
        DB::transaction(function () use ($visitId, $labId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $order = LabOrder::query()
                ->with('details')
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey($labId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof LabOrder) {
                throw (new ModelNotFoundException)->setModel(LabOrder::class, [$labId]);
            }

            SaveLabOrder::assertEditable($order);

            foreach ($order->details as $detail) {
                if ((int) $detail->status !== 1) {
                    continue;
                }
                $detail->status = 0;
                $detail->save();
                $detail->delete();
            }

            $order->status = 0;
            $order->save();
            $order->delete();
        });
    }
}
