<?php

namespace App\Actions\Pharmacy;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Http\Requests\Pharmacy\ListPharmaciesRequest;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class ListPharmacies
{
    /** @return LengthAwarePaginator<int, PrescriptionOrder> */
    public function handle(ListPharmaciesRequest $request): LengthAwarePaginator
    {
        return $request->paginate($this->buildQuery());
    }

    /** @return Builder<PrescriptionOrder> */
    public function buildQuery(): Builder
    {
        // Join trx_antrian lewat ID antrean aktif terbaru per visit agar setiap baris
        // trx_resep tetap 1:1 dan MySQL 5.7 strict tidak memicu error 3065 akibat DISTINCT.
        // Tidak membatasi jenis poli (Rawat Jalan & IGD tercakup) maupun syarat lunas/selesai.
        return PrescriptionOrder::query()
            ->join('trx_visit', function ($join): void {
                $join->on('trx_visit.id', '=', 'trx_resep.id_visit')
                    ->where('trx_visit.status', '=', 1)
                    ->where('trx_visit.id_admisi', '>', 0);
                NotDeletedScope::constrain($join, 'trx_visit.deleted_at', DeletedMarker::ZeroDate);
            })
            ->join('trx_admisi', function ($join): void {
                $join->on('trx_admisi.id', '=', 'trx_visit.id_admisi')
                    ->whereNull('trx_admisi.deleted_at')
                    ->where('trx_admisi.status', '=', ActiveFlag::Active->value);
            })
            ->leftJoin('ref_pasien', 'ref_pasien.id', '=', 'trx_admisi.id_pasien')
            ->leftJoin('master_person_index as patient_person', 'patient_person.id', '=', 'ref_pasien.id_mpi')
            ->leftJoin('ref_jenis_asuransi', 'ref_jenis_asuransi.id', '=', 'trx_admisi.id_jenis_asuransi')
            ->leftJoin('ref_poliklinik', 'ref_poliklinik.id', '=', 'trx_visit.id_poliklinik')
            ->leftJoin('ref_dokter as sender_doctor', 'sender_doctor.id', '=', 'trx_resep.dokter_pengirim')
            ->leftJoin('master_person_index as sender_doctor_person', 'sender_doctor_person.id', '=', 'sender_doctor.id_mpi')
            ->leftJoin(
                'trx_antrian',
                'trx_antrian.id',
                '=',
                DB::raw("(SELECT MAX(tq.id) FROM trx_antrian tq WHERE tq.id_visit = trx_visit.id AND tq.status = '".ActiveFlag::Active->value."' AND tq.deleted_at IS NULL)"),
            )
            ->select([
                'trx_resep.*',
                'trx_antrian.no_antrian as active_queue_number',
            ])
            ->where('trx_resep.status', 1)
            ->with([
                'visit:id,id_admisi,id_poliklinik,id_dokter,status,deleted_at',
                'visit.polyclinic:id,kode,nama,jenis,status',
                'visit.admission:id,id_pasien,id_jenis_asuransi,waktu_admisi,created_at,status,deleted_at',
                'visit.admission.patient:id,id_mpi,no_rm,status,deleted_at',
                'visit.admission.patient.person:id,nama,gender,tgl_lahir',
                'visit.admission.guarantor:id,jenis_asuransi,type',
                'senderDoctor:id,id_mpi,status',
                'senderDoctor.person:id,nama',
            ]);
    }
}
