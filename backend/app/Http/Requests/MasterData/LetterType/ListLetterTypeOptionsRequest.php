<?php

namespace App\Http\Requests\MasterData\LetterType;

use App\Http\Requests\LookupRequest;

final class ListLetterTypeOptionsRequest extends LookupRequest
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
