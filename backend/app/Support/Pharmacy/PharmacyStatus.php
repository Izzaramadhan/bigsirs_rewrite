<?php

namespace App\Support\Pharmacy;

/**
 * Pemetaan tunggal kode status resep (`trx_resep.status_resep`) dan status
 * penyerahan obat (`trx_resep.penyerahan_obat`) menjadi label UI yang konsisten.
 *
 * Catatan kebijakan: nilai `order` pada `trx_resep.status_resep` (default saat
 * resep baru dibuat oleh modul Pemeriksaan) ditampilkan tersendiri sebagai `Order`,
 * tidak disamakan secara otomatis dengan `Proses` sebelum ada konfirmasi aturan bisnis.
 */
final class PharmacyStatus
{
    public const string UNKNOWN_PRESCRIPTION_LABEL = 'Status belum diketahui';

    public const string UNKNOWN_DISPENSING_LABEL = 'Belum diketahui';

    /** @var array<string, string> */
    public const array PRESCRIPTION_LABELS = [
        'order' => 'Order',
        'proses' => 'Proses',
        'menunggu_bayar' => 'Menunggu Bayar',
        'selesai' => 'Selesai',
    ];

    /** @var array<string, string> */
    public const array DISPENSING_LABELS = [
        'belum' => 'Belum diserahkan',
        'sudah' => 'Sudah diserahkan',
    ];

    public static function prescriptionLabel(?string $rawStatus): string
    {
        $code = strtolower(trim((string) $rawStatus));
        if ($code === '') {
            return self::UNKNOWN_PRESCRIPTION_LABEL;
        }

        return self::PRESCRIPTION_LABELS[$code] ?? self::UNKNOWN_PRESCRIPTION_LABEL;
    }

    public static function dispensingLabel(?string $rawDispensing): string
    {
        $code = strtolower(trim((string) $rawDispensing));
        if ($code === '') {
            return self::UNKNOWN_DISPENSING_LABEL;
        }

        return self::DISPENSING_LABELS[$code] ?? self::UNKNOWN_DISPENSING_LABEL;
    }

    /**
     * Menormalkan nilai query filter `status` (menerima kode database maupun label UI).
     * Mengembalikan `null` untuk kosong / "Semua Status" / "all", kode valid untuk nilai
     * yang dikenali, atau string input asli yang dinormalisasi agar ditolak validasi 422.
     */
    public static function normalizeFilterCode(mixed $rawInput): ?string
    {
        $clean = strtolower(preg_replace('/\s+/u', ' ', trim((string) $rawInput)) ?? trim((string) $rawInput));
        if ($clean === '' || in_array($clean, ['all', 'semua', 'semua status'], true)) {
            return null;
        }

        return match ($clean) {
            'order' => 'order',
            'proses' => 'proses',
            'menunggu_bayar', 'menunggu bayar' => 'menunggu_bayar',
            'selesai' => 'selesai',
            default => $clean,
        };
    }
}
