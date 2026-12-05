<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Guarantor\ListGuarantorOptionsRequest;
use App\Models\MasterData\Guarantor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class GuarantorOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListGuarantorOptionsRequest $request): JsonResponse
    {
        $query = Guarantor::query()
            ->where('status', 1)
            ->orderBy('jenis_asuransi')
            ->orderBy('id');

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($query, $grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap($query->qualifyColumn('jenis_asuransi'))." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap($query->qualifyColumn('kode'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
            });
        }

        $guarantors = $query->limit(ListRequest::MAX_PER_PAGE)
            ->get(['id', 'jenis_asuransi', 'kode', 'pemerintah', 'id_inacbg', 'type']);

        return response()->json(['data' => $guarantors->map(static fn (Guarantor $guarantor): array => [
            'id' => $guarantor->id,
            'name' => $guarantor->jenis_asuransi,
            'code' => ($guarantor->kode === null || $guarantor->kode === '') ? null : $guarantor->kode,
            'is_government' => $guarantor->pemerintah,
            'inacbg_id' => $guarantor->id_inacbg === '' ? null : $guarantor->id_inacbg,
            'type' => $guarantor->type?->value,
        ])]);
    }
}
