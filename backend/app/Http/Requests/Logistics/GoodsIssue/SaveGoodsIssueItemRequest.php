<?php

namespace App\Http\Requests\Logistics\GoodsIssue;

use Illuminate\Foundation\Http\FormRequest;

final class SaveGoodsIssueItemRequest extends FormRequest
{
    // Kolom jumlah bertipe FLOAT di MySQL. Bilangan bulat hingga 2^24 tersimpan tepat.
    public const MAX_QUANTITY = 16777216;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
            'warehouse_stock_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'integer', 'min:1'],
            'warehouse_id' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['quantity' => 'jumlah', 'warehouse_stock_id' => 'batch stok', 'warehouse_id' => 'gudang'];
    }
}
