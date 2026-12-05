<?php

namespace App\Actions\MasterData\Regency;

use App\Enums\DeletedMarker;
use App\Exceptions\BusinessRuleException;
use App\Models\MasterData\Regency;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class DeleteRegency
{
    public function handle(Regency $regency): void
    {
        DB::transaction(function () use ($regency): void {
            $locked = Regency::query()->lockForUpdate()->findOrFail($regency->id);

            if ($this->hasReferences($locked->id)) {
                throw new BusinessRuleException('Kabupaten/kota masih digunakan pada data kecamatan atau data SIMRS terkait.');
            }

            $locked->update(['status' => 0]);
            $locked->delete();
        }, 5);
    }

    private function hasReferences(string $id): bool
    {
        foreach ([
            'ref_kecamatan' => DeletedMarker::ZeroDate,
            'master_person_index' => DeletedMarker::ZeroDate,
            'ref_rumah_sakit' => DeletedMarker::ZeroDate,
            'tbl_profile' => DeletedMarker::None,
        ] as $table => $marker) {
            // Dump SIMRS berisi tabel terkait. SQLite hanya memuat migration.
            if (! Schema::hasTable($table)) {
                continue;
            }

            $query = DB::table($table)->where('id_kabupaten', $id);
            NotDeletedScope::constrain($query, 'deleted_at', $marker);

            if ($query->lockForUpdate()->first(['id_kabupaten']) !== null) {
                return true;
            }
        }

        return false;
    }
}
