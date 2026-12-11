<?php

namespace App\Actions\Billing\Support;

use App\Enums\ActiveFlag;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\MasterData\Employee;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Memverifikasi izin peran pengguna pada setiap aksi tulis modul Billing Rawat Jalan.
 */
final class BillingAuthorizer
{
    public const string OP_WRITE = 'write';

    public const string OP_CANCEL_BILL = 'cancel_bill';

    public const string OP_REVERSE_PAYMENT = 'reverse_payment';

    public function authorize(User $user, string $operation = self::OP_WRITE): void
    {
        if (! $user->isActive()) {
            throw new AuthorizationException('Akun pengguna tidak aktif.');
        }

        $groupName = $this->resolveActiveGroupName($user);
        if ($groupName !== null && preg_match('/\b(read[- ]?only|viewer|pengamat|auditor)\b/i', $groupName) === 1) {
            throw new AuthorizationException('Grup akses hanya-baca tidak diizinkan mengubah atau membatalkan tagihan.');
        }

        if ($user->id_pegawai !== null) {
            $employee = Employee::query()
                ->with('position:id,jabatan,status')
                ->whereKey((int) $user->id_pegawai)
                ->where('status', ActiveFlag::Active->value)
                ->first();

            if (! $employee instanceof Employee) {
                throw new AuthorizationException('Data pegawai kasir/petugas tidak aktif.');
            }

            $position = strtolower(trim((string) ($employee->position !== null ? $employee->position->jabatan : '')));

            if ($operation === self::OP_CANCEL_BILL || $operation === self::OP_REVERSE_PAYMENT) {
                $allowedSensitive = preg_match('/kasir|keuangan|bendahara|supervisor|kepala|manajer|admin/i', $position) === 1;
                if (! $allowedSensitive) {
                    throw new AuthorizationException('Jabatan pegawai tidak memiliki kewenangan pembatalan tagihan atau pembalikan pembayaran.');
                }

                return;
            }

            $allowedWrite = preg_match('/kasir|keuangan|bendahara|administrasi|loket|pendaftaran|supervisor|kepala|manajer|koordinator|admin/i', $position) === 1;
            if (! $allowedWrite) {
                throw new AuthorizationException('Jabatan pegawai tidak berwenang memproses transaksi kasir atau tagihan.');
            }
        }
    }

    /** @return array{can_write: bool, can_cancel: bool, can_reverse: bool} */
    public function permissionsFor(?User $user): array
    {
        if (! $user instanceof User) {
            return [
                'can_write' => false,
                'can_cancel' => false,
                'can_reverse' => false,
            ];
        }

        return [
            'can_write' => $this->can($user, self::OP_WRITE),
            'can_cancel' => $this->can($user, self::OP_CANCEL_BILL),
            'can_reverse' => $this->can($user, self::OP_REVERSE_PAYMENT),
        ];
    }

    private function can(User $user, string $operation): bool
    {
        try {
            $this->authorize($user, $operation);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    private function resolveActiveGroupName(User $user): ?string
    {
        $token = $user->currentAccessToken();
        if (! $token instanceof AccessToken || $token->active_group_id === null) {
            return null;
        }

        $group = UserGroup::query()
            ->whereKey((int) $token->active_group_id)
            ->first(['id', 'nama']);

        return $group?->nama;
    }
}
