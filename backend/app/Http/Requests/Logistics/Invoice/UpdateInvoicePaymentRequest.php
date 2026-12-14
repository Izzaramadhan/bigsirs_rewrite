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
        } elseif ($this->exists('due_date') && is_string($this->input('due_date'))) {
            $trimmedDue = trim($this->input('due_date'));
            $merge['due_date'] = $trimmedDue === '' ? null : $trimmedDue;
        }

        if ($this->exists('paid_at') && is_string($this->input('paid_at'))) {
            $trimmedPaid = trim($this->input('paid_at'));
            $merge['paid_at'] = $trimmedPaid === '' ? null : $trimmedPaid;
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

    /**
     * @return array{
     *     status: string,
     *     paid_amount: float|int|string,
     *     paid_at: string|null,
     *     due_date: string|null,
     *     due_date_provided: bool,
     *     notes: string|null,
     * }
     */
    public function toPaymentData(): array
    {
        $validated = $this->validated();

        return [
            'status' => (string) $validated['status'],
            'paid_amount' => $validated['paid_amount'],
            'paid_at' => isset($validated['paid_at']) ? (string) $validated['paid_at'] : null,
            'due_date' => isset($validated['due_date']) ? (string) $validated['due_date'] : null,
            'due_date_provided' => $this->exists('due_date'),
            'notes' => isset($validated['notes']) ? (string) $validated['notes'] : null,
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
