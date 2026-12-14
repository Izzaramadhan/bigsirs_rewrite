<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Http\Requests\Examination\ListExaminationsRequest;
use App\Models\Admission\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ListExaminations
{
    /** @return LengthAwarePaginator<int, Visit> */
    public function handle(ListExaminationsRequest $request): LengthAwarePaginator
    {
        // Join trx_antrian lewat ID antrean aktif terbaru per visit agar setiap baris trx_visit 1:1
        // dan pengurutan kolom join tidak memicu error MySQL 5.7 3065 akibat DISTINCT.
        $query = Visit::query()
            ->join('trx_admisi', function ($join): void {
                $join->on('trx_admisi.id', '=', 'trx_visit.id_admisi')
                    ->whereNull('trx_admisi.deleted_at')
                    ->where('trx_admisi.status', '=', ActiveFlag::Active->value);
            })
            ->leftJoin('ref_pasien', 'ref_pasien.id', '=', 'trx_admisi.id_pasien')
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->leftJoin('ref_jenis_asuransi', 'ref_jenis_asuransi.id', '=', 'trx_admisi.id_jenis_asuransi')
            ->leftJoin('ref_poliklinik', 'ref_poliklinik.id', '=', 'trx_visit.id_poliklinik')
            ->leftJoin('ref_dokter', 'ref_dokter.id', '=', 'trx_visit.id_dokter')
            ->leftJoin('master_person_index as doctor_person', 'doctor_person.id', '=', 'ref_dokter.id_mpi')
            ->leftJoin(
                'trx_antrian',
                'trx_antrian.id',
                '=',
                DB::raw("(SELECT MAX(tq.id) FROM trx_antrian tq WHERE tq.id_visit = trx_visit.id AND tq.status = '".ActiveFlag::Active->value."' AND tq.deleted_at IS NULL)"),
            )
            ->select('trx_visit.*')
            ->where('trx_visit.status', 1)
            ->where('trx_visit.id_admisi', '>', 0)
            ->whereHas('admission', static fn (Builder $q): Builder => $q->where('status', ActiveFlag::Active->value))
            ->with(VisitFinder::listRelations());

        return $request->paginate($query);
    }
}
