<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Admission\Visit;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Icd9Cm;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Transaksi tindakan/prosedur ICD-9-CM per kunjungan (`trx_icd_9`).
 * Memakai ZeroDate untuk baris aktif dan `id_odontogram = 0` untuk kunjungan umum.
 *
 * @property int $id
 * @property int $id_visit
 * @property int $id_odontogram
 * @property int $id_icd_9
 * @property string $group
 * @property int $status
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property int|null $id_user
 * @property-read Visit|null $visit
 * @property-read Icd9Cm|null $icd9
 * @property-read Odontogram|null $odontogram
 */
#[Table('trx_icd_9', timestamps: false)]
#[Fillable(['id_visit', 'id_odontogram', 'id_icd_9', 'group', 'status', 'created_at'])]
final class PatientIcd9 extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'id_odontogram' => 0,
        'group' => 'umum',
        'status' => 1,
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_odontogram' => 'integer',
            'id_icd_9' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Icd9Cm, $this> */
    public function icd9(): BelongsTo
    {
        return $this->belongsTo(Icd9Cm::class, 'id_icd_9')->withDeleted();
    }

    /** @return BelongsTo<Odontogram, $this> */
    public function odontogram(): BelongsTo
    {
        return $this->belongsTo(Odontogram::class, 'id_odontogram')->withDeleted();
    }
}
