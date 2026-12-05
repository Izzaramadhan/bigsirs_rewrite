<?php

namespace App\Actions\MasterData\ProcedureCategory;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\ProcedureCategory;
use Illuminate\Support\Facades\DB;

final class DeleteProcedureCategory
{
    public function __construct(private readonly ProcedureCategoryReferences $references) {}

    public function handle(ProcedureCategory $category): void
    {
        DB::transaction(function () use ($category): void {
            $locked = ProcedureCategory::query()->lockForUpdate()->findOrFail($category->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Kategori tindakan masih digunakan oleh data tindakan. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
