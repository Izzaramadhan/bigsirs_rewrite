<?php

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

final class ReconcileLegacyBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'billing_id' => ['nullable', 'required_without:resolution', 'integer', 'min:1'],
            'resolution' => ['nullable', 'required_without:billing_id', 'string', 'in:restore,restore_all,keep_excluded'],
            'restore_link_ids' => ['nullable', 'array'],
            'restore_link_ids.*' => ['integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
