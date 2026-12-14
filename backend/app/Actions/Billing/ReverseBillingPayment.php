<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingAuthorizer;
use App\Actions\Billing\Support\BillingSupport;
use App\Exceptions\BusinessRuleException;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingDetailDiscount;
use App\Models\Billing\BillingPayment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Membalikkan (reversal) transaksi pembayaran yang sudah tersimpan dengan alasan wajib
 * dan izin peran yang sesuai tanpa menghapus riwayat pembayaran sebelumnya.
 */
final class ReverseBillingPayment
{
    public function __construct(
        private readonly BillingSupport $support,
        private readonly BillingAuthorizer $authorizer,
        private readonly BillingReconciler $reconciler,
    ) {}

    /** @return array<string, mixed> */
    public function handle(int $visitId, int $paymentId, string $reason, User $actor, ?string $idempotencyKey = null): array
    {
        $this->authorizer->authorize($actor, BillingAuthorizer::OP_REVERSE_PAYMENT);

        $outcome = $this->support->transaction(function () use ($visitId, $paymentId, $reason, $actor, $idempotencyKey): array {
            $visit = $this->support->findVisitOrFail(
                visitId: $visitId,
                with: BillingSupport::relations(),
                lock: true,
                outpatientOnly: true,
            );

            return $this->support->runIdempotent(
                visitId: $visit->id,
                scope: 'reverse_payment',
                idempotencyKey: $idempotencyKey,
                payload: ['payment_id' => $paymentId, 'reason' => $reason],
                callback: function () use ($visit, $paymentId, $reason, $actor): array {
                    $now = now('Asia/Jakarta');

                    $payment = BillingPayment::query()
                        ->whereKey($paymentId)
                        ->where('id_visit', $visit->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $payment instanceof BillingPayment) {
                        throw (new ModelNotFoundException)->setModel(BillingPayment::class, [$paymentId]);
                    }

                    if ($payment->status === BillingPayment::STATUS_REVERSED) {
                        throw new BusinessRuleException('Pembayaran ini sudah pernah dibalikkan sebelumnya.');
                    }

                    if ($payment->isOpeningBalance()) {
                        throw new BusinessRuleException('Catatan saldo awal historis tidak dapat dibalikkan.');
                    }

                    if ((int) $payment->id_user > 0 && (int) $payment->id_user === (int) $actor->id) {
                        throw new AuthorizationException('Pemisahan kewenangan: kasir yang menerima pembayaran tidak dapat membalikkan transaksinya sendiri.');
                    }

                    $billing = Billing::query()
                        ->whereKey($payment->id_billing)
                        ->where('status', '1')
                        ->lockForUpdate()
                        ->first();

                    if (! $billing instanceof Billing) {
                        throw new BusinessRuleException('Header tagihan untuk pembayaran ini tidak aktif.');
                    }

                    $before = [
                        'payment_id' => $payment->id,
                        'receipt_number' => $payment->receipt_number,
                        'amount' => (int) $payment->amount,
                        'status_lunas' => $billing->status_lunas,
                        'paid_amount' => (int) ($billing->bayar ?? 0),
                    ];

                    $payment->status = BillingPayment::STATUS_REVERSED;
                    $payment->reversed_at = $now;
                    $payment->reversed_by = $actor->id;
                    $payment->reversal_reason = trim($reason);
                    $payment->updated_at = $now;
                    $payment->save();

                    if ($payment->id_discount_record !== null) {
                        $discRecord = BillingDetailDiscount::query()
                            ->whereKey($payment->id_discount_record)
                            ->lockForUpdate()
                            ->first();
                        if ($discRecord instanceof BillingDetailDiscount) {
                            $discRecord->status = '0';
                            $discRecord->deleted_at = $now;
                            $discRecord->save();
                        }
                    }

                    $this->support->recalculateAndSyncBalances($billing, $visit, $now);

                    $this->support->audit(
                        visitId: $visit->id,
                        billingId: $billing->id,
                        entityType: 'payment',
                        entityId: $payment->id,
                        action: 'reverse_payment',
                        reason: trim($reason),
                        before: $before,
                        after: [
                            'payment_status' => BillingPayment::STATUS_REVERSED,
                            'status_lunas' => $billing->fresh()?->status_lunas,
                            'paid_amount' => (int) ($billing->fresh() !== null ? ($billing->fresh()->bayar ?? 0) : 0),
                        ],
                    );

                    return ['payment_id' => $payment->id];
                },
            );
        });

        $freshVisit = $this->support->findVisitOrFail(
            visitId: $visitId,
            with: BillingSupport::relations(),
            lock: false,
            outpatientOnly: true,
        );

        return [
            'replayed' => $outcome['replayed'],
            'billing' => $this->reconciler->reconcile($freshVisit, includeItems: true, readOnlyContext: false),
        ];
    }
}
