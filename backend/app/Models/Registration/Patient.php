<?php

namespace App\Models\Registration;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Data pasien SIMRS (`ref_pasien`), terhubung ke identitas demografi `master_person_index` via `id_mpi`.
 *
 * @property int $id
 * @property int|null $id_mpi
 * @property int|null $id_penanggung_jawab
 * @property int|null $id_jenis_asuransi
 * @property string|null $no_bpjs
 * @property string|null $no_rm
 * @property string|null $alergi
 * @property string|null $ket_alergi
 * @property ActiveFlag $status
 * @property int|null $log_id_mpi
 * @property string|null $type
 * @property string|null $flag_print
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int|null $id_user
 * @property string|null $fhir_resource_id
 * @property string|null $fast_track
 * @property string|null $ket_fast_track
 * @property-read MasterPersonIndex|null $person
 * @property-read Guarantor|null $guarantor
 */
#[Table('ref_pasien', timestamps: false)]
#[Fillable([
    'id_mpi', 'id_penanggung_jawab', 'id_jenis_asuransi', 'no_bpjs', 'no_rm',
    'alergi', 'ket_alergi', 'status', 'log_id_mpi', 'type', 'flag_print',
    'fhir_resource_id', 'fast_track', 'ket_fast_track', 'created_at',
])]
final class Patient extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'registrasi/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mpi' => 'integer',
            'id_penanggung_jawab' => 'integer',
            'id_jenis_asuransi' => 'integer',
            'log_id_mpi' => 'integer',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    /** @return BelongsTo<MasterPersonIndex, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(MasterPersonIndex::class, 'id_mpi');
    }

    /** @return BelongsTo<Guarantor, $this> */
    public function guarantor(): BelongsTo
    {
        return $this->belongsTo(Guarantor::class, 'id_jenis_asuransi');
    }
}
