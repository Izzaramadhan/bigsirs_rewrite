<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Enums\ActiveFlag;
use App\Http\Requests\ListRequest;
use App\Http\Requests\MasterData\Employee\ListEmployeeOptionsRequest;
use App\Models\MasterData\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

final class EmployeeOptionsController
{
    private const LIKE_ESCAPE = '!';

    private const DEFAULT_PER_PAGE = 50;

    public function __invoke(ListEmployeeOptionsRequest $request): JsonResponse
    {
        $selectedIds = $request->selectedIds();
        $query = Employee::query()
            ->leftJoin('master_person_index', 'master_person_index.id', '=', 'ref_pegawai.id_mpi')
            ->select('ref_pegawai.id', 'ref_pegawai.id_mpi', 'ref_pegawai.nip', 'ref_pegawai.id_jabatan', 'ref_pegawai.status')
            ->with([
                'person:id,nama',
                'position:id,kode,jabatan',
            ])
            ->orderBy('master_person_index.nama')
            ->orderBy('ref_pegawai.id');

        if ($request->has('is_active') && $request->validated('is_active') !== null) {
            $flag = $request->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
            if ($selectedIds !== []) {
                $query->where(function (Builder $where) use ($flag, $selectedIds): void {
                    $where->where('ref_pegawai.status', $flag)
                        ->orWhereIn('ref_pegawai.id', $selectedIds);
                });
            } else {
                $query->where('ref_pegawai.status', $flag);
            }
        } elseif ($selectedIds !== []) {
            $query->where(function (Builder $where) use ($selectedIds): void {
                $where->where('ref_pegawai.status', ActiveFlag::Active)
                    ->orWhereIn('ref_pegawai.id', $selectedIds);
            });
        } else {
            $query->where('ref_pegawai.status', ActiveFlag::Active);
        }

        $positionId = $request->validated('position_id');
        if ($positionId !== null) {
            $query->where('ref_pegawai.id_jabatan', $positionId);
        }

        $term = trim((string) $request->validated('search'));
        if ($term !== '') {
            $escape = self::LIKE_ESCAPE;
            $pattern = '%'.str_replace([$escape, '%', '_'], [$escape.$escape, $escape.'%', $escape.'_'], $term).'%';
            $grammar = $query->getQuery()->getGrammar();

            $query->where(function (Builder $where) use ($grammar, $pattern, $escape): void {
                $where->whereRaw($grammar->wrap('master_person_index.nama')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereRaw($grammar->wrap('ref_pegawai.nip')." LIKE ? ESCAPE '{$escape}'", [$pattern])
                    ->orWhereHas('position', function (Builder $position) use ($grammar, $pattern, $escape): void {
                        $position->whereRaw($grammar->wrap($position->qualifyColumn('jabatan'))." LIKE ? ESCAPE '{$escape}'", [$pattern]);
                    });
            });
        }

        $perPage = $request->has('per_page')
            ? min($request->integer('per_page'), ListRequest::MAX_PER_PAGE)
            : self::DEFAULT_PER_PAGE;

        $employees = $query->paginate($perPage)
            ->through(static fn (Employee $employee): array => [
                'id' => $employee->id,
                'code' => $employee->nip,
                'name' => $employee->person?->nama,
                'position_id' => $employee->id_jabatan,
                'profession' => $employee->position?->jabatan,
                'position' => $employee->position === null ? null : [
                    'id' => $employee->position->id,
                    'code' => $employee->position->kode,
                    'name' => $employee->position->jabatan,
                ],
                'is_active' => $employee->status === ActiveFlag::Active,
            ]);

        return response()->json([
            'data' => $employees->items(),
            'meta' => [
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
                'per_page' => $employees->perPage(),
                'total' => $employees->total(),
            ],
        ]);
    }
}
