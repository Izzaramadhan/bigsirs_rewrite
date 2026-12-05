<?php

namespace App\Http\Requests\MasterData\ActivityType;

use App\Http\Requests\ListRequest;
use Illuminate\Foundation\Http\FormRequest;

final class ListActivityTypeOptionsRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'exclude_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'parent_id' => ['sometimes', 'nullable', 'string', 'regex:/^(root|[0-9]+)$/'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.ListRequest::MAX_PER_PAGE],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->query('exclude_id') === '' || $this->query('exclude_id') === 'null') {
            $this->merge(['exclude_id' => null]);
        }
    }
}
