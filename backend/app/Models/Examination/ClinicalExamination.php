<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Asesmen klinis / SOAP / fisik / alergi per kunjungan (`trx_pemeriksaan`).
 * Memakai deleted_at = NULL untuk baris aktif.
 *
 * @property int $id
 * @property int $id_visit
 * @property string $keluhan_utama
 * @property string $subjek_keluhan
 * @property string|null $subjektif
 * @property string|null $objektif
 * @property string|null $planning
 * @property string $pemeriksaan_fisik
 * @property string $kesadaran
 * @property string $keadaan_umum
 * @property string $status_merokok
 * @property string $advice
 * @property string $riwayat_alergi_obat_makanan
 * @property string $ket_riwayat_alergi_obat_makanan
 * @property string $ket_diagnosis_mulut
 * @property string $ket_lain
 * @property string|null $kepala
 * @property string|null $leher
 * @property string|null $thorax
 * @property string|null $abdomen
 * @property string|null $ekstremitas_all
 * @property string|null $reaksi_alergi
 * @property int $status
 * @property int $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Visit|null $visit
 */
#[Table('trx_pemeriksaan', timestamps: false)]
#[Fillable([
    'id_visit', 'id_trx_bed', 'keluhan_utama', 'subjek_keluhan', 'pemeriksaan_fisik',
    'kesadaran', 'keadaan_umum', 'status_merokok', 'advice',
    'riwayat_alergi_obat_makanan', 'ket_riwayat_alergi_obat_makanan', 'reaksi_alergi',
    'subjektif', 'objektif', 'planning', 'ket_diagnosis_mulut', 'ket_lain',
    'kepala', 'leher', 'thorax', 'cor', 'pulmo', 'abdomen', 'ekstremitas_all', 'kulit',
    'instruksi_pulang', 'waktu_verifikasi_dpjp', 'status', 'created_at',
])]
final class ClinicalExamination extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const string MENU_LINK = 'pemeriksaan/';

    /**
     * Inisialisasi seluruh kolom NOT NULL tanpa SQL default pada skema trx_pemeriksaan SIMRS
     * agar INSERT di MySQL 5.7 strict mode aman.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'keluhan_utama' => 'autoanamnesa',
        'subjek_keluhan' => '',
        'keadaan_sakit_saat_ini' => '',
        'ket_sikat_gigi' => '',
        'topikal_flour' => 'Tidak',
        'sikat_gigi' => '2x',
        'ket_topikal_flour' => '',
        'tablet_flour' => 'Tidak',
        'ket_tablet_flour' => '',
        'kumur_kumur' => 'Tidak',
        'ket_kumur_kumur' => '',
        'endokrine' => '',
        'gastrointestinal' => '',
        'hematopoetik' => '',
        'kardiovaskuler' => '',
        'muskuloskeletal' => '',
        'neurologik' => '',
        'respirasi' => '',
        'urogenital' => '',
        'kelenjar_tiroid' => '',
        'fasial' => '',
        'neuro_muskular' => '',
        'kelenjar_ludah' => '',
        'kelenjar_limfonodi' => '',
        'tulang_maxilla_mandibula' => '',
        'tmj' => '',
        'ekstra_oral_kardiovaskuler' => '',
        'bibir' => '',
        'mukosa' => '',
        'lidah' => '',
        'gusi' => '',
        'palatum' => '',
        'dasar_mulut' => '',
        'oklusi' => '',
        'oral_hygiene' => '',
        'intra_oral_lainnya' => '',
        'status_fungsional_mandiri' => 'Ya',
        'status_fungsional_bantuan' => 'Tidak',
        'ket_status_fungsional_mandiri' => '',
        'status_fungsional_ketergantungan' => 'Tidak',
        'waktu_status_fungsional_ketergantungan' => '',
        'pemeriksaan_fisik' => '',
        'kesadaran' => 'Compos mentis',
        'advice' => '',
        'status_merokok' => 'Tidak',
        'riwayat_kesehatan_gigi_lain' => '',
        'riwayat_penyakit_sekarang_lain' => '',
        'riwayat_kesehatan_dental' => '',
        'riwayat_rawat_inap' => 'Tidak',
        'riwayat_alergi_obat_makanan' => 'Tidak',
        'riwayat_kesehatan_umum_keluarga' => 'Tidak',
        'riwayat_kesehatan_gigi_keluarga' => 'Tidak',
        'riwayat_pernah_jatuh' => 'Tidak',
        'riwayat_ketergantungan_alkohol' => 'TIdak',
        'riwayat_ketergantungan_rokok' => 'Tidak',
        'riwayat_kejang' => 'Tidak',
        'riwayat_demam' => 'Tidak',
        'ket_riwayat_kejang' => '',
        'ket_riwayat_demam' => '',
        'waktu_berhenti_alkohol' => '',
        'waktu_berhenti_rokok' => '',
        'konsumsi_obat_rutin' => 'Tidak',
        'riwayat_operasi' => 'Tidak',
        'ket_riwayat_operasi' => '',
        'ket_riwayat_rawat_inap' => '',
        'ket_riwayat_alergi_obat_makanan' => '',
        'ket_riwayat_kesehatan_umum_keluarga' => '',
        'ket_riwayat_kesehatan_gigi_keluarga' => '',
        'ket_riwayat_pernah_jatuh' => '',
        'skala_nyeri' => '0',
        'ket_lain' => '',
        'provocation' => 'lainnya',
        'provocation_lain' => '',
        'quality' => 'lainnya',
        'region' => 'lokal',
        'ket_region' => '',
        'severity' => 'tidak nyeri',
        'faktor_treatment' => 'istirahat',
        'waktu_nyeri' => '',
        'terapi_sebelumnya' => '',
        'cara_berjalan_tak_seimbang' => 'Tidak',
        'alat_bantu' => 'Tidak',
        'penopang' => 'Tidak',
        'umur' => '>13th',
        'riwayat_medis' => 'Neurologi',
        'gangguan_kognitif' => 'Sadar Akan Kemampuan Yang Dimiliki',
        'faktor_lingkungan' => 'Pasien Rawat Jalan',
        'respon' => '24 Jam',
        'penggunaan_obat' => 'Tanpa Obat',
        'hasil_faktor_risiko_dewasa' => 'Tidak Berisiko',
        'total_faktor_risiko_anak' => 0,
        'hasil_faktor_risiko_anak' => 'Tidak Berisiko',
        'keadaan_rongga_mulut' => '',
        'tumpat' => '',
        'pembersihan_karang_gigi' => '',
        'pembuatan_gigi_tiruan' => '',
        'pencabutan_gigi' => '',
        'perawatan_ortho' => '',
        'ket_konsumsi_obat_rutin' => '',
        'kebutuhan_perencanaan_pulang_lain' => '',
        'keadaan_umum' => 'Baik',
        'kategori_fisik_dewasa' => 'Normal',
        'kategori_fisik_anak' => '',
        'ekstremitas_atas' => 'Tidak',
        'ekstremitas_bawah' => 'Tidak',
        'ket_ekstremitas_atas' => '',
        'ket_ekstremitas_bawah' => '',
        'penurunan_berat_badan_dewasa' => 'tidak',
        'penurunan_nafsu_makan_dewasa' => 'tidak',
        'total_faktor_risiko_malnutrisi_dewasa' => 0,
        'hasil_faktor_risiko_malnutrisi_dewasa' => '',
        'penurunan_berat_badan_anak' => 'tidak',
        'penurunan_nafsu_makan_anak' => 'tidak',
        'imt_anak' => 'tidak',
        'status_gizi_anak' => 'tidak',
        'total_faktor_risiko_malnutrisi_anak' => 0,
        'hasil_faktor_risiko_malnutrisi_anak' => '',
        'ket_diagnosis_mulut' => '',
        'ket_tindakan_mulut' => '',
        'status' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_trx_bed' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'waktu_verifikasi_dpjp' => 'datetime',
        ];
    }

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /**
     * Mengembalikan waktu verifikasi DPJP yang sah (mengabaikan nilai kosong / tanggal tidak valid SIMRS).
     */
    public function verifiedDpjpAt(): ?CarbonInterface
    {
        $raw = array_key_exists('waktu_verifikasi_dpjp', $this->attributes)
            ? $this->attributes['waktu_verifikasi_dpjp']
            : $this->getRawOriginal('waktu_verifikasi_dpjp');

        if ($raw === null) {
            return null;
        }

        if ($raw instanceof CarbonInterface) {
            return $raw->year >= 1970 ? $raw : null;
        }

        $rawStr = trim((string) $raw);
        if ($rawStr === '') {
            return null;
        }

        if (! preg_match('/^(-?\d+)-(\d{2})-(\d{2})(?:[T\s](\d{2}):(\d{2}):(\d{2})(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})?)?$/', $rawStr, $matches)) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        if ($year < 1970 || $month < 1 || $month > 12 || $day < 1 || ! checkdate($month, $day, $year)) {
            return null;
        }

        if (isset($matches[4], $matches[5], $matches[6])) {
            $hour = (int) $matches[4];
            $minute = (int) $matches[5];
            $second = (int) $matches[6];
            if ($hour > 23 || $minute > 59 || $second > 59) {
                return null;
            }
        }

        $dt = $this->getAttribute('waktu_verifikasi_dpjp');
        if (! $dt instanceof CarbonInterface || $dt->year < 1970) {
            return null;
        }

        return $dt;
    }
}
