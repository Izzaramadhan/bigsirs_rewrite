<?php

namespace App\Support;

use App\Exceptions\MissingEditorException;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

/**
 * Menentukan user (tbl_user.id) yang tercatat sebagai pengubah data.
 *
 * Urutannya: user yang login, lalu user yang ditetapkan lewat actAs()
 * (untuk command, job, seeder, dan test). Tidak ada nilai cadangan:
 * kalau tidak ada keduanya, penyimpanan gagal agar audit trail tidak palsu.
 */
final class Editor
{
    private const CONTEXT_KEY = 'simrs.editor_id';

    public static function id(): int
    {
        $id = Auth::id() ?? Context::getHidden(self::CONTEXT_KEY);

        if ($id === null) {
            throw new MissingEditorException;
        }

        return (int) $id;
    }

    /**
     * Tetapkan pengubah data. Tanpa callback, berlaku sampai akhir request/job ini.
     * Nilainya ikut terbawa ke job yang di-dispatch (lewat Context).
     *
     * @template TReturn
     *
     * @param  (Closure(): TReturn)|null  $callback
     * @return TReturn|null
     */
    public static function actAs(int $userId, ?Closure $callback = null): mixed
    {
        if ($callback === null) {
            Context::addHidden(self::CONTEXT_KEY, $userId);

            return null;
        }

        $previous = Context::getHidden(self::CONTEXT_KEY);
        Context::addHidden(self::CONTEXT_KEY, $userId);

        try {
            return $callback();
        } finally {
            $previous === null
                ? Context::forgetHidden(self::CONTEXT_KEY)
                : Context::addHidden(self::CONTEXT_KEY, $previous);
        }
    }
}
