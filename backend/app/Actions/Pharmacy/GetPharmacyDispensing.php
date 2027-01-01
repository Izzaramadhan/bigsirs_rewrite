<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Models\User;

final class GetPharmacyDispensing
{
    public function __construct(
        private readonly PharmacyOrderFinder $finder,
        private readonly PharmacyAuthorizer $authorizer,
    ) {}

    /**
     * Memuat status penyerahan obat terbaru untuk satu order resep (operasi baca murni).
     *
     * @return array<string, mixed>
     */
    public function handle(int $orderId, User $actor, bool $idempotentReplay = false): array
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_READ);

        $order = $this->finder->findActiveOrderOrFail($orderId);
        $order->load([
            'examinationState',
            'dispensingStaffEmployee:id,id_mpi,nip,id_jabatan,status',
            'dispensingStaffEmployee.person:id,nama',
            'dispensingStaffEmployee.position:id,kode,jabatan',
            'visit:id,id_admisi,id_poliklinik,status,deleted_at',
            'visit.admission:id,id_pasien,status,deleted_at',
            'visit.admission.patient:id,id_mpi,no_rm,status,deleted_at',
            'visit.admission.patient.person:id,nama',
            'details' => static function ($query): void {
                $query->where('status', 1)->orderBy('id');
            },
        ]);

        return [
            'order' => $order,
            'access' => $this->finder->evaluateDispensingAccess($order, $actor),
            'idempotent_replay' => $idempotentReplay,
        ];
    }
}
