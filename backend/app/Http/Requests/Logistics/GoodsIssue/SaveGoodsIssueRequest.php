<?php

namespace App\Http\Requests\Logistics\GoodsIssue;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveGoodsIssueRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->exists('recipient_name') && is_string($this->input('recipient_name'))) {
            $trimmed = trim($this->input('recipient_name'));
            $this->merge(['recipient_name' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'issue_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'officer_id' => ['required', 'integer', SimrsRule::exists(Employee::class)->where('status', ActiveFlag::Active->value)],
            'purpose' => ['required', 'string', 'max:255', 'regex:/^[\r\n\x{0020}-\x{007E}\x{00A0}-\x{00FF}]+$/u'],
            'recipient_name' => ['bail', 'required_without:recipient_employee_id', 'nullable', 'string', 'max:150'],
            'recipient_employee_id' => ['nullable', 'integer', SimrsRule::exists(Employee::class)->where('status', ActiveFlag::Active->value)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'issue_date' => 'tanggal pengeluaran',
            'officer_id' => 'petugas aktif',
            'purpose' => 'keperluan',
            'recipient_name' => 'penerima',
            'recipient_employee_id' => 'pegawai penerima aktif',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'purpose.regex' => 'Keperluan berisi karakter yang belum didukung oleh tabel SIMRS.',
            'recipient_name.required_without' => 'Penerima atau unit penerima wajib diisi.',
        ];
    }

    /** @return array{tanggal: string, id_pegawai: int, keperluan: string} */
    public function toColumns(): array
    {
        return [
            'tanggal' => (string) $this->validated('issue_date'),
            'id_pegawai' => (int) $this->validated('officer_id'),
            'keperluan' => (string) $this->validated('purpose'),
        ];
    }

    /** @return array{recipient_name: string|null, recipient_employee_id: int|null} */
    public function recipientInputs(): array
    {
        $empId = $this->validated('recipient_employee_id');
        $name = $this->validated('recipient_name');

        return [
            'recipient_name' => is_string($name) && $name !== '' ? $name : null,
            'recipient_employee_id' => $empId !== null ? (int) $empId : null,
        ];
    }
}
