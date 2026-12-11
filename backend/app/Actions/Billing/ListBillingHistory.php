<?php

namespace App\Actions\Billing;

use App\Enums\ActiveFlag;
use App\Enums\PolyclinicServiceType;
use App\Http\Requests\Billing\ListBillingHistoryRequest;
use App\Models\Billing\BillingPayment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Mengambil riwayat pembayaran dan pembalikan pembayaran kasir rawat jalan dari database.
 */
final class ListBillingHistory
{
    /** @return LengthAwarePaginator<int, BillingPayment> */
    public function handle(ListBillingHistoryRequest $request): LengthAwarePaginator
    {
        $query = BillingPayment::query()
            ->join('trx_visit', function ($join): void {
                $join->on('trx_visit.id', '=', 'billing_payments.id_visit')
                    ->where('trx_visit.status', '=', 1);
            })
            ->join('trx_admisi', function ($join): void {
                $join->on('trx_admisi.id', '=', 'trx_visit.id_admisi')
                    ->whereNull('trx_admisi.deleted_at')
                    ->where('trx_admisi.status', '=', ActiveFlag::Active->value);
            })
            ->join('ref_poliklinik', function ($join): void {
                $join->on('ref_poliklinik.id', '=', 'trx_visit.id_poliklinik')
                    ->where('ref_poliklinik.jenis', '=', PolyclinicServiceType::RawatJalan->value);
            })
            ->leftJoin('trx_billing', 'trx_billing.id', '=', 'billing_payments.id_billing')
            ->leftJoin('ref_pasien', 'ref_pasien.id', '=', 'trx_admisi.id_pasien')
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->select([
                'billing_payments.*',
                'master_person_index.nama as patient_name',
                'ref_pasien.no_rm as medical_record_number',
                'ref_poliklinik.nama as polyclinic',
                'trx_billing.no_invoice as invoice_number',
                'trx_billing.status_lunas as billing_status_lunas',
            ]);

        return $request->paginate($query);
    }
}
