<?php

namespace App\Http\Requests\Logistics\StockOpname;

use App\Http\Requests\ListRequest;

final class ListStockOpnameCountsRequest extends ListRequest
{
    protected function sorts(): array
    {
        return ['id' => 'id'];
    }

    protected function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    protected function searchRelations(): array
    {
        return [
            'stock.warehouse' => ['nama'],
            'stock.fakturDetail' => ['batch'],
            'stock.fakturDetail.medicine' => ['nama', 'kode'],
        ];
    }
}
