<?php

namespace App\Enums;

/**
 * Kolom enum('0','1') yang dipakai di banyak tabel SIMRS (misalnya status).
 */
enum ActiveFlag: string
{
    case Active = '1';
    case Inactive = '0';
}
