<?php

namespace App\Http\Requests\Logistics\Mutation;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Models\MasterData\Warehouse;
use App\Rules\SimrsRule;
use Illuminate\Database\Eloquent\Builder;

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
        ];
    }

    protected function filterRules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['warehouse_id'] = ['required', 'integer', SimrsRule::exists(Warehouse::class)->where('status', ActiveFlag::Active->value)];
        $rules['search'] = ['sometimes', 'nullable', 'string', 'max:100'];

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
     * @template TModel of \Illuminate\Database\Eloquent\Model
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
