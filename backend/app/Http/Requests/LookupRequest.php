<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class LookupRequest extends ListRequest
{
    public function perPage(): int
    {
        return $this->validated('per_page') === null ? self::MAX_PER_PAGE : $this->integer('per_page');
    }

    /** @return list<int> */
    protected function selectedIds(): array
    {
        $raw = trim((string) $this->validated('ids'));

        return $raw === '' ? [] : array_values(array_unique(array_map('intval', explode(',', $raw))));
    }

    /**
     * Sertakan pilihan lama dalam filter status, sambil tetap menghormati pencarian dan arsip.
     *
     * @param  Builder<covariant Model>  $query
     * @param  Closure(Builder<covariant Model>, bool): mixed  $filter
     */
    protected function filterStatus(Builder $query, Closure $filter, string $field = 'is_active'): void
    {
        $active = $this->validated($field) === null || $this->boolean($field);
        $ids = $this->selectedIds();

        $query->where(function (Builder $where) use ($filter, $active, $ids): void {
            $where->where(static function (Builder $status) use ($filter, $active): void {
                $filter($status, $active);
            });
            if ($ids !== []) {
                $where->orWhereIn($where->getModel()->getQualifiedKeyName(), $ids);
            }
        });
    }
}
