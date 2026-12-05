<?php

namespace App\Actions\MasterData\Position;

use App\Enums\ActiveFlag;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Position;
use Illuminate\Support\Facades\DB;

final class DeletePosition
{
    public function __construct(private readonly PositionReferences $references) {}

    public function handle(Position $position): void
    {
        DB::transaction(function () use ($position): void {
            $locked = Position::query()->lockForUpdate()->findOrFail($position->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Jabatan masih digunakan oleh data pegawai. Gunakan fitur nonaktifkan status.');
            }

            $locked->update(['status' => ActiveFlag::Inactive]);
            $locked->delete();
        }, 5);
    }
}
