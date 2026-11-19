<?php

namespace App\Support\Auth;

use InvalidArgumentException;

/**
 * Mencocokkan password dengan hash di tbl_user.password.
 *
 * Kolomnya varchar(50), jadi aplikasi lama memakai hash pendek (md5/sha1), bukan bcrypt.
 * Hash tidak di-upgrade ke bcrypt karena kolomnya terlalu pendek dan skema tidak boleh diubah.
 */
final class PasswordVerifier
{
    private const LENGTHS = [32 => 'md5', 40 => 'sha1'];

    public function __construct(private readonly string $algorithm = 'auto')
    {
        if (! in_array($algorithm, ['auto', 'md5', 'sha1'], true)) {
            throw new InvalidArgumentException("Algoritma password [{$algorithm}] tidak dikenal. Pilih auto, md5, atau sha1.");
        }
    }

    public function check(string $plain, ?string $hash): bool
    {
        $hash = strtolower(trim((string) $hash));

        if ($hash === '' || ! ctype_xdigit($hash)) {
            return false;
        }

        $algorithm = $this->algorithm === 'auto'
            ? (self::LENGTHS[strlen($hash)] ?? null)
            : $this->algorithm;

        if ($algorithm === null) {
            return false;
        }

        return hash_equals($hash, hash($algorithm, $plain));
    }
}
