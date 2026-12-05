<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Baris aktif SIMRS pada `ref_pegawai` memakai `deleted_at DEFAULT CURRENT_TIMESTAMP`,
 * sehingga visibilitas non-arsip memelihara baris `status = '1'` dan baris nonaktif dengan
 * `deleted_at` kosong atau `0000-00-00 00:00:00`.
 *
 * @property int $id
 * @property int|null $id_mpi
 * @property string|null $nip
 * @property int|null $id_jabatan
 * @property ActiveFlag $status
 * @property string|null $ttd
 * @property string|null $deleted_at
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property-read MasterPersonIndex|null $person
 * @property-read Position|null $position
 * @property-read Doctor|null $doctor
 */
#[Table('ref_pegawai', timestamps: false)]
#[Fillable(['id_mpi', 'nip', 'id_jabatan', 'status', 'ttd', 'deleted_at'])]
final class Employee extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/pegawai/';

    protected static function booted(): void
    {
        self::creating(function (self $employee): void {
            if ($employee->getAttribute('deleted_at') === null) {
                $employee->setAttribute('deleted_at', DeletedMarker::ZERO);
            }
        });

        self::addGlobalScope('not_archived', function (Builder $builder): void {
            $statusColumn = $builder->qualifyColumn('status');
            $deletedAtColumn = $builder->qualifyColumn('deleted_at');

            $builder->where(function (Builder $query) use ($statusColumn, $deletedAtColumn): void {
                $query->where($statusColumn, ActiveFlag::Active->value)
                    ->orWhere(function (Builder $inactive) use ($deletedAtColumn): void {
                        $inactive->whereNull($deletedAtColumn)
                            ->orWhere($deletedAtColumn, DeletedMarker::ZERO);
                    });
            });
        });
    }

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::None;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mpi' => 'integer',
            'id_jabatan' => 'integer',
            'id_user' => 'integer',
            'status' => ActiveFlag::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeWithArchived(Builder $query): Builder
    {
        return $query->withoutGlobalScope('not_archived');
    }

    /** @return BelongsTo<MasterPersonIndex, $this> */
    public function person(): BelongsTo
    {
        return $this->belongsTo(MasterPersonIndex::class, 'id_mpi');
    }

    /** @return BelongsTo<Position, $this> */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'id_jabatan');
    }

    /** @return HasOne<Doctor, $this> */
    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class, 'id_mpi', 'id_mpi');
    }
}
