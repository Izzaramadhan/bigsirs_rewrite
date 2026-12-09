<?php

namespace App\Http\Requests\Logistics\Mutation;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class ListWarehouseStocksRequest extends ListRequest
{
    protected function sorts(): array
    {
        return [
            'expired_date' => 'id',
            'id' => 'id',
        ];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    protected function defaultSort(): array
    {
        return ['id', 'asc'];
    }

    protected function filters(): array
    {
        return [
            'warehouse_id' => 'id_gudang',
            'issue_date' => static function (Builder $query, mixed $date): void {
                $query->whereHas('fakturDetail', static function (Builder $detail) use ($date): void {
                    $detail->where(static function (Builder $exp) use ($date): void {
                        $exp->whereNull('ed')
                            ->orWhere('ed', '0000-00-00')
                            ->orWhere('ed', '>=', (string) $date);
                    });
                });
            },
        ];
    }

    protected function filterRules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
            'issue_date' => ['date_format:Y-m-d'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['warehouse_id'] = ['required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)];
        $rules['search'] = ['sometimes', 'nullable', 'string', 'max:100'];
        $rules['issue_date'] = ['sometimes', 'nullable', 'date_format:Y-m-d'];

        return $rules;
    }

    protected function searchRelations(): array
    {
        return [
            'fakturDetail' => ['batch'],
            'fakturDetail.medicine' => ['nama', 'kode'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'warehouse_id.required' => 'Gudang wajib dipilih.',
            'warehouse_id.exists' => 'Gudang tidak ditemukan atau sudah tidak aktif.',
        ];
    }

    /**
     * Terapkan filter pencarian dan seleksi lot aktif sebelum urutan FEFO diterapkan oleh controller.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function applySearchAndFilters(Builder $query): Builder
    {
        $applied = $this->apply($query);

        return $applied->reorder();
    }
}
