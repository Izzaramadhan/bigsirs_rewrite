<?php

namespace App\Http\Requests\Logistics\Invoice;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateInvoicePaymentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->exists('notes') && is_string($this->input('notes'))) {
            $trimmed = trim($this->input('notes'));
            $merge['notes'] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->input('status') === 'Lunas') {
            $merge['due_date'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['bail', 'required', 'string', Rule::in(['Lunas', 'Belum Lunas'])],
            'paid_amount' => ['bail', 'required', 'numeric', 'min:0', 'max:99999999999999'],
            'paid_at' => ['bail', 'nullable', 'required_if:status,Lunas', 'date_format:Y-m-d'],
            'due_date' => ['bail', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['bail', 'nullable', 'string', 'max:2000', $this->utf8Bmp()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => 'Status pembayaran wajib dipilih.',
            'status.in' => 'Status pembayaran harus Lunas atau Belum Lunas.',
            'paid_amount.required' => 'Jumlah pembayaran wajib diisi.',
            'paid_amount.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'paid_amount.min' => 'Jumlah pembayaran tidak boleh negatif.',
            'paid_at.required_if' => 'Tanggal pelunasan wajib diisi saat status Lunas.',
            'paid_at.date_format' => 'Tanggal pelunasan harus berformat YYYY-MM-DD.',
            'due_date.date_format' => 'Tanggal jatuh tempo harus berformat YYYY-MM-DD.',
        ];
    }

    private function utf8Bmp(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && preg_match('/[\x{10000}-\x{10FFFF}]/u', $value) === 1) {
                $fail('Kolom :attribute berisi karakter yang tidak didukung skema SIMRS.');
            }
        };
    }
}
