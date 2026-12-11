<?php

namespace App\Models\Examination;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Employee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pelaksana / jasa medis tindakan (`trx_tindakan_jasa_medis`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_trx_tindakan
 * @property int $id_aktor
 * @property CarbonInterface $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property int $id_user
 * @property int $status
 * @property string|null $jenis_waktu
 * @property-read ProcedureOrder|null $procedureOrder
 * @property-read Employee|null $actor
 */
#[Table('trx_tindakan_jasa_medis', timestamps: false)]
#[Fillable(['id_trx_tindakan', 'id_aktor', 'status', 'jenis_waktu', 'created_at'])]
final class ProcedureMedicalFee extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    /** @var array<string, mixed> */
    protected $attributes = [
        'status' => 1,
        'updated_at' => DeletedMarker::ZERO,
        'deleted_at' => DeletedMarker::ZERO,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_trx_tindakan' => 'integer',
            'id_aktor' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProcedureOrder, $this> */
    public function procedureOrder(): BelongsTo
    {
        return $this->belongsTo(ProcedureOrder::class, 'id_trx_tindakan');
    }

    /** @return BelongsTo<Employee, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_aktor')->withDeleted();
    }
}
