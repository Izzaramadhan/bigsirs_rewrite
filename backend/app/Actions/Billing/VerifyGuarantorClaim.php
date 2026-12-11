<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingVisitState;
use App\Models\User;

/**
 * Mencatat status verifikasi berkas & penjamin pasien secara terpisah dari konfirmasi komponen tagihan.
 */
final class VerifyGuarantorClaim
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function handle(int $visitId, array $payload, User $actor): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_WRITE);

        $this->support->transaction(function () use ($visitId, $payload, $actor): void {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            $now = now('Asia/Jakarta');
            $headerResolution = $this->support->resolveVisitBillingHeaders($visit);
            if ($headerResolution['needs_reconciliation']) {
                throw new BusinessRuleException(
                    $headerResolution['reconciliation_reason'] ?? 'Header billing lama memerlukan rekonsiliasi sebelum verifikasi penjamin.',
                );
            }

            /** @var Billing|null $billing */
            $billing = $headerResolution['billings']->first();
            $state = $this->support->findOrCreateVisitState($visit, $billing, $now);

            if ($state->bill_status === BillingVisitState::STATUS_CANCELLED) {
                throw new BusinessRuleException('Tagihan yang sudah dibatalkan tidak dapat diverifikasi penjamin.');
            }

            $targetClaimStatus = (string) $payload['claim_status'];
            $notes = trim((string) ($payload['notes'] ?? ''));

            if ($targetClaimStatus === BillingVisitState::CLAIM_REJECTED && $notes === '') {
                throw new BusinessRuleException('Penolakan klaim penjamin wajib menyertakan alasan pada catatan.');
            }

            $before = [
                'guarantor_claim_status' => $state->guarantor_claim_status,
                'guarantor_notes' => $state->guarantor_notes,
            ];

            $state->guarantor_claim_status = $targetClaimStatus;
            $state->guarantor_verified_at = $now;
            $state->guarantor_verified_by = $actor->id;
            $state->guarantor_notes = $notes !== '' ? $notes : null;
            $state->updated_at = $now;
            $state->save();

            if ($billing instanceof Billing) {
                $this->support->recalculateAndSyncBalances($billing, $visit, $now);
            }

            $this->support->audit(
                visitId: $visit->id,
                billingId: $billing?->id,
                entityType: 'claim',
                entityId: $state->id,
                action: 'verify_claim',
                reason: $notes !== '' ? $notes : "Status verifikasi penjamin diubah menjadi {$targetClaimStatus}.",
                before: $before,
                after: [
                    'guarantor_claim_status' => $targetClaimStatus,
                    'guarantor_notes' => $state->guarantor_notes,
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
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
