<?php

namespace App\Actions\MasterData\Supplier;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Supplier;
use Illuminate\Support\Facades\DB;

final class DeleteSupplier
{
    public function __construct(private readonly SupplierReferences $references) {}

    public function handle(Supplier $supplier): void
    {
        DB::transaction(function () use ($supplier): void {
            $locked = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Supplier masih digunakan oleh data faktur. Arsipkan faktur terkait terlebih dahulu.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
