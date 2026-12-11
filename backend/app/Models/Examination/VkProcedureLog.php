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
 * Pencatatan waktu & penatalaksanaan tindakan VK (`trx_tindakan_waktu_penatalasana_vk`).
 * Memakai ZeroDate (`0000-00-00 00:00:00`) dan tidak memiliki kolom created_at.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_trx_tindakan
 * @property int $jml
 * @property string $jam
 * @property string $response
 * @property int $jml_tdk_pagi
 * @property int $jml_tdk_malam
 * @property int $jml_tdk_siang
 * @property string $jam_tdk_pagi
 * @property string $jam_tdk_malam
 * @property string $jam_tdk_siang
 * @property string $response_tdk_pagi
 * @property string $response_tdk_siang
 * @property string $response_tdk_malam
 * @property CarbonInterface|null $updated_at
 * @property string $deleted_at
 * @property int $id_user
 * @property int $status
 * @property-read Visit|null $visit
 * @property-read ProcedureOrder|null $procedureOrder
 */
#[Table('trx_tindakan_waktu_penatalasana_vk', timestamps: false)]
#[Fillable([
    'id_visit', 'id_trx_tindakan', 'jml', 'jam', 'response',
    'jml_tdk_pagi', 'jml_tdk_malam', 'jml_tdk_siang',
    'jam_tdk_pagi', 'jam_tdk_malam', 'jam_tdk_siang',
    'response_tdk_pagi', 'response_tdk_siang', 'response_tdk_malam',
    'status',
])]
final class VkProcedureLog extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'jml' => 1,
        'jam' => '00:00:00',
        'response' => '00:00:00',
        'jml_tdk_pagi' => 0,
        'jml_tdk_malam' => 0,
        'jml_tdk_siang' => 0,
        'jam_tdk_pagi' => '00:00:00',
        'jam_tdk_malam' => '00:00:00',
        'jam_tdk_siang' => '00:00:00',
        'response_tdk_pagi' => '',
        'response_tdk_siang' => '',
        'response_tdk_malam' => '',
        'status' => 1,
    ];

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_trx_tindakan' => 'integer',
            'jml' => 'integer',
            'jml_tdk_pagi' => 'integer',
            'jml_tdk_malam' => 'integer',
            'jml_tdk_siang' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<ProcedureOrder, $this> */
    public function procedureOrder(): BelongsTo
    {
        return $this->belongsTo(ProcedureOrder::class, 'id_trx_tindakan')->withDeleted();
    }
}
