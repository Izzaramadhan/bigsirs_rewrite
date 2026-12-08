<?php

namespace App\Http\Controllers\Api\V1\MasterData;

use App\Http\Requests\MasterData\Bed\ListBedOptionsRequest;
use App\Http\Resources\LookupCollection;
use App\Http\Resources\MasterData\BedOptionResource;
use App\Models\MasterData\Bed;
use Illuminate\Http\JsonResponse;

final class BedOptionsController
{
    public function __invoke(ListBedOptionsRequest $request): JsonResponse
    {
        $query = Bed::query()
            ->with([
                'room:id,id_bangsal,id_kelas,kode,nama',
                'room.ward:id,id_lantai,kode,nama',
                'room.ward.floor:id,id_gedung,nama',
                'room.ward.floor.building:id,nama',
                'room.roomClass:id,kode,nama',
            ])
            ->select(['id', 'id_kamar', 'nama', 'deskripsi', 'tersedia', 'status']);

        Bed::selectHasActiveRanapFlag($query);

        return LookupCollection::response($request->paginate($query), BedOptionResource::class, $request);
    }
}
