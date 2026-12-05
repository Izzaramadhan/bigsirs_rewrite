<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $id_mpi
 * @property int|null $id_spesialisasi
 * @property string|null $no_str
 * @property string|null $sip
 * @property CarbonInterface|null $masa_berlaku
 * @property ActiveFlag $status
 * @property string|null $kode_dpjp
 * @property string|null $ttd
 * @property string|null $ihs_id
 * @property string|null $kode_antrian
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property-read MasterPersonIndex|null $person
 * @property-read Specialization|null $specialization
 */
#[Table('ref_dokter', timestamps: false)]
#[Fillable([
    'id_mpi', 'id_spesialisasi', 'no_str', 'sip', 'masa_berlaku',
    'status', 'kode_dpjp', 'ttd', 'ihs_id', 'kode_antrian',
])]
final class Doctor extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/dokter/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mpi' => 'integer',
            'id_spesialisasi' => 'integer',
            'masa_berlaku' => 'date',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MasterPersonIndex, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(MasterPersonIndex::class, 'id_mpi');
    }

    /** @return BelongsTo<Specialization, $this> */
    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class, 'id_spesialisasi');
    }
}
