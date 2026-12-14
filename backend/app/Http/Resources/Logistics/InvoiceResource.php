<?php

namespace App\Http\Resources\Logistics;

use App\Models\Logistics\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Invoice $invoice */
        $invoice = $this->resource;
        $isPaid = $invoice->isPaid();
        $isZeroTotal = abs(round((float) $invoice->total, 2)) < 0.005;

        $supplierLoaded = $invoice->relationLoaded('supplier');
        $supplier = $supplierLoaded ? $invoice->supplier : null;
        $itemsLoaded = $invoice->relationLoaded('items');
        $firstStockLog = $itemsLoaded ? $invoice->items->first()?->stockLog : null;

        $paidAmount = $invoice->jumlah_bayar !== null
            ? round((float) $invoice->jumlah_bayar, 2)
            : ($isPaid ? round((float) $invoice->total, 2) : 0.0);
        $remainingAmount = $isPaid ? 0.0 : max(0.0, round((float) $invoice->total - $paidAmount, 2));
        $overpaymentAmount = max(0.0, round($paidAmount - max(0.0, (float) $invoice->total), 2));

        return [
            'id' => $invoice->id,
            'invoice_number' => $invoice->nomor,
            'invoice_date' => $invoice->formattedInvoiceDate(),
            'due_date' => $isPaid ? null : $invoice->formattedDueDate(),
            'supplier_id' => $invoice->id_supplier,
            'supplier_name' => $supplierLoaded ? ($supplier !== null ? ($supplier->nama ?? ('Supplier #'.$invoice->id_supplier)) : ('Supplier #'.$invoice->id_supplier)) : null,
            'supplier_phone' => $supplier !== null && ($supplier->telp ?? '') !== '' ? $supplier->telp : null,
            'supplier_address' => $supplier !== null && ($supplier->alamat ?? '') !== '' ? $supplier->alamat : null,
            'warehouse_id' => $firstStockLog?->id_gudang,
            'warehouse_name' => $firstStockLog !== null && $firstStockLog->relationLoaded('warehouse')
                ? $firstStockLog->warehouse?->nama
                : null,
            'status' => $isPaid ? 'Lunas' : 'Belum Lunas',
            'tax_type' => ((float) ($invoice->ppn ?? 0)) > 0 ? 'ppn_11' : 'non_tax',
            'tax_rate' => ((float) ($invoice->ppn ?? 0)) > 0 ? 11.0 : 0.0,
            'subtotal_amount' => (float) $invoice->jumlah,
            'discount_amount' => (float) $invoice->diskon,
            'tax_amount' => (float) ($invoice->ppn ?? 0),
            'total_amount' => (float) $invoice->total,
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'overpayment_amount' => $overpaymentAmount,
            'paid_at' => $isPaid ? ($invoice->formattedPaidAt() ?? ($isZeroTotal ? $invoice->formattedInvoiceDate() : null)) : null,
            'notes' => ($invoice->keterangan === null || $invoice->keterangan === '') ? null : $invoice->keterangan,
            'items' => InvoiceDetailResource::collection($this->whenLoaded('items')),
            'created_at' => $invoice->created_at?->toIso8601String(),
            'updated_at' => $invoice->updated_at?->toIso8601String(),
        ];
    }
}
