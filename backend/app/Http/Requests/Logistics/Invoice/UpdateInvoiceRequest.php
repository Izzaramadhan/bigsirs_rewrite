<?php

namespace App\Http\Requests\Logistics\Invoice;

use App\Models\Logistics\Invoice;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

final class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    protected function invoiceNumberUniqueRule(): Unique
    {
        $invoice = $this->route('invoice');
        $invoiceId = $invoice instanceof Invoice ? $invoice->id : (int) $invoice;

        return Rule::unique('lgs_faktur', 'nomor')->ignore($invoiceId);
    }
}
