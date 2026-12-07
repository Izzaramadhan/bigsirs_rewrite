<?php

namespace App\Actions\MasterData\FollowUpHandling;

use App\Models\MasterData\FollowUpHandling;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveFollowUpHandling
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?FollowUpHandling $followUpHandling = null): FollowUpHandling
    {
        return DB::transaction(function () use ($columns, $followUpHandling): FollowUpHandling {
            $locked = $followUpHandling === null
                ? null
                : FollowUpHandling::query()->lockForUpdate()->findOrFail($followUpHandling->id);

            $targetName = array_key_exists('nama', $columns) ? $columns['nama'] : $locked?->nama;
            if (is_string($targetName) && $targetName !== '') {
                $nameQuery = FollowUpHandling::query()->whereRaw('LOWER(nama) = LOWER(?)', [$targetName]);
                if ($locked !== null) {
                    $nameQuery->whereKeyNot($locked->id);
                }

                if ($nameQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['name' => 'Nama penanganan lanjutan sudah digunakan.']);
                }
            }

            $record = $locked ?? new FollowUpHandling([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }
}
