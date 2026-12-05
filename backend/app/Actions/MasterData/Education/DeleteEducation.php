<?php

namespace App\Actions\MasterData\Education;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Education;
use Illuminate\Support\Facades\DB;

final class DeleteEducation
{
    public function __construct(private readonly EducationReferences $references) {}

    public function handle(Education $education): void
    {
        DB::transaction(function () use ($education): void {
            $locked = Education::query()->lockForUpdate()->findOrFail($education->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Pendidikan masih digunakan pada data pasien, dokter, atau pegawai.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
