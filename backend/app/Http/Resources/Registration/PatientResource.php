<?php

namespace App\Http\Resources\Registration;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PatientResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Patient $patient */
        $patient = $this->resource;
        $person = $this->whenLoaded('person');
        $guarantor = $this->whenLoaded('guarantor');

        $personModel = $person instanceof MasterPersonIndex ? $person : null;
        $guarantorModel = $guarantor instanceof Guarantor ? $guarantor : null;

        $rawNik = $personModel?->no_ktp !== null ? (string) $personModel->no_ktp : null;
        $maskedNik = null;
        if ($rawNik !== null && $rawNik !== '') {
            $visible = min(4, strlen($rawNik));
            $maskedNik = substr($rawNik, 0, $visible).str_repeat('*', max(0, strlen($rawNik) - $visible));
        }

        $registeredDate = $patient->created_at?->format('Y-m-d');

        return [
            'id' => $patient->id,
            'person_id' => $patient->id_mpi,
            'medical_record_number' => $patient->no_rm,
            'nik' => $rawNik,
            'nik_masked' => $maskedNik,
            'ihs_number' => $personModel?->ihs_id,
            'name' => $personModel?->nama,
            'birth_place' => $personModel?->tempat_lahir,
            'birth_date' => $personModel?->tgl_lahir?->format('Y-m-d'),
            'gender' => $personModel?->gender,
            'phone' => $personModel?->no_hp,
            'address' => $personModel?->alamat,
            'hak_kelas' => $personModel?->hak_kelas,
            'guarantor' => $guarantorModel !== null ? [
                'id' => $guarantorModel->id,
                'name' => $guarantorModel->jenis_asuransi,
                'type' => $guarantorModel->type?->value,
            ] : null,
            'registered_at' => $registeredDate,
            'is_active' => $patient->status === ActiveFlag::Active,
        ];
    }
}
