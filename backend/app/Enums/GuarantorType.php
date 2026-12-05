<?php

namespace App\Enums;

/**
 * Klasifikasi jenis penjamin pada kolom ref_jenis_asuransi.type.
 */
enum GuarantorType: string
{
    case Umum = 'UMUM';
    case Bpjs = 'BPJS';
    case Private = 'PRIVATE';
}
