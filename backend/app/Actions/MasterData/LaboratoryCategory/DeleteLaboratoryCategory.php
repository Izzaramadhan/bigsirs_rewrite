<?php

namespace App\Actions\MasterData\LaboratoryCategory;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\LaboratoryCategory;
use Illuminate\Support\Facades\DB;

final class DeleteLaboratoryCategory
{
    public function __construct(private readonly LaboratoryCategoryReferences $references) {}

    public function handle(LaboratoryCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = LaboratoryCategory::query()->lockForUpdate()->findOrFail($category->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kategori lab masih digunakan oleh grup atau master lab. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
