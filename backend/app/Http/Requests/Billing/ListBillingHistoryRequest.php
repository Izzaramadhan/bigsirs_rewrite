<?php

namespace App\Http\Requests\Billing;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListBillingHistoryRequest extends ListRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->query('search') === null && $this->query('q') !== null) {
            $merge['search'] = $this->query('q');
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    protected function sorts(): array
    {
        return [
            'payment_date' => 'billing_payments.payment_date',
            'amount' => 'billing_payments.amount',
            'id' => 'billing_payments.id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    /** @return array<string, string|\Closure(Builder<covariant Model>, mixed): void> */
    protected function filters(): array
    {
        return [
            'search' => static function (Builder $query, mixed $value): void {
                $term = trim((string) $value);
                if ($term === '') {
                    return;
                }
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
                $like = '%'.$escaped.'%';

                $query->where(static function (Builder $sub) use ($like): void {
                    $sub->whereRaw("LOWER(master_person_index.nama) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(ref_pasien.no_rm) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(COALESCE(trx_billing.no_invoice, '')) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(billing_payments.receipt_number) LIKE LOWER(?) ESCAPE '!'", [$like])
                        ->orWhereRaw("LOWER(billing_payments.payment_number) LIKE LOWER(?) ESCAPE '!'", [$like]);
                });
            },
            'visit_id' => 'billing_payments.id_visit',
            'payment_method' => 'billing_payments.payment_method',
            'status' => 'billing_payments.status',
            'date_from' => static function (Builder $query, mixed $value): void {
                $query->whereRaw('DATE(billing_payments.payment_date) >= ?', [(string) $value]);
            },
            'date_to' => static function (Builder $query, mixed $value): void {
                $query->whereRaw('DATE(billing_payments.payment_date) <= ?', [(string) $value]);
            },
        ];
    }

    /** @return array<string, array<int, mixed>> */
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'visit_id' => ['nullable', 'integer', 'min:1'],
            'payment_method' => ['nullable', 'string', 'in:Tunai,QRIS,EDC,Transfer'],
            'status' => ['nullable', 'string', 'in:posted,reversed'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }
}
