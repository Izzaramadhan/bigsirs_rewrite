<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\ReportGroup\ListReportGroupOptionsRequest;
use App\Models\MasterData\ReportGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class ReportGroupOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListReportGroupOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = ReportGroup::query()
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                    $where->where('status', $flag)->orWhereIn('id', $selectedIds);
                });
            } else {
                $query->where('status', $flag);
            }
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', ActiveFlag::Active)->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', ActiveFlag::Active);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('deskripsi'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage, ['id', 'nama', 'deskripsi', 'tipe', 'type', 'status'])
            ->through(static fn (ReportGroup $group): array => [
                'id' => $group->id,
                'name' => (string) ($group->nama ?? ''),
                'description' => ($group->deskripsi === null || $group->deskripsi === '') ? null : $group->deskripsi,
                'type' => $group->type ?? $group->tipe,
                'is_active' => $group->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
            ],
        ]);
    }
}
