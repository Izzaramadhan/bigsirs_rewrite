<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Enums\ActiveFlag;
use App\Models\Examination\PrescriptionOrder;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class GetPharmacyOrderHistory
{
    public function __construct(
        private readonly PharmacyOrderFinder $finder,
        private readonly PharmacyAuthorizer $authorizer,
    ) {}

    /**
     * Memuat riwayat resep pasien yang terhubung ke order aktif di server (dipaginasi & tanpa ID pasien bebas dari klien).
     *
     * @return LengthAwarePaginator<int, PrescriptionOrder>
     */
    public function handle(int $orderId, User $actor, int $perPage = 10): LengthAwarePaginator
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_READ);

        $order = $this->finder->findActiveOrderOrFail($orderId);
        $order->loadMissing('visit.admission:id,id_pasien,status');

        $admission = $order->visit?->admission;
        $patientId = $admission !== null ? (int) $admission->id_pasien : 0;
        $safePerPage = max(1, min(50, $perPage));

        if ($patientId <= 0) {
            return PrescriptionOrder::query()
                ->whereRaw('1 = 0')
                ->paginate($safePerPage);
        }

        return PrescriptionOrder::query()
            ->where('status', 1)
            ->whereKeyNot($order->id)
            ->whereHas('visit', static function (Builder $visitQuery) use ($patientId): void {
                $visitQuery->where('status', 1)
                    ->where('id_admisi', '>', 0)
                    ->whereHas('admission', static function (Builder $admQuery) use ($patientId): void {
                        $admQuery->where('id_pasien', $patientId)
                            ->where('status', ActiveFlag::Active->value);
                    });
            })
            ->with([
                'visit:id,id_admisi,id_poliklinik,id_dokter,status,deleted_at',
                'visit.polyclinic:id,kode,nama',
                'senderDoctor:id,id_mpi',
                'senderDoctor.person:id,nama',
                'details.compound',
                'details.stockLog:id,id_lgs_faktur_detail,harga_jual',
                'details.stockLog.invoiceDetail:id,id_obat',
                'details.stockLog.invoiceDetail.medicine:id,kode,nama,id_satuan_obat,harga_jual',
                'details.stockLog.invoiceDetail.medicine.unit:id,nama',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($safePerPage);
    }
}
