<?php

namespace App\Actions\Billing;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class GetBillingDetail
{
    public function __construct(private readonly BillingReconciler $reconciler) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId): array
    {
        $visit = Visit::query()
            ->whereKey($visitId)
            ->where('status', 1)
            ->where('id_admisi', '>', 0)
            ->whereHas('admission', static function (Builder $admissionQuery): void {
                $admissionQuery->where('status', ActiveFlag::Active->value);
            })
            ->with(BillingReconciler::relations())
            ->first();

        if (! $visit instanceof Visit || $visit->admission === null) {
            throw (new ModelNotFoundException)->setModel(Visit::class, [$visitId]);
        }

        return $this->reconciler->reconcile($visit, includeItems: true);
    }
}
