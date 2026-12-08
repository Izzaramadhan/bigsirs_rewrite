<?php

namespace App\Http\Requests\MasterData\ServiceType;

use App\Http\Requests\LookupRequest;

final class ListServiceTypeOptionsRequest extends LookupRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:45'],
        ];
    }

    protected function sorts(): array
    {
        return ['name' => 'nama'];
    }

    protected function searchColumns(): array
    {
        return ['nama', 'tipe'];
    }
}
