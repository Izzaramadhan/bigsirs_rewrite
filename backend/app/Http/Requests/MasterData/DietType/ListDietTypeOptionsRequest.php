<?php

namespace App\Http\Requests\MasterData\DietType;

use App\Http\Requests\LookupRequest;

final class ListDietTypeOptionsRequest extends LookupRequest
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
        return ['name' => 'nama'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'deskripsi'];
    }
}
