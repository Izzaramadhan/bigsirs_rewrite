<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\ActivityType\ListActivityTypeOptionsRequest;
use App\Models\MasterData\ActivityType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;

final class ActivityTypeOptionsController
{
    public function __invoke(ListActivityTypeOptionsRequest $request): JsonResponse
    {
        $all = ActivityType::query()
            ->where('status', 1)
            ->orderBy('nama')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'nama']);

        $excluded = $this->collectExcludedIds($all, $request->validated('exclude_id'));

        $tree = [];
        $visited = [];
        $this->buildTree($all, null, 0, $excluded, $visited, $tree);

        foreach ($all as $item) {
            if (! isset($visited[$item->id]) && ! isset($excluded[$item->id])) {
                $tree[] = [
                    'id' => $item->id,
                    'parent_id' => $item->parent_id,
                    'name' => $item->nama,
                    'original_name' => $item->nama,
                ];
            }
        }

        $parentFilter = $request->validated('parent_id');
        if (is_string($parentFilter) && $parentFilter !== '') {
            $tree = array_values(array_filter(
                $tree,
                static fn (array $node): bool => $parentFilter === 'root'
                    ? $node['parent_id'] === null
                    : $node['parent_id'] === (int) $parentFilter,
            ));
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $tree = array_values(array_filter(
                $tree,
                static fn (array $node): bool => mb_stripos($node['original_name'], $term) !== false
                    || mb_stripos($node['name'], $term) !== false,
            ));
        }

        $perPage = $request->has('per_page') ? $request->integer('per_page') : ListRequest::MAX_PER_PAGE;
        $page = $request->has('page') ? $request->integer('page') : 1;
        $total = count($tree);
        $lastPage = max((int) ceil($total / $perPage), 1);
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($tree, $offset, $perPage);

        return response()->json([
            'data' => $slice,
            'meta' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 && $slice !== [] ? $offset + 1 : 0,
                'to' => $total > 0 && $slice !== [] ? $offset + count($slice) : 0,
            ],
        ]);
    }

    /**
     * @param  Collection<int, ActivityType>  $collection
     * @return array<int, true>
     */
    private function collectExcludedIds(Collection $collection, mixed $excludeId): array
    {
        if ($excludeId === null || $excludeId === '') {
            return [];
        }

        $rootId = (int) $excludeId;
        $excluded = [$rootId => true];
        $queue = [$rootId];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            foreach ($collection as $item) {
                if ($item->parent_id === $currentId && ! isset($excluded[$item->id])) {
                    $excluded[$item->id] = true;
                    $queue[] = $item->id;
                }
            }
        }

        return $excluded;
    }

    /**
     * @param  Collection<int, ActivityType>  $collection
     * @param  array<int, true>  $excluded
     * @param  array<int, true>  $visited
     * @param  list<array{id: int, parent_id: ?int, name: string, original_name: string}>  $result
     */
    private function buildTree(
        Collection $collection,
        ?int $parentId,
        int $level,
        array $excluded,
        array &$visited,
        array &$result,
    ): void {
        foreach ($collection as $item) {
            if ($item->parent_id !== $parentId || isset($excluded[$item->id]) || isset($visited[$item->id])) {
                continue;
            }

            $visited[$item->id] = true;
            $prefix = $level > 0 ? str_repeat('--', $level).' ' : '';

            $result[] = [
                'id' => $item->id,
                'parent_id' => $item->parent_id,
                'name' => $prefix.$item->nama,
                'original_name' => $item->nama,
            ];

            $this->buildTree($collection, $item->id, $level + 1, $excluded, $visited, $result);
        }
    }
}
