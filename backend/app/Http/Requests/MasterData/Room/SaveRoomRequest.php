<?php

namespace App\Http\Requests\MasterData\Room;

use App\Enums\ActiveFlag;
use App\Http\Requests\MasterData\RoomClass\SaveRoomClassRequest;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Ward;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveRoomRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->exists('room_class_id') && $this->exists('class_id')) {
            $merge['room_class_id'] = $this->input('class_id');
        }

        foreach (['code', 'name', 'description'] as $key) {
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
        $room = $this->route('room');

        $wardRules = ['bail', ...$required, 'integer', 'min:1'];
        if (! $room instanceof Room || (int) $this->input('ward_id') !== (int) $room->id_bangsal) {
            $wardRules[] = SimrsRule::exists(Ward::class)->where('status', ActiveFlag::Active->value);
        }

        $classRules = ['bail', ...$required, 'integer', 'min:1'];
        if (! $room instanceof Room || (int) $this->input('room_class_id') !== (int) $room->id_kelas) {
            $classRules[] = SimrsRule::exists(RoomClass::class)->where('status', ActiveFlag::Active->value);
        }

        return [
            'ward_id' => $wardRules,
            'room_class_id' => $classRules,
            'code' => ['bail', 'sometimes', 'nullable', 'string', 'max:10', SaveRoomClassRequest::latin1()],
            'name' => ['bail', ...$required, 'string', 'max:100', SaveRoomClassRequest::latin1()],
            'description' => ['bail', 'nullable', 'string', 'max:65535', SaveRoomClassRequest::latin1()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ward_id.required' => 'Nama bangsal wajib dipilih.',
            'ward_id.exists' => 'Bangsal yang dipilih tidak aktif atau tidak ditemukan.',
            'room_class_id.required' => 'Kelas wajib dipilih.',
            'room_class_id.exists' => 'Kelas yang dipilih tidak aktif atau tidak ditemukan.',
            'code.max' => 'Kode kamar maksimal 10 karakter.',
            'name.required' => 'Nama kamar wajib diisi.',
            'name.max' => 'Nama kamar maksimal 100 karakter.',
            'description.max' => 'Deskripsi kamar maksimal 65535 karakter.',
            'is_active.boolean' => 'Status kamar harus bernilai boolean.',
        ];
    }

    /** @return array<string, mixed> */
    public function toColumns(): array
    {
        $validated = $this->validated();
        $columns = [];

        if (array_key_exists('ward_id', $validated)) {
            $columns['id_bangsal'] = (int) $validated['ward_id'];
        }

        if (array_key_exists('room_class_id', $validated)) {
            $columns['id_kelas'] = $validated['room_class_id'] === null ? null : (int) $validated['room_class_id'];
        }

        if (array_key_exists('code', $validated)) {
            $columns['kode'] = $validated['code'];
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
