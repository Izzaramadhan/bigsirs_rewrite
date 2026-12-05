<?php

namespace App\Http\Requests\MasterData\ProcedureUserMapping;

use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListProcedureUserMappingsRequest extends ListRequest
{
    private const LIKE_ESCAPE = '!';

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->query->has('sort')) {
            $legacySort = $this->query('sort_by') ?? $this->query('sortBy');
            if (is_string($legacySort) && $legacySort !== '') {
                $merge['sort'] = $legacySort;
            }
        }

        if (! $this->query->has('direction')) {
            $legacyDir = $this->query('sort_dir');
            if (is_string($legacyDir) && $legacyDir !== '') {
                $merge['direction'] = strtolower($legacyDir);
            } elseif ($this->query->has('sort_desc')) {
                $merge['direction'] = match ($this->query('sort_desc')) {
                    '1', 'true' => 'desc',
                    '0', 'false' => 'asc',
                    default => null,
                };
            }
        }

        if ($merge !== []) {
            $this->merge(array_filter($merge, static fn (mixed $v): bool => $v !== null));
        }
    }

    protected function sorts(): array
    {
        return [
            'id' => 'id',
            'name' => 'nama',
            'code' => 'kode',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['created_at', 'desc'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'kode'];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function apply(Builder $query): Builder
    {
        $term = trim((string) $this->validated('search'));

        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('userMappings.employee', static function (Builder $emp) use ($grammar, $pattern, $escape): void {
                        $emp->where(static function (Builder $empWhere) use ($emp, $grammar, $pattern, $escape): void {
                            $empWhere->whereRaw($grammar->wrap($emp->qualifyColumn('nip'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereHas('person', static function (Builder $person) use ($grammar, $pattern, $escape): void {
                                    $person->whereRaw($grammar->wrap($person->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                })
                                ->orWhereHas('position', static function (Builder $pos) use ($grammar, $pattern, $escape): void {
                                    $pos->whereRaw($grammar->wrap($pos->qualifyColumn('jabatan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                });
                        });
                    });
            });
        }

        [$defaultField, $defaultDirection] = $this->defaultSort();
        $field = $this->validated('sort') ?? $defaultField;
        $direction = $this->validated('direction') ?? ($this->has('sort') ? 'asc' : $defaultDirection);

        $query->orderBy($query->qualifyColumn($this->sorts()[$field]), $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return $query;
    }
}
