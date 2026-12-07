<?php

namespace App\Actions\MasterData\Icd10Code;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Icd10Code;
use Illuminate\Support\Facades\DB;

final class DeleteIcd10Code
{
    public function __construct(private readonly Icd10CodeReferences $references) {}

    public function handle(Icd10Code $icd10Code): void
    {
        DB::transaction(function () use ($icd10Code): void {
            $locked = Icd10Code::query()->whereKey($icd10Code->id)->lockForUpdate()->firstOrFail();

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('ICD-10 masih digunakan pada transaksi diagnosa atau riwayat penyakit. Hapus atau arsipkan transaksi terkait terlebih dahulu.');
            }

            $locked->update([
                'status' => ActiveFlag::Inactive,
                'deleted_at' => $locked->freshTimestampString(),
            ]);
        }, 5);
    }
}
