<?php

namespace App\Http\Requests\Logistics\PosSale;

use Illuminate\Foundation\Http\FormRequest;

final class SavePosSaleItemRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'warehouse_stock_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'warehouse_stock_id.required' => 'Pilih lot stok dari gudang.',
            'quantity.required' => 'Jumlah sediaan wajib diisi.',
            'quantity.integer' => 'Jumlah sediaan harus berupa bilangan bulat.',
            'quantity.min' => 'Jumlah sediaan minimal 1.',
        ];
    }
}
