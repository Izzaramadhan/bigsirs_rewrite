<?php

namespace App\Enums;

/**
 * Cara sebuah tabel SIMRS menandai baris yang belum dihapus.
 *
 * Skema SIMRS tidak seragam: sebagian besar tabel memakai deleted_at NOT NULL
 * dengan nilai '0000-00-00 00:00:00' untuk baris aktif, sebagian memakai NULL,
 * dan sebagian tidak punya penanda yang bisa dipakai.
 */
enum DeletedMarker: string
{
    /** deleted_at = '0000-00-00 00:00:00' (atau NULL) berarti aktif. */
    case ZeroDate = 'zero-date';

    /** deleted_at = NULL berarti aktif. */
    case Null = 'null';

    /** Tabel tidak punya penanda hapus yang bisa dipakai; hapus dilarang. */
    case None = 'none';

    public const ZERO = '0000-00-00 00:00:00';
}
