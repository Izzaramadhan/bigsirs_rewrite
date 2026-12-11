<?php

namespace App\Http\Resources\Examination;

use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientIcd9;
use App\Models\MasterData\Icd9Cm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PatientIcd9Resource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PatientIcd9 $record */
        $record = $this->resource;

        $icd9Loaded = $this->whenLoaded('icd9');
        $icd9 = $icd9Loaded instanceof Icd9Cm ? $icd9Loaded : null;

        $odoLoaded = $this->whenLoaded('odontogram');
        $odontogram = $odoLoaded instanceof Odontogram ? $odoLoaded : null;

        return [
            'id' => $record->id,
            'visit_id' => $record->id_visit,
            'icd9_id' => $record->id_icd_9,
            'code' => $icd9->kode ?? '',
            'name' => $icd9->nama ?? '',
            'group' => $record->group,
            'odontogram_id' => $record->id_odontogram > 0 ? $record->id_odontogram : null,
            'tooth_number' => $odontogram?->no_gigi,
            'created_at' => $record->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
