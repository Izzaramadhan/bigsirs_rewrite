<?php

namespace App\Models\Admission;

use App\Enums\ActiveFlag;
use App\Models\Billing\Billing;
use App\Models\Billing\BillingAuditLog;
use App\Models\Billing\BillingDetail;
use App\Models\Billing\BillingItemLink;
use App\Models\Billing\BillingPayment;
use App\Models\Billing\BillingVisitState;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\Examination\ClinicalExamination;
use App\Models\Examination\LabOrder;
use App\Models\Examination\MidwiferyAssessment;
use App\Models\Examination\NursingExamination;
use App\Models\Examination\Odontogram;
use App\Models\Examination\PatientDiagnosis;
use App\Models\Examination\PatientIcd9;
use App\Models\Examination\PrescriptionOrder;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\RadiologyOrder;
use App\Models\Examination\SurgeryReport;
use App\Models\Examination\SurgerySchedule;
use App\Models\Examination\VitalSign;
use App\Models\Examination\VkProcedureLog;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\FollowUpHandling;
use App\Models\MasterData\Polyclinic;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Kunjungan unit layanan SIMRS (`trx_visit`). Memakai ZeroDate untuk baris aktif.
 *
 * @property int $id
 * @property int $id_admisi
 * @property int|null $id_poliklinik
 * @property int $id_dokter
 * @property string $order_visum
 * @property string $rujukan_internal
 * @property int $id_poliklinik_previous
 * @property int $id_perawat
 * @property int $id_user_triase
 * @property string|null $status_dilayani
 * @property string|null $status_triase
 * @property string|null $status_janjian
 * @property string|null $status_surveilans
 * @property string|null $cek_farmasi
 * @property string|null $cek_billing
 * @property string|null $status_akses
 * @property string|null $status_lama_kunjungan
 * @property string|null $kasus
 * @property int $status
 * @property string|null $status_coding
 * @property string|null $cek_lunas_visit
 * @property string|null $kode_booking
 * @property int $id_dpjp_residen
 * @property int|null $id_user
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property CarbonInterface|null $waktu_mulai_periksa
 * @property CarbonInterface|null $waktu_selesai_periksa
 * @property string $deleted_at
 * @property-read Admission|null $admission
 * @property-read Polyclinic|null $polyclinic
 * @property-read Doctor|null $doctor
 * @property-read Employee|null $nurse
 * @property-read Queue|null $queue
 * @property-read VitalSign|null $vitalSign
 * @property-read ClinicalExamination|null $clinicalExamination
 * @property-read NursingExamination|null $nursingExamination
 * @property-read Collection<int, Billing> $billings
 * @property-read Collection<int, BillingDetail> $billingDetails
 * @property-read Collection<int, ProcedureOrder> $procedureOrders
 * @property-read Collection<int, PrescriptionOrder> $prescriptionOrders
 * @property-read Collection<int, LabOrder> $labOrders
 * @property-read Collection<int, RadiologyOrder> $radiologyOrders
 */
#[Table('trx_visit', timestamps: false)]
#[Fillable([
    'id_admisi', 'id_poliklinik', 'id_rs', 'order_visum', 'rujukan_internal',
    'id_poliklinik_previous', 'id_dokter', 'id_perawat', 'id_user_triase',
    'id_penanganan_lanjutan', 'status_dilayani', 'status_triase', 'status_janjian',
    'status_surveilans', 'cek_farmasi', 'cek_billing', 'status_akses',
    'status_lama_kunjungan', 'kasus', 'status', 'status_coding',
    'waktu_mulai_periksa', 'waktu_selesai_periksa', 'id_dpjp_residen', 'cek_lunas_visit',
    'id_jenis_layanan', 'kode_booking', 'kondisi_akhir_pasien',
    'transportasi_pasien_pulang', 'transportasi_pasien_pulang_lain',
    'edukasi_pasien_pulang', 'alasan_rujuk_internal', 'persetujuan_surat_kontrol',
    'created_at',
])]
final class Visit extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const array SERVICE_LOCKED_STATUSES = ['ya'];

    public const array SERVICE_IN_PROGRESS_STATUSES = ['proses'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_admisi' => 'integer',
            'id_poliklinik' => 'integer',
            'id_poliklinik_previous' => 'integer',
            'id_dokter' => 'integer',
            'id_perawat' => 'integer',
            'id_user_triase' => 'integer',
            'id_dpjp_residen' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'waktu_mulai_periksa' => 'datetime',
            'waktu_selesai_periksa' => 'datetime',
        ];
    }

    public function isServiceLocked(): bool
    {
        $serviceStatus = strtolower((string) ($this->status_dilayani ?? 'tidak'));
        $pharmacyChecked = strtolower((string) ($this->cek_farmasi ?? 'tidak'));
        $billingChecked = strtolower((string) ($this->cek_billing ?? 'tidak'));

        return in_array($serviceStatus, self::SERVICE_LOCKED_STATUSES, true)
            || $pharmacyChecked === 'ya'
            || $billingChecked === 'ya';
    }

    public function isInProgress(): bool
    {
        return in_array(strtolower((string) ($this->status_dilayani ?? 'tidak')), self::SERVICE_IN_PROGRESS_STATUSES, true);
    }

    public function canChangePolyclinic(): bool
    {
        return ! $this->isServiceLocked() && ! $this->isInProgress();
    }

    public function canCancel(): bool
    {
        $serviceStatus = strtolower((string) ($this->status_dilayani ?? 'tidak'));
        $pharmacyChecked = strtolower((string) ($this->cek_farmasi ?? 'tidak'));
        $billingChecked = strtolower((string) ($this->cek_billing ?? 'tidak'));

        return $serviceStatus === 'tidak' && $pharmacyChecked !== 'ya' && $billingChecked !== 'ya';
    }

    public function cannotChangeReason(): ?string
    {
        if ($this->isServiceLocked()) {
            return 'Pelayanan, farmasi, atau billing pasien sudah diproses. Data poliklinik dan dokter dikunci.';
        }

        if ($this->isInProgress()) {
            return 'Pasien sedang dalam proses pemeriksaan klinis di poliklinik. Perubahan poliklinik dibatasi.';
        }

        return null;
    }

    /** @return BelongsTo<Admission, $this> */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class, 'id_admisi');
    }

    /** @return BelongsTo<Polyclinic, $this> */
    public function polyclinic(): BelongsTo
    {
        return $this->belongsTo(Polyclinic::class, 'id_poliklinik');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class, 'id_dokter');
    }

    /** @return BelongsTo<Employee, $this> */
    public function nurse(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_perawat');
    }

    /** @return HasOne<Queue, $this> */
    public function queue(): HasOne
    {
        return $this->hasOne(Queue::class, 'id_visit')
            ->ofMany(['id' => 'max'], static function (Builder $query): void {
                $query->where('status', ActiveFlag::Active->value);
            });
    }

    /** @return HasOne<VitalSign, $this> */
    public function vitalSign(): HasOne
    {
        return $this->hasOne(VitalSign::class, 'id_visit')
            ->where('status', 1)
            ->latestOfMany('id');
    }

    /** @return HasOne<ClinicalExamination, $this> */
    public function clinicalExamination(): HasOne
    {
        return $this->hasOne(ClinicalExamination::class, 'id_visit')
            ->where('status', 1)
            ->latestOfMany('id');
    }

    /** @return HasOne<NursingExamination, $this> */
    public function nursingExamination(): HasOne
    {
        return $this->hasOne(NursingExamination::class, 'id_visit')
            ->where('status', 1)
            ->latestOfMany('id');
    }

    /** @return HasOne<MidwiferyAssessment, $this> */
    public function midwiferyAssessment(): HasOne
    {
        return $this->hasOne(MidwiferyAssessment::class, 'id_visit')
            ->where('status', 1)
            ->latestOfMany('id');
    }

    /** @return HasMany<Billing, $this> */
    public function billings(): HasMany
    {
        return $this->hasMany(Billing::class, 'id_visit')
            ->where('status', '1')
            ->orderByDesc('id');
    }

    /** @return HasMany<BillingDetail, $this> */
    public function billingDetails(): HasMany
    {
        return $this->hasMany(BillingDetail::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasOne<BillingVisitState, $this> */
    public function billingVisitState(): HasOne
    {
        return $this->hasOne(BillingVisitState::class, 'id_visit');
    }

    /** @return HasMany<BillingItemLink, $this> */
    public function billingItemLinks(): HasMany
    {
        return $this->hasMany(BillingItemLink::class, 'id_visit')->orderBy('id');
    }

    /** @return HasMany<BillingPayment, $this> */
    public function billingPayments(): HasMany
    {
        return $this->hasMany(BillingPayment::class, 'id_visit')->orderByDesc('id');
    }

    /** @return HasMany<BillingAuditLog, $this> */
    public function billingAuditLogs(): HasMany
    {
        return $this->hasMany(BillingAuditLog::class, 'id_visit')->orderByDesc('id');
    }

    /** @return HasMany<ProcedureOrder, $this> */
    public function procedureOrders(): HasMany
    {
        return $this->hasMany(ProcedureOrder::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<PatientDiagnosis, $this> */
    public function diagnoses(): HasMany
    {
        return $this->hasMany(PatientDiagnosis::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('kategori')
            ->orderBy('id');
    }

    /** @return HasMany<PatientIcd9, $this> */
    public function icd9Procedures(): HasMany
    {
        return $this->hasMany(PatientIcd9::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<Odontogram, $this> */
    public function odontograms(): HasMany
    {
        return $this->hasMany(Odontogram::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<PrescriptionOrder, $this> */
    public function prescriptionOrders(): HasMany
    {
        return $this->hasMany(PrescriptionOrder::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<LabOrder, $this> */
    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class, 'id_visit')
            ->where('status', 1)
            ->orderBy('id');
    }

    /** @return HasMany<RadiologyOrder, $this> */
    public function radiologyOrders(): HasMany
    {
        return $this->hasMany(RadiologyOrder::class, 'id_visit')
            ->where('status', '1')
            ->orderBy('id');
    }

    /** @return BelongsTo<FollowUpHandling, $this> */
    public function followUpHandling(): BelongsTo
    {
        return $this->belongsTo(FollowUpHandling::class, 'id_penanganan_lanjutan')->withDeleted();
    }

    /** @return HasMany<SurgerySchedule, $this> */
    public function surgerySchedules(): HasMany
    {
        return $this->hasMany(SurgerySchedule::class, 'id_visit')
            ->where('status', 1)
            ->orderByDesc('id');
    }

    /** @return HasMany<SurgeryReport, $this> */
    public function surgeryReports(): HasMany
    {
        return $this->hasMany(SurgeryReport::class, 'id_visit')
            ->where('status', 1)
            ->orderByDesc('id');
    }

    /** @return HasMany<VkProcedureLog, $this> */
    public function vkProcedureLogs(): HasMany
    {
        return $this->hasMany(VkProcedureLog::class, 'id_visit')
            ->where('status', 1)
            ->orderByDesc('id');
    }
}
