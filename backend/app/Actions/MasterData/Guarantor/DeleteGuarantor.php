<?php

namespace App\Actions\MasterData\Guarantor;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Guarantor;
use Illuminate\Support\Facades\DB;

final class DeleteGuarantor
{
    public function __construct(private readonly GuarantorReferences $references) {}

    public function handle(Guarantor $guarantor): void
    {
        DB::transaction(function () use ($guarantor): void {
            $locked = Guarantor::query()->lockForUpdate()->findOrFail($guarantor->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Jenis asuransi masih digunakan pada data pasien atau admisi.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
