<?php

namespace App\Models\MasterData;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $id_jenis_tarif
 * @property int|null $id_kategori
 * @property string|null $nama
 * @property string|null $kode
 * @property int|null $harga
 * @property string|null $satuan
 * @property string $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int|null $id_user
 * @property string|null $icd9_code
 * @property-read ProcedureCategory|null $category
 * @property-read TariffType|null $primaryTariffType
 * @property-read Icd9Cm|null $icd9Cm
 * @property-read Collection<int, MedicalProcedureTariffComponent> $tariffComponents
 * @property-read Collection<int, Polyclinic> $polyclinics
 * @property-read Collection<int, ReportGroup> $reportGroups
 * @property-read Collection<int, ProcedureUserMapping> $userMappings
 */
#[Table('ref_tarif_tindakan', timestamps: false)]
#[Fillable(['id_jenis_tarif', 'id_kategori', 'nama', 'kode', 'harga', 'satuan', 'status', 'icd9_code'])]
final class MedicalProcedure extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/tindakan/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::ZeroDate;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_jenis_tarif' => 'integer',
            'id_kategori' => 'integer',
            'harga' => 'integer',
            'status' => 'string',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ProcedureCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProcedureCategory::class, 'id_kategori');
    }

    /** @return BelongsTo<TariffType, $this> */
    public function primaryTariffType(): BelongsTo
    {
        return $this->belongsTo(TariffType::class, 'id_jenis_tarif');
    }

    /** @return BelongsTo<Icd9Cm, $this> */
    public function icd9Cm(): BelongsTo
    {
        return $this->belongsTo(Icd9Cm::class, 'icd9_code', 'kode');
    }

    /** @return HasMany<MedicalProcedureTariffComponent, $this> */
    public function tariffComponents(): HasMany
    {
        return $this->hasMany(MedicalProcedureTariffComponent::class, 'id_tarif_tindakan')->orderBy('id');
    }

    /** @return BelongsToMany<Polyclinic, $this, MedicalProcedurePolyclinic> */
    public function polyclinics(): BelongsToMany
    {
        return $this->belongsToMany(
            Polyclinic::class,
            'map_tarif_tindakan_poliklinik',
            'id_ref_tarif_tindakan',
            'id_poliklinik',
        )
            ->using(MedicalProcedurePolyclinic::class)
            ->whereNull('map_tarif_tindakan_poliklinik.deleted_at')
            ->orderBy('ref_poliklinik.nama')
            ->orderBy('ref_poliklinik.id');
    }

    /** @return BelongsToMany<ReportGroup, $this, MedicalProcedureReportGroup> */
    public function reportGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            ReportGroup::class,
            'map_tindakan_kelompok_laporan',
            'id_ref_tarif_tindakan',
            'id_kelompok_laporan',
        )
            ->using(MedicalProcedureReportGroup::class)
            ->whereNull('map_tindakan_kelompok_laporan.deleted_at')
            ->orderBy('ref_report_group.nama')
            ->orderBy('ref_report_group.id');
    }

    /** @return HasMany<ProcedureUserMapping, $this> */
    public function userMappings(): HasMany
    {
        return $this->hasMany(ProcedureUserMapping::class, 'id_ref_tindakan')->orderBy('id');
    }
}
