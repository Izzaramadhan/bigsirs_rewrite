<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Http\Requests\Admission\ListAdmissionsRequest;
use App\Models\Admission\Admission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListAdmissions
{
    /** @return LengthAwarePaginator<int, Admission> */
    public function handle(ListAdmissionsRequest $request): LengthAwarePaginator
    {
        $query = Admission::query()
            ->leftJoin('ref_pasien', 'ref_pasien.id', '=', 'trx_admisi.id_pasien')
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->leftJoin('ref_jenis_asuransi', 'ref_jenis_asuransi.id', '=', 'trx_admisi.id_jenis_asuransi')
            ->select('trx_admisi.*')
            ->where('trx_admisi.status', ActiveFlag::Active->value)
            ->with(QueueNumberAllocator::detailRelations());

        return $request->paginate($query);
    }
}
