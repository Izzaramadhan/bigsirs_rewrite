<?php

namespace App\Actions\Registration;

use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class GetPatientDetail
{
    public function handle(int $patientId): Patient
    {
        $loaded = Patient::query()
            ->with([
                'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,kebangsaan,gol_darah,agama,status_perkawinan,alamat,id_provinsi,id_kabupaten,id_kecamatan,id_kelurahan,kode_pos,no_hp,email,id_pendidikan,id_pekerjaan,ihs_id,hak_kelas,nama_keluarga_dekat,hubungan_keluarga_dekat,nohp_keluarga_dekat,alamat_keluarga_dekat,deleted_at',
                'person.province:id,nama,kode_provinsi',
                'person.regency:id,nama,kode_kabupaten,id_provinsi',
                'person.district:id,nama,kode_kecamatan,id_kabupaten',
                'person.village:id,nama,kode_kelurahan,id_kecamatan',
                'person.education:id,pendidikan',
                'person.occupation:id,pekerjaan',
                'guarantor:id,jenis_asuransi,type,kode',
            ])
            ->whereKey($patientId)
            ->first();

        if (! $loaded instanceof Patient || ! $loaded->person instanceof MasterPersonIndex) {
            throw new NotFoundHttpException('Data pasien tidak ditemukan.');
        }

        return $loaded;
    }
}
