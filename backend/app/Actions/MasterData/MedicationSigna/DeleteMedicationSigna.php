<?php

namespace App\Actions\MasterData\MedicationSigna;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\MedicationSigna;
use Illuminate\Support\Facades\DB;

final class DeleteMedicationSigna
{
    public function __construct(private readonly MedicationSignaReferences $references) {}

    public function handle(MedicationSigna $signa): void
    {
        DB::transaction(function () use ($signa): void {
            $locked = MedicationSigna::query()->lockForUpdate()->findOrFail($signa->id);

            if ($this->references->exist($locked->nama)) {
                throw new BusinessRuleException('Signa obat tidak dapat dihapus karena sedang digunakan dalam resep aktif.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
