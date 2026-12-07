<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Medicine\ListMedicineOptionsRequest;
use App\Models\MasterData\Medicine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class MedicineOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListMedicineOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Medicine::query()
            ->select(['id', 'kode', 'nama', 'id_satuan_obat', 'harga_jual', 'status'])
            ->with(['unit:id,nama'])
            ->orderBy('nama')
            ->orderBy('id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $active = $request->boolean('is_active');
            $query->where(function (Builder $where) use ($active, $selectedIds): void {
                if ($active) {
                    $where->where('status', '1');
                } else {
                    $where->where('status', '!=', '1')->orWhereNull('status');
                }

                if ($selectedIds !== []) {
                    $where->orWhereIn('id', $selectedIds);
                }
            });
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('status', '1')->orWhereIn('id', $selectedIds);
            });
        } else {
            $query->where('status', '1');
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode_kfa'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $medicines = $query->paginate($perPage)
            ->through(static fn (Medicine $medicine): array => [
                'id' => $medicine->id,
                'code' => ($medicine->kode === null || $medicine->kode === '') ? null : $medicine->kode,
                'name' => $medicine->nama,
                'unit' => $medicine->unit?->nama,
                'price' => $medicine->harga_jual,
                'selling_price_per_unit' => $medicine->harga_jual,
                'is_active' => $medicine->isActive(),
            ]);

        return response()->json([
            'data' => $medicines->items(),
            'meta' => [
                'current_page' => $medicines->currentPage(),
                'last_page' => $medicines->lastPage(),
                'per_page' => $medicines->perPage(),
                'total' => $medicines->total(),
            ],
        ]);
    }
}
