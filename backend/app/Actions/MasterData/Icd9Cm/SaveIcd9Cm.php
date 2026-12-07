<?php

namespace App\Actions\MasterData\Icd9Cm;

use App\Enums\DeletedMarker;
use App\Models\MasterData\Icd9Cm;
use App\Models\Scopes\NotDeletedScope;
use App\Support\Editor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class SaveIcd9Cm
{
    /** @param array<string, mixed> $columns */
    public function handle(array $columns, ?Icd9Cm $icd9Cm = null): Icd9Cm
    {
        return DB::transaction(function () use ($columns, $icd9Cm): Icd9Cm {
            $locked = $icd9Cm === null
                ? null
                : Icd9Cm::query()->lockForUpdate()->findOrFail($icd9Cm->id);

            $previousCode = $locked?->kode;
            $targetCode = array_key_exists('kode', $columns) ? $columns['kode'] : $locked?->kode;

            if (is_string($targetCode) && $targetCode !== '') {
                $codeQuery = Icd9Cm::query()->whereRaw('LOWER(kode) = LOWER(?)', [$targetCode]);
                if ($locked !== null) {
                    $codeQuery->whereKeyNot($locked->id);
                }

                if ($codeQuery->lockForUpdate()->first(['id']) !== null) {
                    throw ValidationException::withMessages(['code' => 'Kode ICD-9 sudah digunakan.']);
                }
            }

            $record = $locked ?? new Icd9Cm([
                'status' => 1,
            ]);
            $record->fill($columns)->save();

            if (
                $locked !== null
                && $previousCode !== null
                && $previousCode !== ''
                && $record->kode !== ''
                && $previousCode !== $record->kode
                && Schema::hasTable('ref_tarif_tindakan')
            ) {
                $procedureQuery = DB::table('ref_tarif_tindakan')->where('icd9_code', $previousCode);
                NotDeletedScope::constrain($procedureQuery, 'deleted_at', DeletedMarker::ZeroDate);
                $procedureQuery->lockForUpdate()->update([
                    'icd9_code' => $record->kode,
                    'id_user' => Editor::id(),
                    'updated_at' => $record->freshTimestampString(),
                ]);
            }

            return $record->refresh();
        }, 5);
    }
}
