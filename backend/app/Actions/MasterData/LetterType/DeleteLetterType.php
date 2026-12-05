<?php

namespace App\Actions\MasterData\LetterType;

use App\Enums\ActiveFlag;
use App\Models\MasterData\LetterType;
use Illuminate\Support\Facades\DB;

final class DeleteLetterType
{
    public function handle(LetterType $letterType): void
    {
        DB::transaction(function () use ($letterType): void {
            $locked = LetterType::query()->lockForUpdate()->findOrFail($letterType->id);

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
