<?php

namespace App\Http\Requests\Logistics\Mutation;

use App\Http\Requests\ListRequest;
use App\Models\Logistics\StockMutationState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class ListStockMutationsRequest extends ListRequest
{
    protected function sorts(): array
    {
        return [
            'mutation_date' => 'tanggal',
            'id' => 'id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['mutation_date', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['note'];
    }

    protected function searchRelations(): array
    {
        return [
            'sourceWarehouse' => ['nama'],
            'targetWarehouse' => ['nama'],
            'items.fakturDetail' => ['batch'],
            'items.fakturDetail.medicine' => ['nama', 'kode'],
        ];
    }

    protected function filters(): array
    {
        return [
            'source_warehouse_id' => 'id_gudang_asal',
            'target_warehouse_id' => 'id_gudang_tujuan',
            'workflow_status' => static function (Builder $query, mixed $value): void {
                if ($value === StockMutationState::HISTORICAL) {
                    $query->whereDoesntHave('state');

                    return;
                }

                $query->whereHas('state', static fn (Builder $state) => $state->where('status', (string) $value));
            },
            'start_date' => static function (Builder $query, mixed $value): void {
                $query->whereDate('tanggal', '>=', (string) $value);
            },
            'end_date' => static function (Builder $query, mixed $value): void {
                $query->whereDate('tanggal', '<=', (string) $value);
            },
        ];
    }

    protected function filterRules(): array
    {
        $endDateRules = ['date_format:Y-m-d'];
        if ($this->filled('start_date')) {
            $endDateRules[] = 'after_or_equal:start_date';
        }

        return [
            'source_warehouse_id' => ['integer', 'min:1'],
            'target_warehouse_id' => ['integer', 'min:1'],
            'workflow_status' => ['string', Rule::in(StockMutationState::ALL_STATUSES)],
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => $endDateRules,
        ];
    }
}
