<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Icd10Code\ListIcd10CodeOptionsRequest;
use App\Models\MasterData\Icd10Code;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class Icd10CodeOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListIcd10CodeOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Icd10Code::query()
            ->select([
                'id',
                'code',
                'nama',
                'nama_en',
                'kode_inacbg',
                'riwayat_penyakit',
                'status',
            ])
            ->orderBy('code')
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

        if ($request->has('is_medical_history') && $request->validated('is_medical_history') !== null) {
            $historyFlag = $request->boolean('is_medical_history') ? ActiveFlag::Active : ActiveFlag::Inactive;
            $query->where('riwayat_penyakit', $historyFlag);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('code'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('nama'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('nama_en'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode_inacbg'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : ListRequest::MAX_PER_PAGE;

        $items = $query->paginate($perPage, ['id', 'code', 'nama', 'nama_en', 'kode_inacbg', 'riwayat_penyakit', 'status'])
            ->through(static fn (Icd10Code $icd10): array => [
                'id' => $icd10->id,
                'code' => $icd10->code,
                'name' => $icd10->nama,
                'english_name' => ($icd10->nama_en === null || $icd10->nama_en === '') ? null : $icd10->nama_en,
                'inacbg_code' => ($icd10->kode_inacbg === null || $icd10->kode_inacbg === '') ? null : $icd10->kode_inacbg,
                'is_medical_history' => $icd10->isMedicalHistory(),
                'is_active' => $icd10->isActive(),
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
