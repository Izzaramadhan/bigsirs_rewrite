<?php

namespace App\Actions\MasterData\Guarantor;

use App\Models\MasterData\Guarantor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveGuarantor
{
    /**
     * @param array{
     *     jenis_asuransi?: string,
     *     pemerintah?: bool,
     *     id_inacbg?: string,
     *     kode?: ?string,
     *     type?: ?string,
     *     status?: int
     * } $columns
     */
    public function handle(array $columns, ?Guarantor $guarantor = null): Guarantor
    {
        return DB::transaction(function () use ($columns, $guarantor): Guarantor {
            $locked = $guarantor === null
                ? null
                : Guarantor::query()->lockForUpdate()->findOrFail($guarantor->id);

            $this->ensureAvailable($columns, $locked?->id);

            $record = $locked ?? new Guarantor(['status' => 1]);
            $record->fill($columns)->save();

            return $record->refresh();
        }, 5);
    }

    /**
     * @param array{
     *     jenis_asuransi?: string,
     *     pemerintah?: bool,
     *     id_inacbg?: string,
     *     kode?: ?string,
     *     type?: ?string,
     *     status?: int
     * } $columns
     */
    private function ensureAvailable(array $columns, ?int $currentId): void
    {
        $query = Guarantor::query();
        if ($currentId !== null) {
            $query->whereKeyNot($currentId);
        }

        $errors = [];

        if (array_key_exists('jenis_asuransi', $columns)
            && (clone $query)->whereRaw('LOWER(jenis_asuransi) = LOWER(?)', [$columns['jenis_asuransi']])
                ->lockForUpdate()->first(['id']) !== null) {
            $errors['name'] = 'Nama jenis asuransi sudah digunakan.';
        }

        $code = $columns['kode'] ?? null;
        if ($code !== null && $code !== ''
            && $query->whereRaw('LOWER(kode) = LOWER(?)', [$code])->lockForUpdate()->first(['id']) !== null) {
            $errors['code'] = 'Kode jenis asuransi sudah digunakan.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
