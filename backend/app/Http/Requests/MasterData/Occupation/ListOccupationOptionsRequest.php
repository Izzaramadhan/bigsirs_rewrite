<?php

namespace App\Http\Requests\MasterData\Occupation;

use App\Http\Requests\LookupRequest;

final class ListOccupationOptionsRequest extends LookupRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:50'],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'pekerjaan'];
    }

    protected function searchColumns(): array
    {
        return ['pekerjaan'];
    }
}
