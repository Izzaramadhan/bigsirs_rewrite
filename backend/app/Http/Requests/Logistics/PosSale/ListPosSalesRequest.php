<?php

namespace App\Http\Requests\Logistics\PosSale;

use App\Http\Requests\ListRequest;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Illuminate\Database\Eloquent\Builder;

final class ListPosSalesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $mapped = [];

        if (! $this->has('start_date') && $this->filled('startDate')) {
            $mapped['start_date'] = $this->input('startDate');
        }
        if (! $this->has('end_date') && $this->filled('endDate')) {
            $mapped['end_date'] = $this->input('endDate');
        }
        if (! $this->has('buyer_name')) {
            $buyer = $this->input('customerName') ?? $this->input('customer_name') ?? $this->input('pembeli');
            if ($buyer !== null) {
                $mapped['buyer_name'] = $buyer;
            }
        }
        if (! $this->has('warehouse_id') && $this->filled('warehouseId')) {
            $mapped['warehouse_id'] = $this->input('warehouseId');
        }

        if ($mapped !== []) {
            $this->merge($mapped);
        }
    }

    protected function defaultPerPage(): int
    {
        return 10;
    }

    protected function sorts(): array
    {
        return [
            'sale_date' => 'tanggal',
            'buyer_name' => 'pembeli',
            'id' => 'id',
            'created_at' => 'created_at',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['sale_date', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['pembeli'];
    }

    protected function searchRelations(): array
    {
        return [
            'employee.person' => ['nama'],
        ];
    }

    protected function filters(): array
    {
        return [
            'start_date' => static function (Builder $query, mixed $date): void {
                $query->whereDate('tanggal', '>=', (string) $date);
            },
            'end_date' => static function (Builder $query, mixed $date): void {
                $query->whereDate('tanggal', '<=', (string) $date);
            },
            'warehouse_id' => static function (Builder $query, mixed $whId): void {
                $query->whereHas('items.stockLog', static fn (Builder $sq) => $sq->where('id_gudang', (int) $whId));
            },
            'buyer_name' => static function (Builder $query, mixed $buyer): void {
                $query->where('pembeli', 'like', '%'.trim((string) $buyer).'%');
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'warehouse_id' => ['integer', SimrsRule::exists(Warehouse::class)],
            'buyer_name' => ['string', 'max:100'],
        ];
    }
}
