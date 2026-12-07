<?php

namespace App\Actions\MasterData\Bed;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Bed;
use Illuminate\Support\Facades\DB;

final class DeleteBed
{
    public function __construct(private readonly BedReferences $references) {}

    public function handle(Bed $bed): void
    {
        DB::transaction(function () use ($bed): void {
            $locked = Bed::query()->lockForUpdate()->findOrFail($bed->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Bed masih digunakan pada transaksi rawat inap atau jadwal operasi dan tidak dapat diarsipkan.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
