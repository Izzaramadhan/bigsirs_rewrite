<?php

namespace App\Actions\MasterData\Medicine;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Medicine;
use Illuminate\Support\Facades\DB;

final class DeleteMedicine
{
    public function __construct(private readonly MedicineReferences $references) {}

    public function handle(Medicine $medicine): void
    {
        DB::transaction(function () use ($medicine): void {
            $locked = Medicine::query()->lockForUpdate()->findOrFail($medicine->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Obat masih digunakan pada data faktur, paket obat, atau transaksi resep. Arsipkan data terkait terlebih dahulu.');
            }

            $locked->update(['status' => '0']);
            $locked->delete();
        }, 5);
    }
}
