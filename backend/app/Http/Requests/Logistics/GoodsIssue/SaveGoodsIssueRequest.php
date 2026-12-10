<?php

namespace App\Http\Requests\Logistics\GoodsIssue;

use App\Enums\ActiveFlag;
use App\Models\MasterData\Employee;
use App\Rules\SimrsRule;
use Illuminate\Foundation\Http\FormRequest;

final class SaveGoodsIssueRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'issue_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'officer_id' => ['required', 'integer', SimrsRule::exists(Employee::class)->where('status', ActiveFlag::Active->value)],
            'purpose' => ['required', 'string', 'max:255', 'regex:/^[\r\n\x{0020}-\x{007E}\x{00A0}-\x{00FF}]+$/u'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['issue_date' => 'tanggal pengeluaran', 'officer_id' => 'petugas aktif', 'purpose' => 'keperluan'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['purpose.regex' => 'Keperluan berisi karakter yang belum didukung oleh tabel SIMRS.'];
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
}
