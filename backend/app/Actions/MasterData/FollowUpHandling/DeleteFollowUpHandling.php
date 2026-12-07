<?php

namespace App\Actions\MasterData\FollowUpHandling;

use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\FollowUpHandling;
use Illuminate\Support\Facades\DB;

final class DeleteFollowUpHandling
{
    public function __construct(private readonly FollowUpHandlingReferences $references) {}

    public function handle(FollowUpHandling $followUpHandling): void
    {
        DB::transaction(function () use ($followUpHandling): void {
            $locked = FollowUpHandling::query()->lockForUpdate()->findOrFail($followUpHandling->id);

            if ($this->references->exist($locked->id)) {
                throw new BusinessRuleException('Penanganan lanjutan masih digunakan pada data kunjungan pasien. Hapus atau ubah kunjungan terkait terlebih dahulu.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }
}
