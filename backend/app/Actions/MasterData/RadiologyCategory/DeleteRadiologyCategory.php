<?php

namespace App\Actions\MasterData\RadiologyCategory;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\RadiologyCategory;
use Illuminate\Support\Facades\DB;

final class DeleteRadiologyCategory
{
    public function __construct(private readonly RadiologyCategoryReferences $references) {}

    public function handle(RadiologyCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = RadiologyCategory::query()->lockForUpdate()->findOrFail($category->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kategori radiologi masih digunakan oleh grup radiologi. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
