<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingSupport;

final class GetBillingDetail
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, bool $outpatientOnly = true, bool $readOnlyContext = false): array
    {
        $visit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: $outpatientOnly,
        );

        return $this->reconciler->reconcile(
            visit: $visit,
            includeItems: true,
            readOnlyContext: $readOnlyContext,
        );
    }
}
