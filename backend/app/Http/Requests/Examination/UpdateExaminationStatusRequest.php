<?php

namespace App\Http\Requests\Examination;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateExaminationStatusRequest extends FormRequest
{
    public const array STATUS_VALUES = [
        'Menunggu' => 'Tidak',
        'Tidak' => 'Tidak',
        'Sedang Diperiksa' => 'Proses',
        'Proses' => 'Proses',
        'Selesai' => 'Ya',
        'Ya' => 'Ya',
    ];

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(array_keys(self::STATUS_VALUES))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => 'Status pelayanan kunjungan wajib diisi.',
            'status.in' => 'Status pelayanan harus bernilai Menunggu, Sedang Diperiksa, atau Selesai.',
        ];
    }

    public function mappedServiceStatus(): string
    {
        $raw = (string) $this->validated('status');

        return self::STATUS_VALUES[$raw] ?? 'Tidak';
    }
}
