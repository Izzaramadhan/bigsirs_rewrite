<?php

namespace App\Http\Requests\MasterData\Education;

use App\Http\Requests\LookupRequest;

final class ListEducationOptionsRequest extends LookupRequest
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
        return ['name' => 'pendidikan'];
    }

    protected function searchColumns(): array
    {
        return ['pendidikan'];
    }
}
