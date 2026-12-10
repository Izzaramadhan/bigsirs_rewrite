<?php

namespace App\Http\Requests\Logistics\StockOpname;

use App\Models\Logistics\StockOpnameCount;
use Illuminate\Foundation\Http\FormRequest;

final class SaveStockOpnameCountRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $rules = [
            'system_quantity' => ['required', 'integer', 'min:-2147483648', 'max:'.StockOpnameCount::MAX_QUANTITY],
            'counted_quantity' => ['required', 'integer', 'min:0', 'max:'.StockOpnameCount::MAX_QUANTITY],
            'notes' => ['required', 'string', 'max:255'],
        ];

        if ($this->isMethod('POST')) {
            $rules['stock_id'] = ['required', 'integer', 'min:1', 'max:'.StockOpnameCount::MAX_QUANTITY];
        } else {
            $rules['version'] = ['required', 'integer', 'min:1'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'stock_id' => 'batch stok',
            'system_quantity' => 'saldo sistem',
            'counted_quantity' => 'stok fisik',
            'notes' => 'catatan',
        ];
    }

    /** @return array{system_quantity: int, counted_quantity: int, notes: string} */
    public function toColumns(): array
    {
        return [
            'system_quantity' => (int) $this->validated('system_quantity'),
            'counted_quantity' => (int) $this->validated('counted_quantity'),
            'notes' => (string) $this->validated('notes'),
        ];
    }
}
