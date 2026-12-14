<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\Admission\Admission;
use App\Models\Admission\AdmissionAuditLog;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class UpdateAdmission
{
    public function __construct(private readonly QueueNumberAllocator $allocator) {}

    /** @param array<string, mixed> $payload */
    public function handle(int $admissionId, array $payload): Admission
    {
        return $this->allocator->withLock(function () use ($admissionId, $payload): Admission {
            return DB::transaction(function () use ($admissionId, $payload): Admission {
                $admission = Admission::query()
                    ->whereKey($admissionId)
                    ->lockForUpdate()
                    ->first();

                if (! $admission instanceof Admission) {
                    throw new NotFoundHttpException('Data admisi tidak ditemukan.');
                }

                $patient = Patient::query()->whereKey($admission->id_pasien)->first();
                if (! $patient instanceof Patient) {
                    throw new NotFoundHttpException('Data pasien untuk admisi ini tidak ditemukan.');
                }

                if (($payload['visit_id'] ?? null) !== null) {
                    $visit = Visit::query()
                        ->where('id_admisi', $admission->id)
                        ->whereKey((int) $payload['visit_id'])
                        ->lockForUpdate()
                        ->first();

                    if (! $visit instanceof Visit) {
                        throw ValidationException::withMessages([
                            'visit_id' => ['Kunjungan tidak sesuai dengan admisi yang dipilih.'],
                        ]);
                    }
                } else {
                    $visit = Visit::query()
                        ->where('id_admisi', $admission->id)
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->first();
                }

                if (! $visit instanceof Visit) {
                    throw new NotFoundHttpException('Data kunjungan untuk admisi ini tidak ditemukan.');
                }

                $admissionVisits = Visit::query()
                    ->where('id_admisi', $admission->id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->get();
                $hasLockedVisitInAdmission = $visit->isServiceLocked()
                    || $admissionVisits->contains(static fn (Visit $v): bool => $v->isServiceLocked());

                $newPolyclinicId = (int) $payload['polyclinic_id'];
                $newDoctorId = (int) $payload['doctor_id'];
                $oldPolyclinicId = (int) $visit->id_poliklinik;
                $oldDoctorId = (int) $visit->id_dokter;

                $oldGuarantorId = (int) $admission->id_jenis_asuransi;
                $newGuarantorId = (int) $payload['guarantor_id'];
                $oldDate = $admission->waktu_admisi?->format('Y-m-d') ?? now('Asia/Jakarta')->format('Y-m-d');
                $oldTime = $admission->waktu_admisi?->format('H:i:s') ?? now('Asia/Jakarta')->format('H:i:s');
                $newDate = (string) $payload['admission_date'];
                $newDatetime = (string) $payload['admission_datetime'];
                $newTime = substr($newDatetime, 11, 8);
                $dateChanged = ($payload['has_date_change'] ?? false) && $newDate !== $oldDate;
                $timeChanged = ($payload['has_time_change'] ?? false) && $newTime !== $oldTime;
                $datetimeChanged = $dateChanged || $timeChanged;
                $reason = isset($payload['reason']) && is_string($payload['reason']) ? trim($payload['reason']) : '';

                if ($visit->isServiceLocked()) {
                    if ($newPolyclinicId !== $oldPolyclinicId || $newDoctorId !== $oldDoctorId) {
                        throw ValidationException::withMessages([
                            'polyclinic_id' => ['Pelayanan, farmasi, atau billing pasien sudah diproses. Data poliklinik dan dokter dikunci.'],
                        ]);
                    }
                } elseif ($visit->isInProgress() && $newPolyclinicId !== $oldPolyclinicId) {
                    throw ValidationException::withMessages([
                        'polyclinic_id' => ['Pasien sedang dalam proses pemeriksaan klinis di poliklinik. Perubahan poliklinik dibatasi.'],
                    ]);
                }

                if ($hasLockedVisitInAdmission) {
                    if ($newGuarantorId !== $oldGuarantorId) {
                        throw ValidationException::withMessages([
                            'guarantor_id' => ['Pelayanan, farmasi, atau billing pada kunjungan admisi ini sudah diproses. Penjamin/asuransi dikunci.'],
                        ]);
                    }
                    if ($datetimeChanged) {
                        throw ValidationException::withMessages([
                            'admission_datetime' => ['Pelayanan, farmasi, atau billing pada kunjungan admisi ini sudah diproses. Waktu admisi dikunci.'],
                        ]);
                    }
                }

                if ($datetimeChanged) {
                    foreach ($admissionVisits as $admVisit) {
                        if ($admVisit->waktu_selesai_periksa !== null && $newDatetime > $admVisit->waktu_selesai_periksa->format('Y-m-d H:i:s')) {
                            throw ValidationException::withMessages([
                                'admission_datetime' => ['Waktu admisi tidak boleh melebihi waktu selesai pemeriksaan pada kunjungan admisi ini.'],
                            ]);
                        }
                    }
                }

                if ($newPolyclinicId !== $oldPolyclinicId && mb_strlen($reason) < 3) {
                    throw ValidationException::withMessages([
                        'reason' => ['Alasan pindah poliklinik wajib diisi minimal 3 karakter (BR-12).'],
                    ]);
                }

                $polyclinic = Polyclinic::query()->whereKey($newPolyclinicId)->lockForUpdate()->first();
                if (! $polyclinic instanceof Polyclinic || ($newPolyclinicId !== $oldPolyclinicId && $polyclinic->status !== ActiveFlag::Active)) {
                    throw ValidationException::withMessages([
                        'polyclinic_id' => ['Poliklinik yang dipilih tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $doctor = Doctor::query()->whereKey($newDoctorId)->lockForUpdate()->first();
                if (! $doctor instanceof Doctor || ($newDoctorId !== $oldDoctorId && $doctor->status !== ActiveFlag::Active)) {
                    throw ValidationException::withMessages([
                        'doctor_id' => ['Dokter yang dipilih tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $guarantorId = (int) $payload['guarantor_id'];
                $guarantor = Guarantor::query()->whereKey($guarantorId)->lockForUpdate()->first();
                if (! $guarantor instanceof Guarantor || ($guarantorId !== (int) $admission->id_jenis_asuransi && ! $guarantor->isActive())) {
                    throw ValidationException::withMessages([
                        'guarantor_id' => ['Jenis asuransi / penjamin tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $referralSource = null;
                if (($payload['referral_source_id'] ?? null) !== null) {
                    $refId = (int) $payload['referral_source_id'];
                    $referralSource = ReferralSource::query()->whereKey($refId)->lockForUpdate()->first();
                    if (! $referralSource instanceof ReferralSource || ($refId !== (int) $admission->id_asal_rujukan && ! $referralSource->isActive())) {
                        throw ValidationException::withMessages([
                            'referral_source_id' => ['Asal rujukan tidak ditemukan atau tidak aktif.'],
                        ]);
                    }
                }

                $clinicOrDoctorOrDateChanged = $newPolyclinicId !== $oldPolyclinicId
                    || $newDoctorId !== $oldDoctorId
                    || $datetimeChanged;

                if ($clinicOrDoctorOrDateChanged && ! $visit->isServiceLocked()) {
                    if (! $this->allocator->ensureScheduledDoctor($polyclinic->id, $doctor->id, $newDate, $newTime)) {
                        throw ValidationException::withMessages([
                            'doctor_id' => ['Dokter yang dipilih tidak memiliki jadwal praktik aktif pada poliklinik, tanggal, dan jam tersebut.'],
                        ]);
                    }
                }

                if ($datetimeChanged) {
                    foreach ($admissionVisits as $admVisit) {
                        if ($admVisit->id === $visit->id) {
                            continue;
                        }
                        if (! $this->allocator->ensureScheduledDoctor((int) $admVisit->id_poliklinik, (int) $admVisit->id_dokter, $newDate, $newTime)) {
                            throw ValidationException::withMessages([
                                'admission_datetime' => ['Dokter pada kunjungan lain dalam admisi ini tidak memiliki jadwal praktik aktif pada tanggal dan jam tersebut.'],
                            ]);
                        }
                    }
                }

                $clinicOrDateChanged = $newPolyclinicId !== $oldPolyclinicId || $dateChanged;
                if ($clinicOrDateChanged && $this->allocator->hasActiveDuplicateVisit($patient->id, $polyclinic->id, $newDate, $admission->id)) {
                    throw ValidationException::withMessages([
                        'polyclinic_id' => ['Pasien sudah memiliki kunjungan aktif pada poliklinik dan tanggal yang sama.'],
                    ]);
                }

                if ($dateChanged) {
                    foreach ($admissionVisits as $admVisit) {
                        if ($admVisit->id === $visit->id) {
                            continue;
                        }
                        if ($this->allocator->hasActiveDuplicateVisit($patient->id, (int) $admVisit->id_poliklinik, $newDate, $admission->id)) {
                            throw ValidationException::withMessages([
                                'admission_datetime' => ['Pasien sudah memiliki kunjungan aktif lain pada poliklinik kunjungan terkait di tanggal tersebut.'],
                            ]);
                        }
                    }
                }

                $isSelfPay = $guarantor->type === GuarantorType::Umum;
                $insuranceNumber = $isSelfPay ? '' : (string) ($payload['insurance_number'] ?? '');

                if ($hasLockedVisitInAdmission && $insuranceNumber !== (string) ($admission->no_bpjs ?? '')) {
                    throw ValidationException::withMessages([
                        'insurance_number' => ['Pelayanan, farmasi, atau billing pada kunjungan admisi ini sudah diproses. Nomor asuransi dikunci.'],
                    ]);
                }

                $referralName = $payload['referral_name'] ?? null;
                if ($referralSource !== null && $this->isSelfReferral($referralSource)) {
                    $referralName = null;
                }

                $kodeBooking = $payload['kode_booking'] ?? null;

                $admissionUpdates = [
                    'id_jenis_asuransi' => $guarantor->id,
                    'no_bpjs' => $insuranceNumber,
                    'waktu_admisi' => $newDatetime,
                    'cara_masuk' => (string) ($payload['cara_masuk'] ?? $admission->cara_masuk ?? 'poliklinik'),
                    'id_asal_rujukan' => $referralSource?->id,
                    'asal_rujukan' => $referralName,
                    'keterangan' => $payload['notes'] ?? null,
                    'kode_booking' => $kodeBooking,
                ];

                if ($payload['has_emergency_contact']) {
                    $emergency = is_array($payload['emergency_contact'] ?? null) ? $payload['emergency_contact'] : [];
                    $admissionUpdates['nama_keluarga_dekat'] = $emergency['name'] ?? null;
                    $admissionUpdates['hubungan_keluarga_dekat'] = $emergency['relationship'] ?? null;
                    $admissionUpdates['nohp_keluarga_dekat'] = $emergency['phone'] ?? null;
                    $admissionUpdates['alamat_keluarga_dekat'] = $emergency['address'] ?? null;
                }

                $admission->update($admissionUpdates);

                $visitUpdates = [
                    'id_poliklinik' => $polyclinic->id,
                    'id_dokter' => $doctor->id,
                    'kode_booking' => is_string($kodeBooking) && $kodeBooking !== '' ? mb_substr($kodeBooking, 0, 15) : null,
                ];
                if ($payload['case_type'] !== null) {
                    $visitUpdates['kasus'] = $payload['case_type'];
                }
                $visit->update($visitUpdates);

                $queue = Queue::query()
                    ->where('id_admisi', $admission->id)
                    ->where('id_visit', $visit->id)
                    ->where('status', ActiveFlag::Active)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                $sharedQueueUpdates = [
                    'tanggal' => $newDate,
                    'is_jkn' => $guarantor->type === GuarantorType::Bpjs ? 1 : 0,
                    'kode_booking' => is_string($kodeBooking) && $kodeBooking !== '' ? mb_substr($kodeBooking, 0, 20) : null,
                    'jenis_asuransi' => $guarantor->type !== null ? strtolower($guarantor->type->value) : 'umum',
                    'no_bpjs' => $insuranceNumber !== '' ? mb_substr($insuranceNumber, 0, 15) : '',
                ];

                if ($queue instanceof Queue) {
                    $queueUpdates = [
                        ...$sharedQueueUpdates,
                        'id_poliklinik' => $polyclinic->id,
                        'id_dokter' => $doctor->id,
                    ];

                    if ($clinicOrDateChanged) {
                        $queueUpdates['no_antrian'] = $this->allocator->nextNumber($polyclinic->id, $newDate, true);
                    }

                    $queue->update($queueUpdates);
                }

                // Sinkronkan antrean dan atribut header kunjungan terbuka lain di admisi yang sama
                $siblingQueues = Queue::query()
                    ->where('id_admisi', $admission->id)
                    ->where('id_visit', '!=', $visit->id)
                    ->where('status', ActiveFlag::Active)
                    ->lockForUpdate()
                    ->get();

                foreach ($siblingQueues as $siblingQueue) {
                    $siblingUpdates = $sharedQueueUpdates;
                    if ($dateChanged) {
                        $siblingUpdates['no_antrian'] = $this->allocator->nextNumber((int) $siblingQueue->id_poliklinik, $newDate, true);
                    }
                    $siblingQueue->update($siblingUpdates);
                }

                $changes = [];
                if ($newPolyclinicId !== $oldPolyclinicId) {
                    $changes['polyclinic_id'] = ['from' => $oldPolyclinicId, 'to' => $newPolyclinicId];
                }
                if ($newDoctorId !== $oldDoctorId) {
                    $changes['doctor_id'] = ['from' => $oldDoctorId, 'to' => $newDoctorId];
                }
                if ($newGuarantorId !== $oldGuarantorId) {
                    $changes['guarantor_id'] = ['from' => $oldGuarantorId, 'to' => $newGuarantorId];
                }
                if ($datetimeChanged) {
                    $changes['waktu_admisi'] = ['from' => "{$oldDate} {$oldTime}", 'to' => $newDatetime];
                }

                if ($changes !== [] || $reason !== '') {
                    AdmissionAuditLog::create([
                        'id_admisi' => $admission->id,
                        'id_visit' => $visit->id,
                        'id_user' => Auth::id(),
                        'action' => $newPolyclinicId !== $oldPolyclinicId ? 'clinic_transfer' : 'update',
                        'reason' => $reason !== '' ? $reason : null,
                        'changes' => $changes,
                    ]);
                }

                if (! $queue instanceof Queue) {
                    $queueNumber = $this->allocator->nextNumber($polyclinic->id, $newDate, true);
                    Queue::create([
                        'id_poliklinik' => $polyclinic->id,
                        'no_rm' => $patient->no_rm,
                        'id_dokter' => $doctor->id,
                        'no_antrian' => $queueNumber,
                        'tanggal' => $newDate,
                        'id_admisi' => $admission->id,
                        'id_visit' => $visit->id,
                        'dilayani' => '0',
                        'status_panggil' => '0',
                        'status' => ActiveFlag::Active,
                        'is_jkn' => $guarantor->type === GuarantorType::Bpjs ? 1 : 0,
                        'kode_booking' => is_string($kodeBooking) && $kodeBooking !== '' ? mb_substr($kodeBooking, 0, 20) : null,
                        'id_pasien' => $patient->id,
                        'jenis_asuransi' => $guarantor->type !== null ? strtolower($guarantor->type->value) : 'umum',
                        'jenis_antrian' => 'Onsite',
                        'no_bpjs' => $insuranceNumber !== '' ? mb_substr($insuranceNumber, 0, 15) : '',
                        'created_at' => now('Asia/Jakarta')->format('Y-m-d H:i:s'),
                    ]);
                }

                return $this->allocator->refreshAdmission($admission);
            });
        });
    }

    private function isSelfReferral(ReferralSource $source): bool
    {
        $code = strtoupper((string) ($source->kode ?? ''));
        $name = (string) ($source->nama ?? '');

        return $code === 'DS' || preg_match('/datang sendiri|sendiri|self/i', $name) === 1;
    }
}
