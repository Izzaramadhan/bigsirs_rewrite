<?php

namespace App\Http\Requests\Logistics\Invoice;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

final class ListInvoicesRequest extends ListRequest
{
    protected function sorts(): array
    {
        return [
            'invoice_date' => 'tanggal',
            'invoice_number' => 'nomor',
            'due_date' => 'jatuh_tempo',
            'total_amount' => 'total',
            'status' => 'lunas',
            'id' => 'id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['invoice_date', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['nomor', 'keterangan'];
    }

    protected function searchRelations(): array
    {
        return [
            'supplier' => ['nama'],
            'items.medicine' => ['nama', 'kode'],
        ];
    }

    protected function filters(): array
    {
        return [
            'supplier_id' => 'id_supplier',
            'warehouse_id' => static function (Builder $query, mixed $value): void {
                $query->whereHas('items.stockLogs', static function (Builder $stockQuery) use ($value): void {
                    $stockQuery->where('id_gudang', (int) $value);
                });
            },
            'status' => static function (Builder $query, mixed $value): void {
                $totalColumn = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('total'));

                if ($value === 'Lunas') {
                    $query->where(static function (Builder $paid) use ($totalColumn): void {
                        $paid->where('lunas', 1)
                            ->orWhereRaw("ROUND(COALESCE({$totalColumn}, 0), 2) <= 0");
                    });

                    return;
                }

                $query->where(static function (Builder $unpaid): void {
                    $unpaid->where('lunas', 0)->orWhereNull('lunas');
                })->whereRaw("ROUND(COALESCE({$totalColumn}, 0), 2) > 0");
            },
            'invoice_date_start' => static function (Builder $query, mixed $value): void {
                $query->whereDate('tanggal', '>=', (string) $value);
            },
            'invoice_date_end' => static function (Builder $query, mixed $value): void {
                $query->whereDate('tanggal', '<=', (string) $value);
            },
            'due_date_start' => static function (Builder $query, mixed $value): void {
                $query->whereNotNull('jatuh_tempo')
                    ->where('jatuh_tempo', '>=', '1000-01-01')
                    ->whereDate('jatuh_tempo', '>=', (string) $value);
            },
            'due_date_end' => static function (Builder $query, mixed $value): void {
                $query->whereNotNull('jatuh_tempo')
                    ->where('jatuh_tempo', '>=', '1000-01-01')
                    ->whereDate('jatuh_tempo', '<=', (string) $value);
            },
        ];
    }

    protected function filterRules(): array
    {
        $invoiceDateEndRules = ['date_format:Y-m-d'];
        if ($this->filled('invoice_date_start')) {
            $invoiceDateEndRules[] = 'after_or_equal:invoice_date_start';
        }

        $dueDateEndRules = ['date_format:Y-m-d'];
        if ($this->filled('due_date_start')) {
            $dueDateEndRules[] = 'after_or_equal:due_date_start';
        }

        return [
            'supplier_id' => ['integer', 'min:1'],
            'warehouse_id' => ['integer', 'min:1'],
            'status' => [Rule::in(['Lunas', 'Belum Lunas'])],
            'invoice_date_start' => ['date_format:Y-m-d'],
            'invoice_date_end' => $invoiceDateEndRules,
            'due_date_start' => ['date_format:Y-m-d'],
            'due_date_end' => $dueDateEndRules,
        ];
    }
}
