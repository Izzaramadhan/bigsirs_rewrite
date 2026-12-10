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
            'customer_id' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date_format' => 'Gunakan tanggal transaksi yang valid.',
            'customer_id.required' => 'Pilih pembeli dari referensi pegawai.',
            'customer_id.integer' => 'Referensi pembeli tidak valid.',
        ];
    }
}
