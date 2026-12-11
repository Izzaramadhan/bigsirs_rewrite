<?php

namespace App\Actions\Examination;

use App\Models\Examination\RadiologyOrder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $radId): void
    {
        DB::transaction(function () use ($visitId, $radId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $order = RadiologyOrder::query()
                ->with('details')
                ->where('id_visit', $visit->id)
                ->where('status', '1')
                ->whereKey($radId)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof RadiologyOrder) {
                throw (new ModelNotFoundException)->setModel(RadiologyOrder::class, [$radId]);
            }

            SaveRadiologyOrder::assertEditable($order, $visit->id);

            foreach ($order->details as $detail) {
                if ((string) $detail->status !== '1') {
                    continue;
                }
                $detail->status = '0';
                $detail->save();
                $detail->delete();
            }

            $order->status = '0';
            $order->save();
            $order->delete();
        });
    }
}
