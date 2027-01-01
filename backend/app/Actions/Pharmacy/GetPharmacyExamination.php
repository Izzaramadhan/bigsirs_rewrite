<?php

namespace App\Actions\Pharmacy;

use App\Actions\Pharmacy\Support\PharmacyAuthorizer;
use App\Actions\Pharmacy\Support\PharmacyOrderFinder;
use App\Models\Examination\PrescriptionOrder;
use App\Models\User;

final class GetPharmacyExamination
{
    public function __construct(
        private readonly PharmacyOrderFinder $finder,
        private readonly PharmacyAuthorizer $authorizer,
    ) {}

    /**
     * Memuat detail pemeriksaan resep secara baca-saja (tidak mengubah status, stok, maupun kunci kunjungan).
     *
     * @return array{
     *     order: PrescriptionOrder,
     *     access: array<string, mixed>,
     *     allergy: array{status: 'recorded'|'none'|'unknown', text: string},
     *     sep_number: string|null,
     *     address: string|null
     * }
     */
    public function handle(int $orderId, User $actor): array
    {
        $this->authorizer->authorize($actor, PharmacyAuthorizer::OP_READ);

        $order = $this->finder->findActiveOrderOrFail($orderId);
        $order->load(PharmacyOrderFinder::detailRelations());

        $person = $order->visit?->admission?->patient?->person;
        $visitId = (int) $order->id_visit;

        return [
            'order' => $order,
            'access' => $this->finder->evaluateAccess($order, $actor),
            'allergy' => PharmacyOrderFinder::resolveAllergyPanel($order->visit),
            'sep_number' => PharmacyOrderFinder::resolveSepNumber($visitId),
            'address' => PharmacyOrderFinder::formatFullAddress($person),
        ];
    }
}
