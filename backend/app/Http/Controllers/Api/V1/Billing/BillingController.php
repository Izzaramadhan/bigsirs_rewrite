<?php

namespace App\Http\Controllers\Api\V1\Billing;

use App\Actions\Billing\AddBillingCharge;
use App\Actions\Billing\CancelBilling;
use App\Actions\Billing\CancelBillingItem;
use App\Actions\Billing\ConfirmBilling;
use App\Actions\Billing\ExportBillingsCsv;
use App\Actions\Billing\GenerateBilling;
use App\Actions\Billing\GetBillingDetail;
use App\Actions\Billing\GetBillingDocument;
use App\Actions\Billing\ListBillingHistory;
use App\Actions\Billing\ListBillings;
use App\Actions\Billing\ProcessBillingPayment;
use App\Actions\Billing\ReconcileLegacyBilling;
use App\Actions\Billing\ReopenBilling;
use App\Actions\Billing\ReverseBillingPayment;
use App\Actions\Billing\UpdateBillingDiscount;
use App\Actions\Billing\UpdateBillingItem;
use App\Actions\Billing\VerifyGuarantorClaim;
use App\Http\Requests\Billing\CancelBillingItemRequest;
use App\Http\Requests\Billing\CancelBillingRequest;
use App\Http\Requests\Billing\ConfirmBillingRequest;
use App\Http\Requests\Billing\GenerateBillingRequest;
use App\Http\Requests\Billing\ListBillingHistoryRequest;
use App\Http\Requests\Billing\ListBillingsRequest;
use App\Http\Requests\Billing\ReconcileLegacyBillingRequest;
use App\Http\Requests\Billing\ReopenBillingRequest;
use App\Http\Requests\Billing\ReverseBillingPaymentRequest;
use App\Http\Requests\Billing\StoreBillingChargeRequest;
use App\Http\Requests\Billing\StoreBillingPaymentRequest;
use App\Http\Requests\Billing\UpdateBillingDiscountRequest;
use App\Http\Requests\Billing\UpdateBillingItemRequest;
use App\Http\Requests\Billing\VerifyGuarantorClaimRequest;
use App\Http\Resources\Billing\BillingDetailResource;
use App\Http\Resources\Billing\BillingHistoryResource;
use App\Http\Resources\Billing\BillingResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BillingController
{
    public function index(ListBillingsRequest $request, ListBillings $list): AnonymousResourceCollection
    {
        return BillingResource::collection($list->handle($request))
            ->additional([
                'meta' => [
                    'read_only_mode' => false,
                    'payment_enabled' => true,
                ],
            ]);
    }

    public function export(ListBillingsRequest $request, ExportBillingsCsv $export): StreamedResponse
    {
        return $export->handle($request);
    }

    public function history(ListBillingHistoryRequest $request, ListBillingHistory $list): AnonymousResourceCollection
    {
        return BillingHistoryResource::collection($list->handle($request));
    }

    public function show(int $visit, GetBillingDetail $detail): BillingDetailResource
    {
        return BillingDetailResource::make($detail->handle($visit));
    }

    public function reconcileLegacy(
        ReconcileLegacyBillingRequest $request,
        int $visit,
        ReconcileLegacyBilling $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();
        $billingId = isset($validated['billing_id']) ? (int) $validated['billing_id'] : null;
        $resolution = isset($validated['resolution']) ? (string) $validated['resolution'] : null;
        $restoreLinkIds = array_values(array_map(
            static fn (mixed $id): int => (int) $id,
            (array) ($validated['restore_link_ids'] ?? []),
        ));

        $result = $action->handle(
            visitId: $visit,
            billingId: $billingId,
            resolution: $resolution,
            restoreLinkIds: $restoreLinkIds,
            reason: (string) $validated['reason'],
            actor: $actor,
        );

        $message = ($result['mode'] ?? 'header') === 'cancellation'
            ? 'Rekonsiliasi komponen pembatalan tagihan lama berhasil disimpan.'
            : 'Header billing lama berhasil ditautkan ke kunjungan.';

        return response()->json([
            'message' => $message,
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function generate(
        GenerateBillingRequest $request,
        int $visit,
        GenerateBilling $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $request->toPayload(), $actor);

        $message = $result['replayed']
            ? 'Permintaan pembentukan tagihan duplikat menggunakan hasil transaksi sebelumnya.'
            : 'Tagihan kunjungan berhasil dibentuk atau disinkronkan.';

        return response()->json([
            'message' => $message,
            'meta' => [
                'idempotent_replay' => $result['replayed'],
                'inserted_count' => $result['inserted_count'],
                'skipped_unpriced_count' => $result['skipped_unpriced_count'],
            ],
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function addCharge(
        StoreBillingChargeRequest $request,
        int $visit,
        AddBillingCharge $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $request->toPayload(), $actor);

        return response()->json([
            'message' => 'Komponen biaya tambahan berhasil ditambahkan ke tagihan.',
            'meta' => ['idempotent_replay' => $result['replayed']],
            'data' => BillingDetailResource::make($result['billing']),
        ], $result['replayed'] ? 200 : 201);
    }

    public function updateItem(
        UpdateBillingItemRequest $request,
        int $visit,
        int $detail,
        UpdateBillingItem $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $detail, $request->toPayload(), $actor);

        return response()->json([
            'message' => 'Komponen tagihan berhasil dikoreksi dan dicatat pada riwayat perubahan.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function cancelItem(
        CancelBillingItemRequest $request,
        int $visit,
        int $detail,
        CancelBillingItem $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $detail, (string) $request->validated('reason'), $actor);

        return response()->json([
            'message' => 'Komponen tagihan berhasil dibatalkan dan alasan telah dicatat.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function updateDiscount(
        UpdateBillingDiscountRequest $request,
        int $visit,
        UpdateBillingDiscount $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle(
            visitId: $visit,
            discount: $request->integer('discount'),
            reason: (string) $request->validated('reason'),
            actor: $actor,
        );

        return response()->json([
            'message' => 'Diskon tingkat tagihan berhasil diperbarui.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function confirm(
        ConfirmBillingRequest $request,
        int $visit,
        ConfirmBilling $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $request->toPayload(), $actor);

        return response()->json([
            'message' => 'Seluruh komponen tagihan berhasil dikonfirmasi.',
            'meta' => ['idempotent_replay' => $result['replayed']],
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function reopen(
        ReopenBillingRequest $request,
        int $visit,
        ReopenBilling $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, (string) $request->validated('reason'), $actor);

        return response()->json([
            'message' => 'Konfirmasi tagihan berhasil dibuka ulang untuk koreksi komponen.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function verifyClaim(
        VerifyGuarantorClaimRequest $request,
        int $visit,
        VerifyGuarantorClaim $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $request->toPayload(), $actor);

        return response()->json([
            'message' => 'Status verifikasi penjamin berhasil diperbarui.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function storePayment(
        StoreBillingPaymentRequest $request,
        int $visit,
        ProcessBillingPayment $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, $request->toPayload(), $actor);

        return response()->json([
            'message' => $result['replayed']
                ? 'Permintaan pembayaran duplikat menggunakan hasil transaksi yang sudah tersimpan.'
                : 'Pembayaran tagihan berhasil disimpan.',
            'meta' => [
                'idempotent_replay' => $result['replayed'],
                'payment_id' => $result['payment_id'],
            ],
            'data' => BillingDetailResource::make($result['billing']),
        ], $result['replayed'] ? 200 : 201);
    }

    public function reversePayment(
        ReverseBillingPaymentRequest $request,
        int $visit,
        int $payment,
        ReverseBillingPayment $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle(
            visitId: $visit,
            paymentId: $payment,
            reason: (string) $request->validated('reason'),
            actor: $actor,
            idempotencyKey: $request->validated('idempotency_key'),
        );

        return response()->json([
            'message' => 'Pembayaran berhasil dibalikkan tanpa menghapus riwayat transaksi.',
            'meta' => ['idempotent_replay' => $result['replayed']],
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function cancel(
        CancelBillingRequest $request,
        int $visit,
        CancelBilling $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();
        $result = $action->handle($visit, (string) $request->validated('reason'), $actor);

        return response()->json([
            'message' => 'Tagihan kunjungan berhasil dibatalkan.',
            'data' => BillingDetailResource::make($result['billing']),
        ]);
    }

    public function invoice(int $visit, GetBillingDocument $documents): JsonResponse
    {
        return response()->json([
            'data' => $documents->invoice($visit),
        ]);
    }

    public function receipt(int $visit, int $payment, GetBillingDocument $documents): JsonResponse
    {
        return response()->json([
            'data' => $documents->receipt($visit, $payment),
        ]);
    }
}
