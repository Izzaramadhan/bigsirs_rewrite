<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingVisitState;
use App\Models\User;

/**
 * Menautkan header `trx_billing` lama yang tidak memiliki `id_visit` pada admisi multikunjungan
 * atau merekonsiliasi pengecualian pembatalan lama yang ambigu sebelum tagihan dapat diproses.
 */
final class ReconcileLegacyBilling
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /**
     * @param  list<int>  $restoreLinkIds
     * @return array<string, mixed>
     */
    public function handle(
        int $visitId,
        ?int $billingId,
        ?string $resolution,
        array $restoreLinkIds,
        string $reason,
        User $actor,
    ): array {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $mode = $billingId !== null ? 'header' : 'cancellation';

        $this->support->transaction(function () use ($visitId, $billingId, $resolution, $restoreLinkIds, $reason): void {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            $now = now('Asia/Jakarta');

            if ($billingId !== null) {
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

                $this->support->findOrCreateVisitState($visit, $billing, $now);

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

                return;
            }

            $visitState = BillingVisitState::query()
                ->where('id_visit', $visit->id)
                ->lockForUpdate()
                ->first();

            if (! $this->support->hasAmbiguousLegacyCancellationExclusions($visit, $visitState)) {
                throw new BusinessRuleException('Kunjungan ini tidak memiliki pengecualian pembatalan tagihan lama yang memerlukan rekonsiliasi.');
            }

            $ambiguousLinks = $this->support->ambiguousLegacyCancellationLinksQuery($visit)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $ambiguousIds = $ambiguousLinks->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $targetRestoreIds = match ($resolution) {
                'restore_all' => $ambiguousIds,
                'keep_excluded' => [],
                'restore' => array_values(array_unique(array_filter(
                    array_map(static fn (mixed $id): int => (int) $id, $restoreLinkIds),
                    static fn (int $id): bool => $id > 0,
                ))),
                default => throw new BusinessRuleException('Pilihan rekonsiliasi pembatalan lama tidak valid.'),
            };

            if ($resolution === 'restore' && $targetRestoreIds === []) {
                throw new BusinessRuleException('Pilih minimal satu komponen yang akan dipulihkan.');
            }

            foreach ($targetRestoreIds as $restoreId) {
                if (! in_array($restoreId, $ambiguousIds, true)) {
                    throw new BusinessRuleException("Komponen rekonsiliasi #{$restoreId} bukan bagian dari daftar pengecualian ambigu kunjungan ini.");
                }
            }

            $keptExcludedIds = array_values(array_diff($ambiguousIds, $targetRestoreIds));
            $trimmedReason = trim($reason);

            if ($targetRestoreIds !== []) {
                BillingItemLink::query()
                    ->whereIn('id', $targetRestoreIds)
                    ->delete();
            }

            if ($keptExcludedIds !== []) {
                BillingItemLink::query()
                    ->whereIn('id', $keptExcludedIds)
                    ->update([
                        'exclusion_scope' => BillingItemLink::EXCLUSION_ITEM,
                        'charge_reason' => $trimmedReason,
                        'updated_at' => $now,
                    ]);
            }

            $this->support->audit(
                visitId: $visit->id,
                billingId: $visitState?->id_billing,
                entityType: 'reconciliation',
                entityId: $visit->id,
                action: 'reconcile_legacy_cancellation',
                reason: $trimmedReason,
                before: [
                    'ambiguous_link_ids' => $ambiguousIds,
                    'bill_status' => $visitState?->bill_status,
                ],
                after: [
                    'resolution' => $resolution,
                    'restored_link_ids' => $targetRestoreIds,
                    'kept_excluded_link_ids' => $keptExcludedIds,
                ],
            );
        });

        $freshVisit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        return [
            'mode' => $mode,
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
