<?php

namespace App\Http\Requests\MasterData\Bed;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Models\MasterData\Bed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

final class ListBedsRequest extends ListRequest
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

        if (! $this->query->has('room_class_id') && $this->query->has('class_id')) {
            $merge['room_class_id'] = $this->query('class_id');
        }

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
            'room_id' => 'id_kamar',
            'availability' => 'tersedia',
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
            'room_id' => 'id_kamar',
            'availability' => 'tersedia',
            'room_class_id' => static function (Builder $query, mixed $roomClassId): void {
                $query->whereHas('room', static function (Builder $room) use ($roomClassId): void {
                    $room->where('id_kelas', (int) $roomClassId);
                });
            },
            'ward_id' => static function (Builder $query, mixed $wardId): void {
                $query->whereHas('room', static function (Builder $room) use ($wardId): void {
                    $room->where('id_bangsal', (int) $wardId);
                });
            },
            'floor_id' => static function (Builder $query, mixed $floorId): void {
                $query->whereHas('room.ward', static function (Builder $ward) use ($floorId): void {
                    $ward->where('id_lantai', (int) $floorId);
                });
            },
            'building_id' => static function (Builder $query, mixed $buildingId): void {
                $query->whereHas('room.ward.floor', static function (Builder $floor) use ($buildingId): void {
                    $floor->where('id_gedung', (int) $buildingId);
                });
            },
            'is_active' => static function (Builder $query, mixed $active): void {
                $query->where('status', $active ? ActiveFlag::Active : ActiveFlag::Inactive);
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'building_id' => ['integer', 'min:1'],
            'floor_id' => ['integer', 'min:1'],
            'ward_id' => ['integer', 'min:1'],
            'room_id' => ['integer', 'min:1'],
            'room_class_id' => ['integer', 'min:1'],
            'availability' => ['string', Rule::in(['kosong', 'terpakai'])],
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
                    ->orWhereHas('room', static function (Builder $room) use ($grammar, $pattern, $escape): void {
                        $room->where(static function (Builder $roomWhere) use ($room, $grammar, $pattern, $escape): void {
                            $roomWhere->whereRaw($grammar->wrap($room->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereRaw($grammar->wrap($room->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                ->orWhereHas('ward', static function (Builder $ward) use ($grammar, $pattern, $escape): void {
                                    $ward->where(static function (Builder $wardWhere) use ($ward, $grammar, $pattern, $escape): void {
                                        $wardWhere->whereRaw($grammar->wrap($ward->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                            ->orWhereHas('floor', static function (Builder $floor) use ($grammar, $pattern, $escape): void {
                                                $floor->where(static function (Builder $floorWhere) use ($floor, $grammar, $pattern, $escape): void {
                                                    $floorWhere->whereRaw($grammar->wrap($floor->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                                                        ->orWhereHas('building', static function (Builder $building) use ($grammar, $pattern, $escape): void {
                                                            $building->whereRaw($grammar->wrap($building->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                                        });
                                                });
                                            });
                                    });
                                })
                                ->orWhereHas('roomClass', static function (Builder $roomClass) use ($grammar, $pattern, $escape): void {
                                    $roomClass->whereRaw($grammar->wrap($roomClass->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                                });
                        });
                    });
            });
        }

        $roomId = $this->validated('room_id');
        if ($roomId !== null && $roomId !== '') {
            $query->where($query->qualifyColumn('id_kamar'), (int) $roomId);
        }

        $availability = $this->validated('availability');
        if (is_string($availability) && $availability !== '') {
            /** @var Builder<Bed> $bedQuery */
            $bedQuery = $query;
            Bed::applyAvailabilityFilter($bedQuery, $availability);
        }

        $roomClassId = $this->validated('room_class_id');
        if ($roomClassId !== null && $roomClassId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($roomClassId): void {
                $room->where('id_kelas', (int) $roomClassId);
            });
        }

        $wardId = $this->validated('ward_id');
        if ($wardId !== null && $wardId !== '') {
            $query->whereHas('room', static function (Builder $room) use ($wardId): void {
                $room->where('id_bangsal', (int) $wardId);
            });
        }

        $floorId = $this->validated('floor_id');
        if ($floorId !== null && $floorId !== '') {
            $query->whereHas('room.ward', static function (Builder $ward) use ($floorId): void {
                $ward->where('id_lantai', (int) $floorId);
            });
        }

        $buildingId = $this->validated('building_id');
        if ($buildingId !== null && $buildingId !== '') {
            $query->whereHas('room.ward.floor', static function (Builder $floor) use ($buildingId): void {
                $floor->where('id_gedung', (int) $buildingId);
            });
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
