<?php

namespace App\Actions\MasterData\MedicineCategory;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicineCategory;
use Illuminate\Support\Facades\DB;

final class DeleteMedicineCategory
{
    public function __construct(private readonly MedicineCategoryReferences $references) {}

    public function handle(MedicineCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = MedicineCategory::query()->lockForUpdate()->findOrFail($category->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kategori obat masih digunakan oleh data obat. Gunakan data kategori lain atau arsipkan obat terkait terlebih dahulu.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
