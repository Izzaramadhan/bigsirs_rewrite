<?php

namespace App\Actions\Pharmacy\Support;

use App\Enums\ActiveFlag;
use App\Models\Access\UserGroup;
use App\Models\Auth\AccessToken;
use App\Models\MasterData\Employee;
use App\Models\MasterData\Position;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Memverifikasi hak akses operasi baca/tulis modul Farmasi Pasien (Resep).
 * Memisahkan akses baca daftar dari kewenangan menyimpan draf / menyelesaikan pemeriksaan.
 */
final class PharmacyAuthorizer
{
    public const string OP_READ = 'read';

    public const string OP_WRITE = 'write';

    private const array PHARMACY_POSITION_CODES = ['APT', 'AA', 'FRM', 'JBT-APT', 'JBT-AA', 'ADM', 'SYS'];

    public function authorize(User $user, string $operation = self::OP_WRITE): void
    {
        if (! $user->isActive()) {
            throw new AuthorizationException('Akun pengguna tidak aktif.');
        }

        if ($operation === self::OP_READ) {
            return;
        }

        $groupName = $this->resolveActiveGroupName($user);
        if ($groupName !== null && preg_match('/\b(read[- ]?only|viewer|pengamat|auditor)\b/i', $groupName) === 1) {
            throw new AuthorizationException('Grup akses hanya-baca tidak diizinkan mengubah atau menyelesaikan pemeriksaan resep.');
        }

        if ($user->id_pegawai !== null && (int) $user->id_pegawai > 0) {
            $employee = Employee::query()
                ->with('position:id,kode,jabatan,status')
                ->whereKey((int) $user->id_pegawai)
                ->where('status', ActiveFlag::Active->value)
                ->first();

            if (! $employee instanceof Employee) {
                throw new AuthorizationException('Data pegawai petugas farmasi tidak aktif.');
            }

            $position = $employee->position;
            if (! $position instanceof Position || $position->status !== ActiveFlag::Active) {
                throw new AuthorizationException('Jabatan pegawai tidak terdaftar atau tidak aktif.');
            }

            $positionName = strtolower(trim((string) $position->jabatan));
            $positionCode = strtoupper(trim((string) $position->kode));

            if (! $this->isAuthorizedPharmacyPosition($positionName, $positionCode)) {
                throw new AuthorizationException('Jabatan pegawai tidak memiliki kewenangan melakukan atau menyelesaikan pemeriksaan farmasi.');
            }

            return;
        }

        // Fail-closed untuk akun tanpa pegawai terhubung kecuali berada pada grup farmasi/administrator eksplisit.
        if ($groupName === null || ! $this->isAuthorizedPharmacyGroup($groupName)) {
            throw new AuthorizationException('Akun tidak memiliki otorisasi menulis atau menyelesaikan pemeriksaan farmasi.');
        }
    }

    public function canWrite(?User $user): bool
    {
        if (! $user instanceof User) {
            return false;
        }

        try {
            $this->authorize($user, self::OP_WRITE);

            return true;
        } catch (AuthorizationException) {
            return false;
        }
    }

    public static function isPharmacistPosition(?Position $position): bool
    {
        if (! $position instanceof Position || $position->status !== ActiveFlag::Active) {
            return false;
        }

        $name = strtolower(trim((string) $position->jabatan));
        $code = strtoupper(trim((string) $position->kode));

        if (preg_match('/\basisten\b/i', $name) === 1 || in_array($code, ['AA', 'JBT-AA'], true)) {
            return false;
        }

        return in_array($code, ['APT', 'JBT-APT'], true)
            || preg_match('/\b(apoteker|apt)\b/i', $name) === 1;
    }

    public static function isAssistantPharmacistPosition(?Position $position): bool
    {
        if (! $position instanceof Position || $position->status !== ActiveFlag::Active) {
            return false;
        }

        $name = strtolower(trim((string) $position->jabatan));
        $code = strtoupper(trim((string) $position->kode));

        return in_array($code, ['AA', 'JBT-AA', 'TTK'], true)
            || preg_match('/\basisten\s+apoteker\b/i', $name) === 1
            || preg_match('/\btenaga\s+teknis\s+kefarmasian\b/i', $name) === 1;
    }

    public static function isDispensingStaffPosition(?Position $position): bool
    {
        return self::isPharmacistPosition($position)
            || self::isAssistantPharmacistPosition($position);
    }

    private function isAuthorizedPharmacyPosition(string $positionName, string $positionCode): bool
    {
        if (in_array($positionCode, self::PHARMACY_POSITION_CODES, true)) {
            return true;
        }

        return preg_match('/\b(apoteker|asisten\s+apoteker|farmasi|kefarmasian)\b/i', $positionName) === 1
            || preg_match('/\b(super\s*admin|administrator(?:\s*sistem)?|sysadmin)\b/i', $positionName) === 1;
    }

    private function isAuthorizedPharmacyGroup(string $groupName): bool
    {
        return preg_match('/\b(farmasi|apotek|apoteker|kefarmasian|pengembangan\s*lokal)\b/i', $groupName) === 1
            || preg_match('/\b(super\s*admin|administrator(?:\s*sistem)?|sysadmin)\b/i', $groupName) === 1;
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
