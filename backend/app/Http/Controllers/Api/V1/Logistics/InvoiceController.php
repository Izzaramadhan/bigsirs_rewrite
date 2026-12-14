<?php

namespace App\Http\Controllers\Api\V1\Logistics;

use App\Actions\Logistics\Invoice\ExportInvoicesCsv;
use App\Actions\Logistics\Invoice\GetInvoiceSummary;
use App\Actions\Logistics\Invoice\SaveInvoice;
use App\Http\Requests\Logistics\Invoice\ListInvoicesRequest;
use App\Http\Requests\Logistics\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Logistics\Invoice\UpdateInvoicePaymentRequest;
use App\Http\Requests\Logistics\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\Logistics\InvoiceResource;
use App\Models\Logistics\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InvoiceController
{
    public function index(ListInvoicesRequest $request): AnonymousResourceCollection
    {
        return InvoiceResource::collection(
            $request->paginate(Invoice::query()->with(SaveInvoice::LIST_RELATIONS))
        );
    }

    public function summary(ListInvoicesRequest $request, GetInvoiceSummary $getSummary): JsonResponse
    {
        return response()->json([
            'data' => $getSummary->handle($request),
        ]);
    }

    public function show(Invoice $invoice): InvoiceResource
    {
        return InvoiceResource::make($invoice->load(SaveInvoice::DETAIL_RELATIONS));
    }

    public function store(StoreInvoiceRequest $request, SaveInvoice $save): JsonResponse
    {
        $invoice = $save->handle($request->toColumns(), $request->itemInputs());

        return InvoiceResource::make($invoice)->response()->setStatusCode(201);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice, SaveInvoice $save): InvoiceResource
    {
        return InvoiceResource::make($save->update($invoice->id, $request->toColumns(), $request->itemInputs()));
    }

    public function updatePayment(UpdateInvoicePaymentRequest $request, Invoice $invoice, SaveInvoice $save): InvoiceResource
    {
        /** @var array{status: string, paid_amount: float|int|string, paid_at?: string|null, due_date?: string|null, notes?: string|null} $validated */
        $validated = $request->validated();

        return InvoiceResource::make($save->updatePayment($invoice->id, $validated));
    }

    public function destroy(Invoice $invoice, SaveInvoice $save): Response
    {
        $save->delete($invoice->id);

        return response()->noContent();
    }

    public function export(ListInvoicesRequest $request, ExportInvoicesCsv $export): StreamedResponse
    {
        return $export->handle($request);
    }
}
