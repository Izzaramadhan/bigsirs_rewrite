<?php

namespace App\Actions\Registration;

use App\Http\Requests\Registration\ListPatientsRequest;
use App\Models\Registration\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ListPatients
{
    /**
     * @return LengthAwarePaginator<int, Patient>
     */
    public function handle(ListPatientsRequest $request): LengthAwarePaginator
    {
        return $request->paginate(
            Patient::query()->with([
                'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,no_hp,alamat,ihs_id,hak_kelas,deleted_at',
                'guarantor:id,jenis_asuransi,type',
            ]),
        );
    }
}
