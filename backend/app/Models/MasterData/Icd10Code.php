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

/**
 * Baris aktif SIMRS pada `ref_diagnosa` memakai `deleted_at DEFAULT CURRENT_TIMESTAMP`,
 * sehingga visibilitas non-arsip memelihara baris `status = '1'` dan baris nonaktif dengan
 * `deleted_at` kosong atau `0000-00-00 00:00:00`.
 *
 * @property int $id
 * @property string|null $code
 * @property string|null $code_root
 * @property string|null $nama
 * @property string|null $nama_en
 * @property string|null $deskripsi
 * @property ActiveFlag|null $riwayat_penyakit
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property string|null $deleted_at
 * @property int|null $id_user
 * @property string|null $ihs_id
 * @property string|null $kode_inacbg
 * @property string|null $deskripsi_inacbg
 * @property float|null $tarif_kelas1
 * @property float|null $tarif_kelas2
 * @property float|null $tarif_kelas3
 * @property float|null $tarif_rawat_jalan
 */
#[Table('ref_diagnosa', timestamps: false)]
#[Fillable([
    'code',
    'code_root',
    'nama',
    'nama_en',
    'deskripsi',
    'riwayat_penyakit',
    'status',
    'deleted_at',
    'ihs_id',
    'kode_inacbg',
    'deskripsi_inacbg',
    'tarif_kelas1',
    'tarif_kelas2',
    'tarif_kelas3',
    'tarif_rawat_jalan',
])]
final class Icd10Code extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/icd10/';

    protected static function booted(): void
    {
        self::creating(function (self $icd10Code): void {
            if ($icd10Code->getAttribute('deleted_at') === null) {
                $icd10Code->setAttribute('deleted_at', DeletedMarker::ZERO);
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
            'riwayat_penyakit' => ActiveFlag::class,
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'tarif_kelas1' => 'float',
            'tarif_kelas2' => 'float',
            'tarif_kelas3' => 'float',
            'tarif_rawat_jalan' => 'float',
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

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    public function isMedicalHistory(): bool
    {
        return $this->riwayat_penyakit === ActiveFlag::Active;
    }
}
