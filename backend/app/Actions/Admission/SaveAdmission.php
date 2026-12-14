<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Enums\GuarantorType;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Admission\Visit;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Guarantor;
use App\Models\MasterData\MasterPersonIndex;
use App\Models\MasterData\Polyclinic;
use App\Models\MasterData\ReferralSource;
use App\Models\Registration\Patient;
use App\Models\Scopes\NotDeletedScope;
use App\Support\Editor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveAdmission
{
    public function __construct(private readonly QueueNumberAllocator $allocator) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{admission: Admission, replayed: bool}
     */
    public function handle(array $payload): array
    {
        return $this->allocator->withLock(function () use ($payload): array {
            return DB::transaction(function () use ($payload): array {
                $actorUserId = Editor::id();
                $idempotencyKey = isset($payload['idempotency_key']) ? trim((string) $payload['idempotency_key']) : '';
                $keyHash = $idempotencyKey !== '' ? hash('sha256', $idempotencyKey) : null;
                $requestHash = $keyHash !== null ? hash('sha256', $this->fingerprintJson($payload)) : null;

                if ($keyHash !== null) {
                    $existingIdem = DB::table('trx_admisi_idempotency')
                        ->where('id_user', $actorUserId)
                        ->where('key_hash', $keyHash)
                        ->lockForUpdate()
                        ->first();

                    if ($existingIdem !== null) {
                        if ($existingIdem->request_hash !== $requestHash) {
                            throw ValidationException::withMessages([
                                'idempotency_key' => ['Kunci idempotensi sudah digunakan untuk payload admisi yang berbeda.'],
                            ]);
                        }

                        $existingAdmission = Admission::query()
                            ->withDeleted()
                            ->with(QueueNumberAllocator::detailRelations())
                            ->find((int) $existingIdem->id_admisi);

                        if ($existingAdmission instanceof Admission) {
                            return ['admission' => $existingAdmission, 'replayed' => true];
                        }
                    }
                }

                $patient = Patient::query()
                    ->whereKey((int) $payload['patient_id'])
                    ->where('status', ActiveFlag::Active->value)
                    ->whereHas('person', function (Builder $personQuery): void {
                        NotDeletedScope::constrain(
                            $personQuery->getQuery(),
                            'master_person_index.deleted_at',
                            (new MasterPersonIndex)->deletedMarker(),
                        );
                    })
                    ->with('person')
                    ->lockForUpdate()
                    ->first();

                if (! $patient instanceof Patient || ! $patient->person instanceof MasterPersonIndex) {
                    throw ValidationException::withMessages([
                        'patient_id' => ['Data pasien tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $polyclinic = Polyclinic::query()
                    ->whereKey((int) $payload['polyclinic_id'])
                    ->where('status', ActiveFlag::Active->value)
                    ->lockForUpdate()
                    ->first();

                if (! $polyclinic instanceof Polyclinic) {
                    throw ValidationException::withMessages([
                        'polyclinic_id' => ['Poliklinik yang dipilih tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $doctor = Doctor::query()
                    ->whereKey((int) $payload['doctor_id'])
                    ->where('status', ActiveFlag::Active->value)
                    ->lockForUpdate()
                    ->first();

                if (! $doctor instanceof Doctor) {
                    throw ValidationException::withMessages([
                        'doctor_id' => ['Dokter yang dipilih tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $guarantor = Guarantor::query()
                    ->whereKey((int) $payload['guarantor_id'])
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->first();

                if (! $guarantor instanceof Guarantor) {
                    throw ValidationException::withMessages([
                        'guarantor_id' => ['Jenis asuransi / penjamin tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $referralSource = null;
                if (($payload['referral_source_id'] ?? null) !== null) {
                    $referralSource = ReferralSource::query()
                        ->whereKey((int) $payload['referral_source_id'])
                        ->where('status', 1)
                        ->lockForUpdate()
                        ->first();

                    if (! $referralSource instanceof ReferralSource) {
                        throw ValidationException::withMessages([
                            'referral_source_id' => ['Asal rujukan tidak ditemukan atau tidak aktif.'],
                        ]);
                    }
                }

                $admissionDate = (string) $payload['admission_date'];
                $admissionDatetime = (string) $payload['admission_datetime'];
                $admissionTime = substr($admissionDatetime, 11, 8);

                if (! $this->allocator->ensureScheduledDoctor($polyclinic->id, $doctor->id, $admissionDate, $admissionTime)) {
                    throw ValidationException::withMessages([
                        'doctor_id' => ['Dokter yang dipilih tidak memiliki jadwal praktik aktif pada poliklinik, tanggal, dan jam tersebut.'],
                    ]);
                }

                if ($this->allocator->hasActiveDuplicateVisit($patient->id, $polyclinic->id, $admissionDate)) {
                    throw ValidationException::withMessages([
                        'polyclinic_id' => ['Pasien sudah memiliki kunjungan aktif pada poliklinik dan tanggal yang sama.'],
                    ]);
                }

                if ($this->allocator->hasUnpaidBilling($patient->id)) {
                    throw ValidationException::withMessages([
                        'patient_id' => ['Pasien ini belum lunas pembayaran. Silahkan lakukan pembayaran di Billing. Atau silahkan hubungi petugas jika mengalami kesulitan.'],
                    ]);
                }

                $isSelfPay = $guarantor->type === GuarantorType::Umum;
                $insuranceNumber = $isSelfPay ? '' : (string) ($payload['insurance_number'] ?? '');

                $referralName = $payload['referral_name'] ?? null;
                if ($referralSource !== null && $this->isSelfReferral($referralSource)) {
                    $referralName = null;
                }

                $emergency = is_array($payload['emergency_contact'] ?? null) ? $payload['emergency_contact'] : [];
                $familyName = $this->emptyToNull($emergency['name'] ?? null) ?? $patient->person->nama_keluarga_dekat;
                $familyRel = $this->emptyToNull($emergency['relationship'] ?? null) ?? $patient->person->hubungan_keluarga_dekat;
                $familyPhone = $this->emptyToNull($emergency['phone'] ?? null) ?? $patient->person->nohp_keluarga_dekat;
                $familyAddr = $this->emptyToNull($emergency['address'] ?? null) ?? $patient->person->alamat_keluarga_dekat;

                $kodeBooking = $this->emptyToNull($payload['kode_booking'] ?? null);
                $nowString = now('Asia/Jakarta')->format('Y-m-d H:i:s');

                $admission = Admission::create([
                    'id_pasien' => $patient->id,
                    'id_jenis_asuransi' => $guarantor->id,
                    'no_bpjs' => $insuranceNumber,
                    'waktu_admisi' => $admissionDatetime,
                    'cara_masuk' => (string) ($payload['cara_masuk'] ?? 'poliklinik'),
                    'id_asal_rujukan' => $referralSource?->id,
                    'asal_rujukan' => $referralName,
                    'keterangan' => $payload['notes'] ?? null,
                    'kode_booking' => $kodeBooking,
                    'nama_keluarga_dekat' => $familyName,
                    'hubungan_keluarga_dekat' => $familyRel,
                    'nohp_keluarga_dekat' => $familyPhone,
                    'alamat_keluarga_dekat' => $familyAddr,
                    'status' => ActiveFlag::Active,
                    'created_at' => $nowString,
                ]);

                $visit = Visit::create([
                    'id_admisi' => $admission->id,
                    'id_poliklinik' => $polyclinic->id,
                    'id_dokter' => $doctor->id,
                    'order_visum' => 'tidak',
                    'rujukan_internal' => '',
                    'id_poliklinik_previous' => 0,
                    'id_perawat' => 0,
                    'id_user_triase' => 0,
                    'id_dpjp_residen' => 0,
                    'status_dilayani' => 'Tidak',
                    'status_triase' => 'Tidak',
                    'status_janjian' => 'Tidak',
                    'status_surveilans' => 'Tidak',
                    'cek_farmasi' => 'Tidak',
                    'cek_billing' => 'Tidak',
                    'status_akses' => 'Close',
                    'kasus' => $payload['case_type'] ?? 'pemeriksaan kasus baru',
                    'status' => 1,
                    'status_coding' => 'belum_coding',
                    'cek_lunas_visit' => 'belum bayar',
                    'waktu_mulai_periksa' => $nowString,
                    'kode_booking' => $kodeBooking !== null ? mb_substr($kodeBooking, 0, 15) : null,
                    'created_at' => $admissionDatetime,
                ]);

                $queueNumber = $this->allocator->nextNumber($polyclinic->id, $admissionDate, true);

                Queue::create([
                    'id_poliklinik' => $polyclinic->id,
                    'no_rm' => $patient->no_rm,
                    'id_dokter' => $doctor->id,
                    'no_antrian' => $queueNumber,
                    'tanggal' => $admissionDate,
                    'id_admisi' => $admission->id,
                    'id_visit' => $visit->id,
                    'dilayani' => '0',
                    'status_panggil' => '0',
                    'status' => ActiveFlag::Active,
                    'is_jkn' => $guarantor->type === GuarantorType::Bpjs ? 1 : 0,
                    'kode_booking' => $kodeBooking !== null ? mb_substr($kodeBooking, 0, 20) : null,
                    'id_pasien' => $patient->id,
                    'jenis_asuransi' => $guarantor->type !== null ? strtolower($guarantor->type->value) : 'umum',
                    'jenis_antrian' => 'Onsite',
                    'no_bpjs' => $insuranceNumber !== '' ? mb_substr($insuranceNumber, 0, 15) : '',
                    'created_at' => $nowString,
                ]);

                if ($keyHash !== null && $requestHash !== null) {
                    DB::table('trx_admisi_idempotency')->insert([
                        'id_user' => $actorUserId,
                        'key_hash' => $keyHash,
                        'request_hash' => $requestHash,
                        'id_admisi' => $admission->id,
                        'created_at' => $nowString,
                    ]);
                }

                return [
                    'admission' => $this->allocator->refreshAdmission($admission),
                    'replayed' => false,
                ];
            });
        });
    }

    private function isSelfReferral(ReferralSource $source): bool
    {
        $code = strtoupper((string) ($source->kode ?? ''));
        $name = (string) ($source->nama ?? '');

        return $code === 'DS' || preg_match('/datang sendiri|sendiri|self/i', $name) === 1;
    }

    private function emptyToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /** @param array<string, mixed> $payload */
    private function fingerprintJson(array $payload): string
    {
        $filtered = $payload;
        unset($filtered['idempotency_key']);

        return (string) json_encode($filtered, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
