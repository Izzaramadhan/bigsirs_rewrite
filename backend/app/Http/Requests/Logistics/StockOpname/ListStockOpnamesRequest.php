<?php

namespace App\Http\Requests\Logistics\StockOpname;

use App\Http\Requests\ListRequest;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;

final class ListStockOpnamesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->input('warehouse_id') === 'all' || $this->input('warehouse_id') === '') {
            $merge['warehouse_id'] = null;
        }

        if ($this->has('hide_zero_stock')) {
            $raw = $this->input('hide_zero_stock');
            if (in_array($raw, ['0', 'false', false, 0], true)) {
                $merge['hide_zero_stock'] = false;
            } elseif (in_array($raw, ['1', 'true', true, 1], true)) {
                $merge['hide_zero_stock'] = true;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    protected function sorts(): array
    {
        return [
            'id' => 'id',
            'quantity' => 'qty',
            'stock' => 'qty',
            'selling_price' => 'harga_jual',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['id', 'asc'];
    }

    protected function searchRelations(): array
    {
        return [
            'fakturDetail' => ['batch'],
            'fakturDetail.medicine' => ['nama', 'kode'],
            'fakturDetail.medicine.unit' => ['nama'],
        ];
    }

    protected function filters(): array
    {
        return [
            'warehouse_id' => 'id_gudang',
        ];
    }

    protected function filterRules(): array
    {
        return [
            'warehouse_id' => ['integer', SimrsRule::exists(Warehouse::class)],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['hide_zero_stock'] = ['sometimes', 'boolean'];

        return $rules;
    }

    public function shouldHideZeroStock(): bool
    {
        if (! $this->has('hide_zero_stock')) {
            return true;
        }

        return $this->boolean('hide_zero_stock');
    }
}
