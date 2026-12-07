<?php

namespace App\Actions\MasterData\Icd9Cm;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Icd9Cm;
use Illuminate\Support\Facades\DB;

final class DeleteIcd9Cm
{
    public function __construct(private readonly Icd9CmReferences $references) {}

    public function handle(Icd9Cm $icd9Cm): void
    {
        DB::transaction(function () use ($icd9Cm): void {
            $locked = Icd9Cm::query()->lockForUpdate()->findOrFail($icd9Cm->id);

            if ($this->references->exist($locked)) {
                throw new BusinessRuleException('ICD-9 masih digunakan pada tindakan atau transaksi diagnosa. Lepas atau arsipkan data terkait terlebih dahulu.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
