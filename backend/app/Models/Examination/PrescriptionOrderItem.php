<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\Logistics\StockLog;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item resep obat (`trx_resep_detail`). Memakai deleted_at = NULL untuk baris aktif.
 *
 * @property int $id
 * @property int $id_resep
 * @property int|null $id_racikan
 * @property int $id_lgs_log_stok
 * @property int $jml_item
 * @property int|null $jml_item_farmasi
 * @property string|null $signa
 * @property string $catatan
 * @property string $keterangan
 * @property int $status
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read PrescriptionOrder|null $prescription
 * @property-read StockLog|null $stockLog
 * @property-read PrescriptionCompound|null $compound
 */
#[Table('trx_resep_detail', timestamps: false)]
#[Fillable([
    'id_resep', 'id_racikan', 'id_lgs_log_stok', 'jml_item', 'jml_item_farmasi',
    'signa', 'catatan', 'fungsi', 'keterangan', 'cek_farmasi',
    'tgl_mulai_pemberian', 'tgl_selesai_pemberian', 'approve', 'status',
    'aturan_pakai', 'id_ref_obat_jalur_masuk', 'jenis', 'obat_kronis', 'id_satuan',
    'created_at',
])]
final class PrescriptionOrderItem extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'jml_item' => 1,
        'catatan' => '',
        'keterangan' => '',
        'cek_farmasi' => '0',
        'approve' => 1,
        'status' => 1,
        'send_bpjs' => 0,
        'obat_kronis' => '0',
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_resep' => 'integer',
            'id_racikan' => 'integer',
            'id_lgs_log_stok' => 'integer',
            'jml_item' => 'integer',
            'jml_item_farmasi' => 'integer',
            'approve' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PrescriptionOrder, $this> */
    public function prescription(): BelongsTo
    {
        return $this->belongsTo(PrescriptionOrder::class, 'id_resep');
    }

    /** @return BelongsTo<StockLog, $this> */
    public function stockLog(): BelongsTo
    {
        return $this->belongsTo(StockLog::class, 'id_lgs_log_stok')->withDeleted();
    }

    /** @return BelongsTo<PrescriptionCompound, $this> */
    public function compound(): BelongsTo
    {
        return $this->belongsTo(PrescriptionCompound::class, 'id_racikan')->withDeleted();
    }
}
