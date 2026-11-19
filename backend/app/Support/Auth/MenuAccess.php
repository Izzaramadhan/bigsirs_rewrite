<?php

namespace App\Support\Auth;

use App\Models\Access\Menu;
use App\Models\User;

/**
 * Menjawab "bolehkah grup aktif user ini membuka menu X?".
 *
 * Aturannya sama dengan helper access_granted() di SIMRS lama: menu dicocokkan
 * lewat tbl_user_modul.link_modul, lalu harus diberikan ke grup lewat
 * tbl_user_access_privileges. Bedanya, di sini menu, hak, dan keanggotaan grup
 * yang nonaktif atau sudah dihapus ikut ditolak, sama seperti saat sidebar disusun.
 *
 * Hak di SIMRS hanya per menu, tidak per aksi: grup yang boleh membuka menu
 * boleh melihat, menambah, mengubah, dan menghapus di menu itu.
 */
final class MenuAccess
{
    /**
     * @param  array<int, string>  $links  link_modul menu, mis. "masterdata/kamar/"; cukup salah satu yang diizinkan
     */
    public function allows(User $user, ?int $groupId, array $links): bool
    {
        if ($groupId === null || $links === []) {
            return false;
        }

        $stillMember = $user->memberships()->usable()->where('id_user_group', $groupId)->exists();

        return $stillMember && Menu::query()
            ->visibleTo($groupId)
            ->whereIn('link_modul', self::variants($links))
            ->exists();
    }

    /**
     * Data lama menulis link dengan dan tanpa garis miring di akhir
     * ("masterdata/kamar/" dan "masterdata/mdp"), jadi keduanya dicocokkan.
     *
     * @param  array<int, string>  $links
     * @return array<int, string>
     */
    public static function variants(array $links): array
    {
        $variants = [];

        foreach ($links as $link) {
            $link = trim($link, " \t\n\r\0\x0B/");
            $variants[] = $link;
            $variants[] = $link.'/';
        }

        return array_values(array_unique($variants));
    }
}
