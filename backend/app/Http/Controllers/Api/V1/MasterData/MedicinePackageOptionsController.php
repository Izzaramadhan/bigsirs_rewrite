<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\MedicinePackage\ListMedicinePackageOptionsRequest;
use App\Models\MasterData\MedicinePackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class MedicinePackageOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicinePackageOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = MedicinePackage::query()
            ->select(['id', 'nama', 'harga', 'jumlah', 'status'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                if ($active) {
                    $where->where('status', ActiveFlag::Active);
                } else {
                    $where->where('status', '!=', ActiveFlag::Active)->orWhereNull('status');
                }

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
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

        $packages = $query->paginate($perPage)
            ->through(static fn (MedicinePackage $package): array => [
                'id' => $package->id,
                'name' => $package->nama,
                'price' => $package->harga,
                'quantity' => $package->jumlah,
                'is_active' => $package->isActive(),
            ]);

        return response()->json([
            'data' => $packages->items(),
            'meta' => [
                'current_page' => $packages->currentPage(),
                'last_page' => $packages->lastPage(),
                'per_page' => $packages->perPage(),
                'total' => $packages->total(),
            ],
        ]);
    }
}
