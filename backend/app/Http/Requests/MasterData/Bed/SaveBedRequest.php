<?php

namespace App\Http\Requests\MasterData\Bed;

use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\RoomClass\SaveRoomClassRequest;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Room;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveBedRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['name', 'description'] as $key) {
            if (! $this->exists($key)) {
                continue;
            }

            $value = $this->input($key);
            if (is_string($value)) {
                $trimmed = trim($value);
                $merge[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        if ($this->has('is_active')) {
            $bool = match ($this->input('is_active')) {
                true, 1, '1', 'true' => true,
                false, 0, '0', 'false' => false,
                default => null,
            };

            if ($bool !== null) {
                $merge['is_active'] = $bool;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $bed = $this->route('bed');

        $roomRules = ['bail', ...$required, 'integer', 'min:1'];
        if (! $bed instanceof Bed || (int) $this->input('room_id') !== (int) $bed->id_kamar) {
            $roomRules[] = SimrsRule::exists(Room::class)->where('status', ActiveFlag::Active->value);
        }

        return [
            'room_id' => $roomRules,
            'name' => ['bail', ...$required, 'string', 'max:100', SaveRoomClassRequest::latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:65535', SaveRoomClassRequest::latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'room_id.required' => 'Nama kamar wajib dipilih.',
            'room_id.exists' => 'Kamar yang dipilih tidak aktif atau tidak ditemukan.',
            'name.required' => 'Nama bed wajib diisi.',
            'name.max' => 'Nama bed maksimal 100 karakter.',
            'description.max' => 'Deskripsi bed maksimal 65535 karakter.',
            'is_active.boolean' => 'Status bed harus bernilai boolean.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('room_id', $validated)) {
            $columns['id_kamar'] = (int) $validated['room_id'];
        }

        if (array_key_exists('name', $validated)) {
            $columns['nama'] = (string) $validated['name'];
        }

        if (array_key_exists('description', $validated)) {
            $columns['deskripsi'] = $validated['description'];
        }

        if (array_key_exists('is_active', $validated)) {
            $columns['status'] = $this->boolean('is_active') ? ActiveFlag::Active : ActiveFlag::Inactive;
        }

        return $columns;
    }
}
