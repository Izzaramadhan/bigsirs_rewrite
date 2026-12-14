<?php

namespace App\Actions\Logistics\GoodsIssue;

use App\Models\Logistics\GoodsIssue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class QueryGoodsIssues
{
    /** @var array<int|string, mixed> */
    public const RELATIONS = [
        'employee:id,id_mpi,nip,id_jabatan',
        'employee.person:id,nama',
        'employee.position:id,jabatan',
        'editor:id,nama',
    ];

    public const ITEM_RELATIONS = [
        'stockLog:id,id_lgs_faktur_detail,id_gudang,qty,harga_jual',
        'stockLog.warehouse:id,kode,nama',
        'stockLog.fakturDetail:id,id_obat,ed,batch,harga_beli',
        'stockLog.fakturDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
        'stockLog.fakturDetail.medicine.unit:id,nama',
    ];

    /**
     * @return array<int|string, mixed>
     */
    public static function relations(): array
    {
        return [
            ...self::RELATIONS,
            'items' => static function (HasMany $items): void {
                $items->where('status', 1)
                    ->orderBy('id')
                    ->with(self::ITEM_RELATIONS);
            },
        ];
    }

    /**
     * @return Builder<GoodsIssue>
     */
    public function handle(): Builder
    {
        return GoodsIssue::query()
            ->pengeluaran()
            ->where('status', 1)
            ->with([
                ...self::RELATIONS,
                'items' => static function (HasMany $items): void {
                    $items->where('status', 1)
                        ->orderBy('id')
                        ->with(['goodsIssuePrice', ...self::ITEM_RELATIONS]);
                },
                'goodsIssueState.recipientEmployee.person',
            ]);
    }
}
