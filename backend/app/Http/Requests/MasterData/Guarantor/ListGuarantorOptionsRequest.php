<?php

namespace App\Http\Requests\MasterData\Guarantor;

use App\Http\Requests\LookupRequest;

final class ListGuarantorOptionsRequest extends LookupRequest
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
        return ['name' => 'jenis_asuransi'];
    }

    protected function searchColumns(): array
    {
        return ['jenis_asuransi', 'kode'];
    }
}
