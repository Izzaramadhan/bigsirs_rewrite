<?php

namespace App\Actions\Registration;

use App\Http\Requests\Registration\ListPatientsRequest;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\Registration\Patient;
use App\Models\Scopes\NotDeletedScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class SearchPatients
{
    /**
     * @param  array{q?: string|null, birth_date?: string|null, guarantor_id?: int|null, per_page?: int|null, page?: int|null}  $filters
     * @return LengthAwarePaginator<int, Patient>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        $perPage = max(1, min(50, (int) ($filters['per_page'] ?? 15)));
        $page = isset($filters['page']) ? max(1, (int) $filters['page']) : 1;

        $query = Patient::query()
            ->select('ref_pasien.*')
            ->join('master_person_index', 'master_person_index.id', '=', 'ref_pasien.id_mpi')
            ->with([
                'person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,no_hp,alamat,ihs_id,hak_kelas,deleted_at',
                'guarantor:id,jenis_asuransi,type',
            ])
            ->where('ref_pasien.status', '1')
            ->where(function (Builder $sub): void {
                NotDeletedScope::constrain(
                    $sub->getQuery(),
                    'master_person_index.deleted_at',
                    (new MasterPersonIndex)->deletedMarker(),
                );
            });

        $keyword = isset($filters['q']) ? trim((string) $filters['q']) : '';
        if ($keyword !== '') {
            ListPatientsRequest::applyPatientKeywordFilter($query, $keyword);
        }

        $birthDate = isset($filters['birth_date']) ? trim((string) $filters['birth_date']) : '';
        if ($birthDate !== '') {
            $query->whereDate('master_person_index.tgl_lahir', $birthDate);
        }

        if (isset($filters['guarantor_id'])) {
            $query->where('ref_pasien.id_jenis_asuransi', (int) $filters['guarantor_id']);
        }

        return $query
            ->orderByDesc('ref_pasien.id')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();
    }
}
