<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Actions\MasterData\ProcedurePackage\SaveProcedurePackage;
use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\ProcedurePackage\ListProcedurePackageOptionsRequest;
use App\Http\Resources\MasterData\ProcedurePackageResource;
use App\Models\MasterData\ProcedurePackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class ProcedurePackageOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListProcedurePackageOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = ProcedurePackage::query()
            ->with(SaveProcedurePackage::LIST_RELATIONS)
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

            $query->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $packages = $query->paginate($perPage);

        return response()->json([
            'data' => ProcedurePackageResource::collection($packages->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $packages->currentPage(),
                'last_page' => $packages->lastPage(),
                'per_page' => $packages->perPage(),
                'total' => $packages->total(),
            ],
        ]);
    }
}
