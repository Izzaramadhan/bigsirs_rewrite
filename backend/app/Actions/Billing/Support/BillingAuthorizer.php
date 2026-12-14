<?php

namespace App\Actions\Billing\Support;

use App\Enums\ActiveFlag;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Position;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Memverifikasi izin peran pengguna pada setiap aksi tulis modul Billing Rawat Jalan.
 */
final class BillingAuthorizer
{
    public const string OP_WRITE = 'write';

    public const string OP_REOPEN_BILL = 'reopen_bill';

    public const string OP_CANCEL_BILL = 'cancel_bill';

    public const string OP_REVERSE_PAYMENT = 'reverse_payment';

    private const array SENSITIVE_POSITION_CODES = ['KSR', 'KEU', 'BND'];

    private const array WRITE_POSITION_CODES = ['KSR', 'KEU', 'BND', 'LKT'];

    public function authorize(User $user, string $operation = self::OP_WRITE): void
    {
        if (! $user->isActive()) {
            throw new AuthorizationException('Akun pengguna tidak aktif.');
        }

        $groupName = $this->resolveActiveGroupName($user);
        if ($groupName !== null && preg_match('/\b(read[- ]?only|viewer|pengamat|auditor)\b/i', $groupName) === 1) {
            throw new AuthorizationException('Grup akses hanya-baca tidak diizinkan mengubah atau membatalkan tagihan.');
        }

        $isSensitiveOp = in_array(
            $operation,
            [self::OP_CANCEL_BILL, self::OP_REVERSE_PAYMENT, self::OP_REOPEN_BILL],
            true,
        );

        if ($user->id_pegawai !== null && (int) $user->id_pegawai > 0) {
            $employee = Employee::query()
                ->with('position:id,kode,jabatan,status')
                ->whereKey((int) $user->id_pegawai)
                ->where('status', ActiveFlag::Active->value)
                ->first();

            if (! $employee instanceof Employee) {
                throw new AuthorizationException('Data pegawai kasir/petugas tidak aktif.');
            }

            $position = $employee->position;
            if (! $position instanceof Position || $position->status !== ActiveFlag::Active) {
                throw new AuthorizationException('Jabatan pegawai tidak terdaftar atau tidak aktif.');
            }

            $positionName = strtolower(trim((string) $position->jabatan));
            $positionCode = strtoupper(trim((string) $position->kode));

            if ($isSensitiveOp) {
                if (! $this->isSensitiveFinancePosition($positionName, $positionCode)) {
                    throw new AuthorizationException('Jabatan pegawai tidak memiliki kewenangan pembatalan, buka ulang, atau pembalikan pembayaran tagihan.');
                }

                return;
            }

            if (! $this->isWriteFinancePosition($positionName, $positionCode)) {
                throw new AuthorizationException('Jabatan pegawai tidak berwenang memproses transaksi kasir atau tagihan.');
            }

            return;
        }

        // Fail-closed untuk akun tanpa pegawai terhubung kecuali berada di grup otorisasi keuangan/administrator eksplisit.
        if ($groupName === null) {
            throw new AuthorizationException('Akun tanpa pegawai terhubung tidak memiliki otorisasi transaksi billing.');
        }

        if ($isSensitiveOp) {
            if (! $this->isSensitiveFinanceGroup($groupName)) {
                throw new AuthorizationException('Grup pengguna tanpa pegawai terhubung tidak berwenang membuka ulang/membatalkan tagihan atau membalikkan pembayaran.');
            }

            return;
        }

        if (! $this->isWriteFinanceGroup($groupName)) {
            throw new AuthorizationException('Grup pengguna tanpa pegawai terhubung tidak berwenang memproses transaksi kasir atau tagihan.');
        }
    }

    /** @return array{can_write: bool, can_cancel: bool, can_reverse: bool, can_reopen: bool} */
    public function permissionsFor(?User $user): array
    {
        if (! $user instanceof User) {
            return [
                'can_write' => false,
                'can_cancel' => false,
                'can_reverse' => false,
                'can_reopen' => false,
            ];
        }

        return [
            'can_write' => $this->can($user, self::OP_WRITE),
            'can_cancel' => $this->can($user, self::OP_CANCEL_BILL),
            'can_reverse' => $this->can($user, self::OP_REVERSE_PAYMENT),
            'can_reopen' => $this->can($user, self::OP_REOPEN_BILL),
        ];
    }

    private function isSensitiveFinancePosition(string $positionName, string $positionCode): bool
    {
        if (in_array($positionCode, self::SENSITIVE_POSITION_CODES, true)) {
            return true;
        }

        return preg_match('/\b(kasir|keuangan|bendahara)\b/i', $positionName) === 1
            || preg_match('/\b(supervisor|kepala|manajer|koordinator)\b.*\b(kasir|keuangan|bendahara|billing|akuntansi)\b/i', $positionName) === 1
            || preg_match('/\b(super\s*admin|administrator\s*sistem|sysadmin)\b/i', $positionName) === 1;
    }

    private function isWriteFinancePosition(string $positionName, string $positionCode): bool
    {
        if ($this->isSensitiveFinancePosition($positionName, $positionCode)) {
            return true;
        }

        if (in_array($positionCode, self::WRITE_POSITION_CODES, true)) {
            return true;
        }

        return preg_match('/\b(loket|pendaftaran)\b/i', $positionName) === 1
            || preg_match('/\badministrasi\s+(?:kasir|keuangan|billing)\b/i', $positionName) === 1;
    }

    private function isSensitiveFinanceGroup(string $groupName): bool
    {
        return preg_match('/\b(kasir|keuangan|bendahara)\b/i', $groupName) === 1
            || preg_match('/\b(supervisor|kepala|manajer|koordinator)\b.*\b(kasir|keuangan|bendahara|billing)\b/i', $groupName) === 1
            || preg_match('/\b(super\s*admin|administrator(?:\s*sistem)?|sysadmin)\b/i', $groupName) === 1;
    }

    private function isWriteFinanceGroup(string $groupName): bool
    {
        return $this->isSensitiveFinanceGroup($groupName)
            || preg_match('/\b(billing|loket)\b/i', $groupName) === 1;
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
            ->where('status', ActiveFlag::Active->value)
            ->whereKey((int) $token->active_group_id)
            ->first(['id', 'nama']);

        return $group?->nama;
    }
}
