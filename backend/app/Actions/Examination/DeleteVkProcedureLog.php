<?php

namespace App\Actions\Examination;

use App\Models\Examination\VkProcedureLog;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class DeleteVkProcedureLog
{
    public function __construct(private readonly VisitFinder $finder) {}

    public function handle(int $visitId, int $vkLogId): void
    {
        DB::transaction(function () use ($visitId, $vkLogId): void {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $log = VkProcedureLog::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->find($vkLogId);

            if (! $log instanceof VkProcedureLog) {
                throw (new ModelNotFoundException)->setModel(VkProcedureLog::class, [$vkLogId]);
            }

            $log->status = 0;
            $log->save();
            $log->delete();
        });
    }
}
