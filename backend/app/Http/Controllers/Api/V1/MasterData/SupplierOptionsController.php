<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Supplier\ListSupplierOptionsRequest;
use App\Models\MasterData\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class SupplierOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListSupplierOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Supplier::query()
            ->select(['id', 'nama', 'telp', 'alamat', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                if ($active) {
                    $where->where('status', 1);
                } else {
                    $where->where('status', '!=', 1);
                }

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', 1)->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', 1);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('telp'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('alamat'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $suppliers = $query->paginate($perPage)
            ->through(static fn (Supplier $supplier): array => [
                'id' => $supplier->id,
                'name' => $supplier->nama,
                'phone' => ($supplier->telp === null || $supplier->telp === '') ? null : $supplier->telp,
                'address' => ($supplier->alamat === null || $supplier->alamat === '') ? null : $supplier->alamat,
                'is_active' => $supplier->isActive(),
            ]);

        return response()->json([
            'data' => $suppliers->items(),
            'meta' => [
                'current_page' => $suppliers->currentPage(),
                'last_page' => $suppliers->lastPage(),
                'per_page' => $suppliers->perPage(),
                'total' => $suppliers->total(),
            ],
        ]);
    }
}
