<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LookupCollection
{
    /**
     * @param  LengthAwarePaginator<int, covariant Model>  $page
     * @param  class-string<JsonResource>  $resource
     * @param  array<string, mixed>  $extraMeta
     */
    public static function response(LengthAwarePaginator $page, string $resource, Request $request, bool $compact = false, array $extraMeta = []): JsonResponse
    {
        $meta = ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage()];
        if (! $compact) {
            $meta['per_page'] = $page->perPage();
            $meta['total'] = $page->total();
        }
        if ($extraMeta !== []) {
            $meta = array_merge($meta, $extraMeta);
        }

        return response()->json([
            'data' => $resource::collection($page->items())->resolve($request),
            'meta' => $meta,
        ]);
    }
}
