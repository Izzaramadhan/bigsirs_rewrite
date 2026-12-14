<?php

namespace App\Http\Requests\Logistics\Invoice;

use App\Models\Logistics\Invoice;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

final class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    protected function shouldClearDueDateOnPaidStatus(): bool
    {
        return false;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->exists('due_date') && is_string($this->input('due_date'))) {
            $trimmed = trim($this->input('due_date'));
            $this->merge(['due_date' => $trimmed === '' ? null : $trimmed]);
        }
    }

    protected function invoiceNumberUniqueRule(): Unique
    {
        $invoice = $this->route('invoice');
        $invoiceId = $invoice instanceof Invoice ? $invoice->id : (int) $invoice;

        return Rule::unique('lgs_faktur', 'nomor')->ignore($invoiceId);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $dueDateRules = ['bail', 'nullable', 'date_format:Y-m-d'];
        if ($this->filled('invoice_date')) {
            $dueDateRules[] = 'after_or_equal:invoice_date';
        }

        $rules['status'] = ['bail', 'sometimes', 'nullable', 'string', Rule::in(['Lunas', 'Belum Lunas'])];
        $rules['due_date'] = $dueDateRules;

        return $rules;
    }
}
