<?php

namespace App\Http\Requests\MasterData\Floor;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListFloorsRequest extends ListRequest
{
    private const SEARCH_ESCAPE = '!';

    protected function prepareForValidation(): void
    {
        $merge = [];

        match ($this->query('is_active')) {
            'true', '1' => $merge['is_active'] = true,
            'false', '0' => $merge['is_active'] = false,
            default => null,
        };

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
            } elseif ($this->query->has('sortDesc')) {
                $merge['direction'] = match ($this->query('sortDesc')) {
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
            'description' => 'deskripsi',
            'building_id' => 'id_gedung',
            'is_active' => 'status',
            'created_at' => 'created_at',
        ];
    }

    protected function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'deskripsi'];
    }

    protected function filters(): array
    {
        return [
            'building_id' => 'id_gedung',
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'building_id' => ['integer', 'min:1'],
            'is_active' => ['boolean'],
        ];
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
            $escape = self::SEARCH_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('building', static function (Builder $building) use ($grammar, $pattern, $escape): void {
                        $building->whereRaw($grammar->wrap($building->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $buildingId = $this->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->where($query->qualifyColumn('id_gedung'), (int) $buildingId);
        }

        $isActive = $this->validated('is_active');
        if ($isActive !== null) {
            $query->where($query->qualifyColumn('status'), $isActive ? ActiveFlag::Active : ActiveFlag::Inactive);
        }

        [$defaultField, $defaultDirection] = $this->defaultSort();
        $field = $this->validated('sort') ?? $defaultField;
        $direction = $this->validated('direction') ?? ($this->has('sort') ? 'asc' : $defaultDirection);

        $query->orderBy($query->qualifyColumn($this->sorts()[$field]), $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return $query;
    }
}
