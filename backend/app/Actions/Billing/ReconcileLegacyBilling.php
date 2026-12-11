<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\User;

/**
 * Menautkan header `trx_billing` lama yang tidak memiliki `id_visit` pada admisi multikunjungan
 * secara eksplisit ke kunjungan pemiliknya sebelum tagihan dapat diproses.
 */
final class ReconcileLegacyBilling
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, int $billingId, string $reason, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $this->support->transaction(function () use ($visitId, $billingId, $reason): void {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            $billing = Billing::query()
                ->whereKey($billingId)
                ->where('id_admisi', $visit->id_admisi)
                ->whereNull('id_visit')
                ->where('status', '1')
                ->lockForUpdate()
                ->first();

            if (! $billing instanceof Billing) {
                throw new BusinessRuleException('Header billing lama tanpa id_visit tidak ditemukan pada admisi kunjungan ini.');
            }

            $billing->id_visit = $visit->id;
            $billing->save();

            BillingDetail::query()
                ->where('id_billing', $billing->id)
                ->whereNull('id_visit')
                ->where('status', 1)
                ->update(['id_visit' => $visit->id]);

            $this->support->findOrCreateVisitState($visit, $billing, now('Asia/Jakarta'));

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing->id,
                entityType: 'reconciliation',
                entityId: $billing->id,
                action: 'reconcile_legacy',
                reason: trim($reason),
                before: ['id_visit' => null, 'id_admisi' => $billing->id_admisi],
                after: ['id_visit' => $visit->id, 'id_admisi' => $billing->id_admisi],
            );
        });

        $freshVisit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        return [
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
