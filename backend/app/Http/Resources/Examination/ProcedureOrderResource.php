<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\Odontogram;
use App\Models\Examination\ProcedureOrder;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MedicalProcedure;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProcedureOrderResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var ProcedureOrder $order */
        $order = $this->resource;

        $procLoaded = $this->whenLoaded('procedure');
        $procedure = $procLoaded instanceof MedicalProcedure ? $procLoaded : null;

        $odoLoaded = $this->whenLoaded('odontogram');
        $odontogram = $odoLoaded instanceof Odontogram ? $odoLoaded : null;

        $qty = max(1, (int) ($order->qty ?? 1));
        $unitPrice = max(0, $procedure !== null ? (int) ($procedure->harga ?? 0) : 0);
        $discount = max(0, (int) ($order->diskon ?? 0));
        $subtotal = max(0, ($unitPrice * $qty) - $discount);

        $actors = [];
        $doctorActorId = null;
        $doctorActorName = '';
        $paramedicActorId = null;
        $paramedicActorName = '';

        if ($order->relationLoaded('medicalFees')) {
            foreach ($order->medicalFees as $fee) {
                if ((int) $fee->status !== 1) {
                    continue;
                }
                $emp = $fee->actor;
                if (! $emp instanceof Employee) {
                    continue;
                }
                $empPerson = $emp->relationLoaded('person') ? $emp->person : null;
                $empPos = $emp->relationLoaded('position') ? $emp->position : null;
                $empName = $empPerson !== null ? (string) ($empPerson->nama ?? '') : '';
                $posName = $empPos !== null ? (string) ($empPos->jabatan ?? '') : '';

                $actors[] = [
                    'id' => $fee->id,
                    'employee_id' => $emp->id,
                    'name' => $empName,
                    'position' => $posName,
                ];

                if (preg_match('/dokter|drg|sp\./i', $posName) === 1 && $doctorActorId === null) {
                    $doctorActorId = $emp->id;
                    $doctorActorName = $empName;
                } elseif ($paramedicActorId === null) {
                    $paramedicActorId = $emp->id;
                    $paramedicActorName = $empName;
                }
            }
        }

        $isBilled = false;
        if ($order->relationLoaded('billingDetails')) {
            $isBilled = $order->billingDetails->contains(
                static fn ($bd): bool => (int) ($bd->status ?? 0) === 1,
            );
        }

        return [
            'id' => $order->id,
            'visit_id' => $order->id_visit,
            'procedure_id' => $order->id_tindakan,
            'code' => $procedure->kode ?? '',
            'name' => $procedure->nama ?? '',
            'unit' => $procedure->satuan,
            'group' => $order->group,
            'odontogram_id' => $order->id_odontogram,
            'tooth_number' => $odontogram?->no_gigi,
            'qty' => $qty,
            'tariff' => $unitPrice,
            'price' => $unitPrice,
            'discount' => $discount,
            'subtotal' => $subtotal,
            'notes' => (string) ($order->keterangan ?? ''),
            'actors' => $actors,
            'paramedic_id' => $paramedicActorId,
            'paramedic_name' => $paramedicActorName,
            'doctor_employee_id' => $doctorActorId,
            'doctor_name' => $doctorActorName,
            'is_billed' => $isBilled,
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
