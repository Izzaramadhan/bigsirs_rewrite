<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class ListPharmacyDispensingStaff
{
    public function __construct(private readonly PharmacyAuthorizer $authorizer) {}

    /** @return LengthAwarePaginator<int, Employee> */
    public function handle(Request $request, User $actor): LengthAwarePaginator
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_READ);

        $search = trim((string) $request->query('search', ''));
        $perPage = max(1, min(100, (int) $request->integer('per_page', 50)));

        $query = Employee::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pegawai.id_mpi')
            ->select([
                'ref_pegawai.id',
                'ref_pegawai.id_mpi',
                'ref_pegawai.nip',
                'ref_pegawai.id_jabatan',
                'ref_pegawai.status',
            ])
            ->with([
                'person:id,nama',
                'position:id,kode,jabatan,status',
            ])
            ->where('ref_pegawai.status', ActiveFlag::Active->value)
            ->whereHas('position', static function (Builder $pos): void {
                $pos->where('status', ActiveFlag::Active->value)
                    ->where(static function (Builder $match): void {
                        $match->whereIn('kode', ['APT', 'JBT-APT', 'AA', 'JBT-AA', 'TTK'])
                            ->orWhereRaw("LOWER(jabatan) LIKE '%apoteker%'")
                            ->orWhereRaw("LOWER(jabatan) LIKE '%asisten apoteker%'")
                            ->orWhereRaw("LOWER(jabatan) LIKE '%teknis kefarmasian%'");
                    });
            });

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(static function (Builder $q) use ($term): void {
                $q->where('master_person_index.nama', 'like', $term)
                    ->orWhere('ref_pegawai.nip', 'like', $term)
                    ->orWhereHas('position', static function (Builder $pos) use ($term): void {
                        $pos->where('jabatan', 'like', $term);
                    });
            });
        }

        return $query
            ->orderBy('master_person_index.nama')
            ->orderBy('ref_pegawai.id')
            ->paginate($perPage);
    }
}
