<?php

namespace App\Http\Requests\Logistics\GoodsIssue;

use App\Http\Requests\ListRequest;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Illuminate\Database\Eloquent\Builder;

final class ListGoodsIssuesRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->has('start_date') && $this->filled('startDate')) {
            $merge['start_date'] = $this->input('startDate');
        }
        if (! $this->has('end_date') && $this->filled('endDate')) {
            $merge['end_date'] = $this->input('endDate');
        }
        if (! $this->has('warehouse_id') && $this->filled('warehouseId')) {
            $merge['warehouse_id'] = $this->input('warehouseId');
        }
        if (! $this->has('officer_id') && $this->filled('officerId')) {
            $merge['officer_id'] = $this->input('officerId');
        }
        if ($this->input('warehouse_id') === 'all' || $this->input('warehouse_id') === '') {
            $merge['warehouse_id'] = null;
        }
        if ($this->input('purpose') === 'Semua Keperluan' || $this->input('purpose') === '') {
            $merge['purpose'] = null;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    protected function sorts(): array
    {
        return [
            'issue_date' => 'tanggal',
            'id' => 'id',
            'created_at' => 'created_at',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['issue_date', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['keperluan'];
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
            'officer_id' => 'id_pegawai',
            'purpose' => static function (Builder $query, mixed $purpose): void {
                $query->where('keperluan', 'like', '%'.trim((string) $purpose).'%');
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'start_date' => ['date_format:Y-m-d'],
            'end_date' => ['date_format:Y-m-d'],
            'warehouse_id' => ['integer', SimrsRule::exists(Warehouse::class)],
            'officer_id' => ['integer', SimrsRule::exists(Employee::class)],
            'purpose' => ['string', 'max:100'],
        ];
    }
}
