<?php

namespace App\Http\Resources\Registration;

use App\Actions\Admission\QueueNumberAllocator;
use App\Enums\ActiveFlag;
use App\Models\MasterData\District;
use App\Models\MasterData\Education;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Occupation;
use App\Models\MasterData\Province;
use App\Models\MasterData\Regency;
use App\Models\MasterData\Village;
use App\Models\Registration\Patient;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PatientDetailResource extends JsonResource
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

        $province = $personModel !== null && $personModel->relationLoaded('province') ? $personModel->province : null;
        $regency = $personModel !== null && $personModel->relationLoaded('regency') ? $personModel->regency : null;
        $district = $personModel !== null && $personModel->relationLoaded('district') ? $personModel->district : null;
        $village = $personModel !== null && $personModel->relationLoaded('village') ? $personModel->village : null;
        $education = $personModel !== null && $personModel->relationLoaded('education') ? $personModel->education : null;
        $occupation = $personModel !== null && $personModel->relationLoaded('occupation') ? $personModel->occupation : null;

        return [
            'id' => $patient->id,
            'person_id' => $patient->id_mpi,
            'medical_record_number' => $patient->no_rm,
            'nik' => $personModel?->no_ktp !== null ? (string) $personModel->no_ktp : null,
            'ihs_number' => $personModel?->ihs_id,
            'name' => $personModel?->nama,
            'birth_place' => $personModel?->tempat_lahir,
            'birth_date' => $personModel?->tgl_lahir?->format('Y-m-d'),
            'gender' => $personModel?->gender,
            'nationality' => $personModel?->kebangsaan,
            'blood_type' => $personModel?->gol_darah,
            'religion' => $personModel?->agama,
            'marital_status' => $personModel?->status_perkawinan,
            'phone' => $personModel?->no_hp,
            'email' => $personModel?->email,
            'address' => $personModel?->alamat,
            'postal_code' => $personModel?->kode_pos,
            'region' => [
                'province' => $province instanceof Province ? ['id' => $province->id, 'name' => $province->nama] : null,
                'regency' => $regency instanceof Regency ? ['id' => $regency->id, 'name' => $regency->nama] : null,
                'district' => $district instanceof District ? ['id' => $district->id, 'name' => $district->nama] : null,
                'village' => $village instanceof Village ? ['id' => (string) $village->id, 'name' => $village->nama] : null,
            ],
            'education' => $education instanceof Education ? ['id' => $education->id, 'name' => $education->pendidikan] : null,
            'occupation' => $occupation instanceof Occupation ? ['id' => $occupation->id, 'name' => $occupation->pekerjaan] : null,
            'guarantor' => $guarantorModel !== null ? [
                'id' => $guarantorModel->id,
                'name' => $guarantorModel->jenis_asuransi,
                'type' => $guarantorModel->type?->value,
            ] : null,
            'insurance_number' => $patient->no_bpjs === '' ? null : $patient->no_bpjs,
            'hak_kelas' => $personModel?->hak_kelas,
            'allergies' => [
                'status' => $patient->alergi ?? 'tidak',
                'notes' => $patient->ket_alergi === '' ? null : $patient->ket_alergi,
            ],
            'fast_track' => $patient->fast_track === 'ya',
            'patient_category' => $patient->type ?? 'pasien_rs',
            'emergency_contact' => [
                'name' => $personModel?->nama_keluarga_dekat,
                'relationship' => $personModel?->hubungan_keluarga_dekat,
                'phone' => $personModel?->nohp_keluarga_dekat,
                'address' => $personModel?->alamat_keluarga_dekat,
            ],
            'registered_at' => $patient->created_at?->format('Y-m-d H:i:s'),
            'is_active' => $patient->status === ActiveFlag::Active,
            'has_unpaid_bills' => $hasUnpaidBills = app(QueueNumberAllocator::class)->hasUnpaidBilling($patient->id, null, false),
            'unpaid_billing_message' => $hasUnpaidBills
                ? 'Pasien ini belum lunas pembayaran. Silahkan lakukan pembayaran di Billing. Atau silahkan hubungi petugas jika mengalami kesulitan.'
                : null,
        ];
    }
}
