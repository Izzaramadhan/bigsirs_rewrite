<?php

namespace App\Http\Requests\Logistics\PosSale;

use Illuminate\Foundation\Http\FormRequest;

final class SavePosSaleRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'customer_name' => ['required', 'string', 'max:100', 'regex:/^[\x{0020}-\x{007E}\x{00A0}-\x{00FF}]+$/u'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date_format' => 'Gunakan tanggal transaksi yang valid.',
            'customer_name.required' => 'Nama pembeli wajib diisi.',
            'customer_name.max' => 'Nama pembeli maksimal 100 karakter.',
            'customer_name.regex' => 'Nama pembeli berisi karakter yang belum didukung oleh tabel SIMRS.',
        ];
    }

    /** @return array{tanggal: string, pembeli: string} */
    public function toColumns(): array
    {
        return [
            'tanggal' => (string) $this->validated('transaction_date'),
            'pembeli' => (string) $this->validated('customer_name'),
        ];
    }
}
