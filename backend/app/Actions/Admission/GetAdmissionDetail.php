<?php

namespace App\Actions\Admission;

use App\Models\Admission\Admission;
use App\Models\Registration\Patient;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class GetAdmissionDetail
{
    public function handle(int $admissionId): Admission
    {
        $admission = Admission::query()
            ->with([
                ...QueueNumberAllocator::detailRelations(includeArchivedPatient: true),
                'visits:id,id_admisi,status_dilayani,cek_farmasi,cek_billing,waktu_selesai_periksa,status,deleted_at',
            ])
            ->whereKey($admissionId)
            ->first();

        if (! $admission instanceof Admission || ! $admission->patient instanceof Patient || $admission->patient->person === null) {
            throw new NotFoundHttpException('Data admisi tidak ditemukan.');
        }

        return $admission;
    }
}
