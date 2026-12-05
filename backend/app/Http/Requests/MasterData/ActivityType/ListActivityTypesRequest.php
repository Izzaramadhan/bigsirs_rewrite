<?php

namespace App\Http\Requests\MasterData\ActivityType;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

final class ListActivityTypesRequest extends ListRequest
{
    private const LIKE_ESCAPE = '!';

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        match ($this->query('is_active')) {
            'true' => $this->merge(['is_active' => true]),
            'false' => $this->merge(['is_active' => false]),
            default => null,
        };
    }

    /** @return array<int, string> */
    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function sorts(): array
    {
        return [
            'name' => 'nama',
            'parent_id' => 'parent_id',
            'type' => 'tipe',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function filters(): array
    {
        return [
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? 1 : 0);
            },
            'parent_id' => static function (Builder $query, mixed $parentId): void {
                if ($parentId === 'root') {
                    $query->whereNull('parent_id');
                } else {
                    $query->where('parent_id', (int) $parentId);
                }
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'is_active' => ['boolean'],
            'parent_id' => ['string', 'regex:/^(root|[0-9]+)$/'],
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applyWithParentSearch(Builder $query): Builder
    {
        $term = trim((string) $this->validated('search'));

        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('tipe'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereIn('parent_id', static function (QueryBuilder $sub) use ($grammar, $pattern, $escape): void {
                        $sub->from('ref_jenis_kegiatan as parents')
                            ->select('parents.id')
                            ->whereNull('parents.deleted_at')
                            ->whereRaw($grammar->wrap('parents.nama')." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        return $this->apply($query);
    }
}
