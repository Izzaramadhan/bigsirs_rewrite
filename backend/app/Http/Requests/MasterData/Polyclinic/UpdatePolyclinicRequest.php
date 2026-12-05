<?php

namespace App\Http\Requests\MasterData\Polyclinic;

use App\Models\MasterData\Polyclinic;

final class UpdatePolyclinicRequest extends PolyclinicFormRequest
{
    protected function currentPolyclinic(): ?Polyclinic
    {
        $polyclinic = $this->route('polyclinic');

        return $polyclinic instanceof Polyclinic ? $polyclinic : null;
    }
}
