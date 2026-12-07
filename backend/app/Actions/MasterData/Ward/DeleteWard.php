<?php

namespace App\Actions\MasterData\Ward;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Ward;
use Illuminate\Support\Facades\DB;

final class DeleteWard
{
    public function __construct(private readonly WardReferences $references) {}

    public function handle(Ward $ward): void
    {
        DB::transaction(function () use ($ward): void {
            $locked = Ward::query()->lockForUpdate()->findOrFail($ward->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Bangsal masih digunakan pada data kamar atau ruang. Gunakan bangsal lain atau arsipkan kamar terkait terlebih dahulu.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
