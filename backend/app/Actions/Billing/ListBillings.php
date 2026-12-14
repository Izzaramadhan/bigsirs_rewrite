<?php

namespace App\Actions\Billing;

use App\Actions\Billing\Support\BillingSupport;
use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Http\Requests\Billing\ListBillingsRequest;
use App\Models\Admission\Visit;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ListBillings
{
    /** @return LengthAwarePaginator<int, Visit> */
    public function handle(ListBillingsRequest $request): LengthAwarePaginator
    {
        return $request->paginate($this->buildQuery());
    }

    /** @return Builder<Visit> */
    public function buildQuery(): Builder
    {
        // Join trx_antrian lewat ID antrean terbaru per visit agar setiap baris
        // trx_visit tetap 1:1 dan MySQL 5.7 strict tidak melempar error 3065 akibat DISTINCT + ORDER BY kolom join.
        return Visit::query()
            ->join('trx_admisi', function ($join): void {
                $join->on('trx_admisi.id', '=', 'trx_visit.id_admisi')
                    ->whereNull('trx_admisi.deleted_at')
                    ->where('trx_admisi.status', '=', ActiveFlag::Active->value);
            })
            ->join('ref_poliklinik', function ($join): void {
                $join->on('ref_poliklinik.id', '=', 'trx_visit.id_poliklinik')
                    ->where('ref_poliklinik.jenis', '=', PolyclinicServiceType::RawatJalan->value);
            })
            ->leftJoin('ref_pasien', 'ref_pasien.id', '=', 'trx_admisi.id_pasien')
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->leftJoin('ref_jenis_asuransi', 'ref_jenis_asuransi.id', '=', 'trx_admisi.id_jenis_asuransi')
            ->leftJoin(
                'trx_antrian',
                'trx_antrian.id',
                '=',
                DB::raw("(SELECT MAX(tq.id) FROM trx_antrian tq WHERE tq.id_visit = trx_visit.id AND tq.status = '".ActiveFlag::Active->value."' AND tq.deleted_at IS NULL)"),
            )
            ->leftJoin('billing_visit_states', 'billing_visit_states.id_visit', '=', 'trx_visit.id')
            ->select('trx_visit.*')
            ->where('trx_visit.status', 1)
            ->where('trx_visit.id_admisi', '>', 0)
            ->whereHas('admission', static fn (Builder $q): Builder => $q->where('status', ActiveFlag::Active->value))
            ->with(BillingSupport::relations());
    }
}
