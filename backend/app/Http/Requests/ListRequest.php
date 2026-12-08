<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use LogicException;

/**
 * Dasar untuk semua endpoint daftar (index): paginasi, urutan, pencarian, dan filter
 * dengan parameter yang sama di semua modul, sesuai useCrudResource di frontend:
 *
 *     GET /api/v1/rooms?page=2&per_page=10&sort=name&direction=asc&search=melati&ward_id=4
 *
 * Subclass cukup menyebut field yang boleh diurutkan, dicari, dan difilter.
 * Parameter yang tidak dikenal diabaikan; nilai yang salah (per_page=500,
 * sort=kolom_lain) ditolak 422, bukan diam-diam diganti.
 *
 * Hak akses daftar dijaga middleware menu:<link_modul> di route, jadi class ini
 * tidak punya authorize() sendiri.
 */
abstract class ListRequest extends FormRequest
{
    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 100;

    /** Karakter escape LIKE yang sama artinya di MySQL dan SQLite. */
    private const LIKE_ESCAPE = '!';

    /**
     * Field API yang boleh dipakai di ?sort=, dipetakan ke kolom tabel.
     *
     * @return array<string, string> mis. ['name' => 'nama', 'code' => 'kode']
     */
    abstract protected function sorts(): array;

    /**
     * Urutan bawaan kalau ?sort= tidak dikirim.
     *
     * @return array{0: string, 1: 'asc'|'desc'} [field API dari sorts(), arah]
     */
    protected function defaultSort(): array
    {
        $first = array_key_first($this->sorts());

        if ($first === null) {
            throw new LogicException(static::class.'::sorts() minimal berisi satu field.');
        }

        return [$first, 'asc'];
    }

    /**
     * Kolom yang dicari dengan ?search= (LIKE %kata%, cukup cocok di salah satu).
     * Kosong berarti endpoint ini tidak mendukung pencarian.
     *
     * @return array<int, string>
     */
    protected function searchColumns(): array
    {
        return [];
    }

    /** @return array<string, list<string>> Relasi dan kolom yang ikut dicari. */
    protected function searchRelations(): array
    {
        return [];
    }

    /**
     * Filter yang didukung. Nilai string berarti filter persis (WHERE kolom = nilai);
     * Closure untuk filter lain, mis. rentang tanggal atau relasi.
     * Setiap filter wajib punya aturan validasi di filterRules().
     *
     * @return array<string, string|Closure(Builder<covariant Model>, mixed): void> mis. ['ward_id' => 'id_bangsal']
     */
    protected function filters(): array
    {
        return [];
    }

    /**
     * Aturan validasi setiap filter, dengan key yang sama dengan filters().
     *
     * @return array<string, array<int, mixed>> mis. ['ward_id' => ['integer', 'min:1']]
     */
    protected function filterRules(): array
    {
        return [];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $missing = array_diff(array_keys($this->filters()), array_keys($this->filterRules()));

        if ($missing !== []) {
            throw new LogicException(static::class.': filter tanpa aturan validasi: '.implode(', ', $missing).'.');
        }

        $rules = [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'sort' => ['sometimes', 'string', Rule::in(array_keys($this->sorts()))],
            'direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
        ];

        if ($this->searchColumns() !== [] || $this->searchRelations() !== []) {
            $rules['search'] = ['sometimes', 'nullable', 'string', 'max:100'];
        }

        foreach ($this->filterRules() as $filter => $filterRules) {
            $rules[$filter] = ['sometimes', 'nullable', ...$filterRules];
        }

        return $rules;
    }

    /**
     * Terapkan pencarian, filter, dan urutan, lalu ambil satu halaman.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>
     */
    public function paginate(Builder $query): LengthAwarePaginator
    {
        return $this->apply($query)
            ->paginate($this->perPage())
            ->withQueryString();
    }

    /**
     * Terapkan pencarian, filter, dan urutan tanpa paginasi, mis. untuk ekspor.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query): Builder
    {
        $this->applySearch($query);
        $this->applyFilters($query);
        $this->applySort($query);

        return $query;
    }

    public function perPage(): int
    {
        return $this->has('per_page') ? $this->integer('per_page') : self::DEFAULT_PER_PAGE;
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function applySearch(Builder $query): void
    {
        $term = trim((string) $this->validated('search'));

        if ($term === '' || ($this->searchColumns() === [] && $this->searchRelations() === [])) {
            return;
        }

        // % dan _ dari user dicari apa adanya, bukan jadi wildcard.
        $escape = self::LIKE_ESCAPE;
        $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
        $query->where(function (Builder $where) use ($pattern): void {
            $this->matchSearchColumns($where, $this->searchColumns(), $pattern);
            foreach ($this->searchRelations() as $relation => $columns) {
                $where->orWhereHas($relation, fn (Builder $related) => $this->matchSearchColumns($related, $columns, $pattern));
            }
        });
    }

    /**
     * @param  Builder<covariant Model>  $query
     * @param  array<int, string>  $columns
     */
    private function matchSearchColumns(Builder $query, array $columns, string $pattern): void
    {
        $grammar = $query->getQuery()->getGrammar();
        foreach (array_values($columns) as $index => $column) {
            $wrapped = $grammar->wrap($query->qualifyColumn($column));
            $query->whereRaw($wrapped." LIKE ? ESCAPE '".self::LIKE_ESCAPE."'", [$pattern], $index === 0 ? 'and' : 'or');
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    protected function applyFilters(Builder $query): void
    {
        foreach ($this->filters() as $filter => $target) {
            $value = $this->validated($filter);

            if ($value === null || $value === '') {
                continue;
            }

            if ($target instanceof Closure) {
                $target($query, $value);
            } else {
                $query->where($query->qualifyColumn($target), $value);
            }
        }
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function applySort(Builder $query): void
    {
        [$defaultField, $defaultDirection] = $this->defaultSort();

        $field = $this->validated('sort') ?? $defaultField;
        $direction = $this->validated('direction') ?? ($this->has('sort') ? 'asc' : $defaultDirection);

        $query->orderBy($query->qualifyColumn($this->sorts()[$field]), $direction);

        // Pembeda terakhir supaya urutan stabil antarhalaman saat nilai kolom sama.
        $query->orderBy($query->getModel()->getQualifiedKeyName(), $direction);
    }
}
