<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Doctor\ListDoctorOptionsRequest;
use App\Models\MasterData\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class DoctorOptionsController
{
    private const LIKE_ESCAPE = '!';

    public function __invoke(ListDoctorOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Doctor::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_dokter.id_mpi')
            ->select('ref_dokter.id', 'ref_dokter.id_mpi', 'ref_dokter.id_spesialisasi', 'ref_dokter.no_str', 'ref_dokter.sip', 'ref_dokter.kode_dpjp', 'ref_dokter.status')
            ->with([
                'person:id,nama',
                'specialization:id,kode,nama_spesialisasi,title',
            ])
            ->orderBy('master_person_index.nama')
            ->orderBy('ref_dokter.id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                    $where->where('ref_dokter.status', $flag)
                        ->orWhereIn('ref_dokter.id', $selectedIds);
                });
            } else {
                $query->where('ref_dokter.status', $flag);
            }
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('ref_dokter.status', ActiveFlag::Active)
                    ->orWhereIn('ref_dokter.id', $selectedIds);
            });
        } else {
            $query->where('ref_dokter.status', ActiveFlag::Active);
        }

        $specializationId = $request->validated('specialization_id');
        if ($specializationId !== null) {
            $query->where('ref_dokter.id_spesialisasi', $specializationId);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap('master_person_index.nama')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap('ref_dokter.no_str')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap('ref_dokter.sip')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap('ref_dokter.kode_dpjp')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('specialization', function (Builder $spec) use ($grammar, $pattern, $escape): void {
                        $spec->whereRaw($grammar->wrap($spec->qualifyColumn('nama_spesialisasi'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $perPage = $request->has('per_page') ? $request->integer('per_page') : ListRequest::MAX_PER_PAGE;

        $doctors = $query->paginate($perPage)
            ->through(static fn (Doctor $doctor): array => [
                'id' => $doctor->id,
                'name' => $doctor->person?->nama,
                'specialization_id' => $doctor->id_spesialisasi,
                'specialization_name' => $doctor->specialization?->nama_spesialisasi,
                'specialization' => $doctor->specialization === null ? null : [
                    'id' => $doctor->specialization->id,
                    'code' => $doctor->specialization->kode,
                    'name' => $doctor->specialization->nama_spesialisasi,
                    'title' => $doctor->specialization->title,
                ],
                'str_number' => $doctor->no_str,
                'sip_number' => $doctor->sip,
                'bpjs_dpjp_code' => $doctor->kode_dpjp,
                'is_active' => $doctor->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $doctors->items(),
            'meta' => [
                'current_page' => $doctors->currentPage(),
                'last_page' => $doctors->lastPage(),
                'per_page' => $doctors->perPage(),
                'total' => $doctors->total(),
            ],
        ]);
    }
}
