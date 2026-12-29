<?php

namespace App\Actions\Admission;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Admission\Admission;
use App\Models\Admission\Queue;
use App\Models\Billing\BillingVisitState;
use App\Models\MasterData\DoctorSchedule;
use App\Models\Scopes\NotDeletedScope;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class QueueNumberAllocator
{
    public const string ADMISSION_LOCK_NAME = 'simrs_admission_write';

    public function nextNumber(int $polyclinicId, string $dateYmd, bool $lock = false): string
    {
        $query = Queue::query()
            ->withDeleted()
            ->where('id_poliklinik', $polyclinicId)
            ->whereDate('tanggal', $dateYmd);

        if ($lock) {
            $query->lockForUpdate();
        }

        $maxSequence = 0;
        foreach ($query->pluck('no_antrian') as $rawNumber) {
            $digits = preg_replace('/\D+/', '', (string) $rawNumber);
            if ($digits !== null && $digits !== '') {
                $maxSequence = max($maxSequence, (int) $digits);
            }
        }

        return str_pad((string) ($maxSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    public function ensureScheduledDoctor(int $polyclinicId, int $doctorId, string $dateYmd, ?string $timeHis = null): bool
    {
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $dateYmd, new DateTimeZone('Asia/Jakarta'));
        $dayIndex = $dt instanceof DateTimeImmutable ? (int) $dt->format('N') : (int) now('Asia/Jakarta')->format('N');
        $dayName = DoctorSchedule::DAY_NAMES[$dayIndex];

        $schedules = DoctorSchedule::query()
            ->where('id_poliklinik', $polyclinicId)
            ->where('id_dokter', $doctorId)
            ->where('libur', false)
            ->where(function ($query) use ($dayIndex, $dayName): void {
                $query->where('index_hari', $dayIndex)
                    ->orWhereRaw('LOWER(hari_praktik) = ?', [strtolower($dayName)]);
            })
            ->get(['id', 'jam_mulai', 'jam_selesai']);

        if ($schedules->isEmpty()) {
            return false;
        }

        if ($timeHis === null || trim($timeHis) === '') {
            return true;
        }

        $trimmedTime = trim($timeHis);
        $normalizedTime = strlen($trimmedTime) === 5 ? $trimmedTime.':00' : substr($trimmedTime, 0, 8);

        foreach ($schedules as $schedule) {
            $start = trim((string) ($schedule->jam_mulai ?? ''));
            $end = trim((string) ($schedule->jam_selesai ?? ''));

            if ($start === '' || $end === '') {
                return true;
            }

            if (strlen($start) === 5) {
                $start .= ':00';
            }
            if (strlen($end) === 5) {
                $end .= ':00';
            }

            if ($start <= $end) {
                if ($normalizedTime >= $start && $normalizedTime <= $end) {
                    return true;
                }
            } elseif ($normalizedTime >= $start || $normalizedTime <= $end) {
                return true;
            }
        }

        return false;
    }

    public function hasActiveDuplicateVisit(int $patientId, int $polyclinicId, string $dateYmd, ?int $ignoreAdmissionId = null): bool
    {
        $query = DB::table('trx_visit')
            ->join('trx_admisi', 'trx_admisi.id', '=', 'trx_visit.id_admisi')
            ->where('trx_admisi.id_pasien', $patientId)
            ->where('trx_admisi.status', ActiveFlag::Active->value)
            ->whereNull('trx_admisi.deleted_at')
            ->where('trx_visit.status', 1)
            ->where('trx_visit.id_poliklinik', $polyclinicId)
            ->whereDate('trx_admisi.waktu_admisi', $dateYmd)
            ->where(function (Builder $sub): void {
                NotDeletedScope::constrain($sub, 'trx_visit.deleted_at', DeletedMarker::ZeroDate);
            });

        if ($ignoreAdmissionId !== null) {
            $query->where('trx_admisi.id', '!=', $ignoreAdmissionId);
        }

        return $query->lockForUpdate()->exists();
    }

    public function hasUnpaidBilling(int $patientId, ?int $ignoreAdmissionId = null, bool $lock = true): bool
    {
        $query = DB::table('trx_visit')
            ->join('trx_admisi', 'trx_admisi.id', '=', 'trx_visit.id_admisi')
            ->leftJoin('billing_visit_states as bvs', 'bvs.id_visit', '=', 'trx_visit.id')
            ->where('trx_admisi.id_pasien', $patientId)
            ->where('trx_admisi.status', ActiveFlag::Active->value)
            ->whereNull('trx_admisi.deleted_at')
            ->where('trx_visit.status', 1)
            ->where(function (Builder $sub): void {
                NotDeletedScope::constrain($sub, 'trx_visit.deleted_at', DeletedMarker::ZeroDate);
            })
            ->where(function (Builder $billPresence): void {
                $billPresence->whereExists(function ($tbQuery): void {
                    $tbQuery->selectRaw('1')
                        ->from('trx_billing as tb')
                        ->where(function ($link): void {
                            $link->whereColumn('tb.id_visit', 'trx_visit.id')
                                ->orWhere(function ($legacy): void {
                                    $legacy->whereColumn('tb.id_admisi', 'trx_admisi.id')
                                        ->whereNull('tb.id_visit');
                                });
                        })
                        ->where('tb.status', '1')
                        ->whereNull('tb.deleted_at')
                        ->whereRaw("LOWER(TRIM(COALESCE(tb.status_lunas, 'belum bayar'))) IN ('', 'belum bayar', 'belum_lunas', 'kurang bayar', 'menunggu bayar')");
                })->orWhereExists(function ($orphanDetail): void {
                    $orphanDetail->selectRaw('1')
                        ->from('trx_billing_detail as tbd_o')
                        ->whereNull('tbd_o.id_billing')
                        ->whereColumn('tbd_o.id_visit', 'trx_visit.id')
                        ->where('tbd_o.status', 1)
                        ->whereNull('tbd_o.deleted_at')
                        ->whereRaw("LOWER(TRIM(COALESCE(tbd_o.status_lunas, 'belum bayar'))) IN ('', 'belum bayar', 'belum_lunas', 'kurang bayar', 'menunggu bayar')");
                });
            })
            ->where(function (Builder $sub): void {
                $sub->whereNull('bvs.bill_status')
                    ->orWhere('bvs.bill_status', '!=', BillingVisitState::STATUS_CANCELLED);
            })
            ->where(function (Builder $sub): void {
                $sub->whereNull('bvs.guarantor_claim_status')
                    ->orWhere('bvs.guarantor_claim_status', '!=', BillingVisitState::CLAIM_VERIFIED);
            })
            ->whereRaw('EXISTS (
                SELECT 1
                FROM trx_billing_detail AS tbd
                WHERE tbd.status = 1
                  AND tbd.deleted_at IS NULL
                  AND (tbd.id_visit IS NULL OR tbd.id_visit = trx_visit.id)
                  AND (
                      (tbd.id_billing IS NULL AND tbd.id_visit = trx_visit.id)
                      OR EXISTS (
                          SELECT 1
                          FROM trx_billing AS tb_act
                          WHERE tb_act.id = tbd.id_billing
                            AND tb_act.status = \'1\'
                            AND tb_act.deleted_at IS NULL
                            AND (tb_act.id_visit = trx_visit.id OR (tb_act.id_visit IS NULL AND tb_act.id_admisi = trx_admisi.id))
                      )
                  )
            )')
            ->whereRaw('(
                EXISTS (
                    SELECT 1
                    FROM trx_billing_detail AS tbd
                    WHERE tbd.status = 1
                      AND tbd.deleted_at IS NULL
                      AND (tbd.id_visit IS NULL OR tbd.id_visit = trx_visit.id)
                      AND (
                          (tbd.id_billing IS NULL AND tbd.id_visit = trx_visit.id)
                          OR EXISTS (
                              SELECT 1
                              FROM trx_billing AS tb_unp
                              WHERE tb_unp.id = tbd.id_billing
                                AND tb_unp.status = \'1\'
                                AND tb_unp.deleted_at IS NULL
                                AND (tb_unp.id_visit = trx_visit.id OR (tb_unp.id_visit IS NULL AND tb_unp.id_admisi = trx_admisi.id))
                          )
                      )
                      AND tbd.harga IS NULL
                      AND (COALESCE(tbd.jumlah_item, 0) != 0 OR COALESCE(tbd.total, 0) <= 0)
                )
                OR (
                    (
                        SELECT COALESCE(SUM('.$this->detailSubtotalSqlExpression('tbd').'), 0)
                        FROM trx_billing_detail AS tbd
                        WHERE tbd.status = 1
                          AND tbd.deleted_at IS NULL
                          AND (tbd.id_visit IS NULL OR tbd.id_visit = trx_visit.id)
                          AND (
                              (tbd.id_billing IS NULL AND tbd.id_visit = trx_visit.id)
                              OR EXISTS (
                                  SELECT 1
                                  FROM trx_billing AS tb_sub
                                  WHERE tb_sub.id = tbd.id_billing
                                    AND tb_sub.status = \'1\'
                                    AND tb_sub.deleted_at IS NULL
                                    AND (tb_sub.id_visit = trx_visit.id OR (tb_sub.id_visit IS NULL AND tb_sub.id_admisi = trx_admisi.id))
                              )
                          )
                    )
                    - (
                        SELECT COALESCE(SUM(CASE WHEN COALESCE(tb_d1.diskon, 0) > 0 THEN tb_d1.diskon ELSE 0 END), 0)
                        FROM trx_billing AS tb_d1
                        WHERE tb_d1.status = \'1\'
                          AND tb_d1.deleted_at IS NULL
                          AND (tb_d1.id_visit = trx_visit.id OR (tb_d1.id_visit IS NULL AND tb_d1.id_admisi = trx_admisi.id))
                    )
                    - (
                        SELECT COALESCE(SUM(tdd.diskon_total), 0)
                        FROM trx_billing_detail_diskon AS tdd
                        JOIN trx_billing AS tb_d2 ON tb_d2.id = tdd.id_billing
                        WHERE tb_d2.status = \'1\'
                          AND tb_d2.deleted_at IS NULL
                          AND COALESCE(tb_d2.diskon, 0) <= 0
                          AND (tb_d2.id_visit = trx_visit.id OR (tb_d2.id_visit IS NULL AND tb_d2.id_admisi = trx_admisi.id))
                          AND tdd.status = \'1\'
                          AND tdd.deleted_at IS NULL
                          AND NOT EXISTS (
                              SELECT 1
                              FROM billing_payments AS bp
                              WHERE bp.id_discount_record = tdd.id
                          )
                    )
                    - (
                        SELECT COALESCE(SUM(
                            CASE
                                WHEN EXISTS (
                                    SELECT 1
                                    FROM billing_payments AS bp_ex
                                    WHERE bp_ex.id_billing = tb_p.id
                                ) THEN (
                                    SELECT COALESCE(SUM(bp_sum.amount), 0)
                                    FROM billing_payments AS bp_sum
                                    WHERE bp_sum.id_billing = tb_p.id
                                      AND bp_sum.status = \'posted\'
                                )
                                ELSE COALESCE(
                                    NULLIF(tb_p.bayar, 0),
                                    CASE
                                        WHEN COALESCE(tb_p.total_bayar, 0) > COALESCE(tb_p.kembali, 0)
                                            THEN COALESCE(tb_p.total_bayar, 0) - COALESCE(tb_p.kembali, 0)
                                        ELSE 0
                                    END
                                )
                            END
                        ), 0)
                        FROM trx_billing AS tb_p
                        WHERE tb_p.status = \'1\'
                          AND tb_p.deleted_at IS NULL
                          AND (tb_p.id_visit = trx_visit.id OR (tb_p.id_visit IS NULL AND tb_p.id_admisi = trx_admisi.id))
                    )
                    - (
                        SELECT COALESCE(SUM('.$this->detailSubtotalSqlExpression('tbd_p').'), 0)
                        FROM trx_billing_detail AS tbd_p
                        WHERE tbd_p.id_billing IS NULL
                          AND tbd_p.id_visit = trx_visit.id
                          AND tbd_p.status = 1
                          AND tbd_p.deleted_at IS NULL
                          AND LOWER(TRIM(COALESCE(tbd_p.status_lunas, \'\'))) = \'sudah bayar\'
                    )
                ) > 0
            )');

        if ($ignoreAdmissionId !== null) {
            $query->where('trx_admisi.id', '!=', $ignoreAdmissionId);
        }

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->exists();
    }

    private function detailSubtotalSqlExpression(string $alias): string
    {
        return "CASE
            WHEN COALESCE({$alias}.harga, 0) > 0 THEN
                CASE
                    WHEN (ROUND({$alias}.harga, 0) * (CASE WHEN COALESCE({$alias}.jumlah_item, 1) > 1 THEN {$alias}.jumlah_item ELSE 1 END)) > COALESCE({$alias}.diskon, 0)
                        THEN (ROUND({$alias}.harga, 0) * (CASE WHEN COALESCE({$alias}.jumlah_item, 1) > 1 THEN {$alias}.jumlah_item ELSE 1 END)) - COALESCE({$alias}.diskon, 0)
                    ELSE 0
                END
            WHEN COALESCE({$alias}.total, 0) > 0 AND COALESCE({$alias}.jumlah_item, 0) = 0 THEN
                CASE
                    WHEN ROUND({$alias}.total, 0) > COALESCE({$alias}.diskon, 0)
                        THEN ROUND({$alias}.total, 0) - COALESCE({$alias}.diskon, 0)
                    ELSE 0
                END
            WHEN {$alias}.harga IS NOT NULL THEN 0
            WHEN COALESCE({$alias}.sub_total, 0) > 0 THEN COALESCE({$alias}.sub_total, 0)
            ELSE 0
        END";
    }

    /** @return array<int|string, string|\Closure> */
    public static function detailRelations(bool $includeArchivedPatient = false): array
    {
        return [
            'patient' => static function (BelongsTo $patient) use ($includeArchivedPatient): void {
                $patient->select([
                    'id', 'id_mpi', 'id_jenis_asuransi', 'no_bpjs', 'no_rm', 'alergi', 'ket_alergi',
                    'fast_track', 'type', 'status', 'deleted_at',
                ]);
                if ($includeArchivedPatient) {
                    $patient->withoutGlobalScope(NotDeletedScope::class);
                }
            },
            'patient.person:id,no_ktp,nama,tempat_lahir,tgl_lahir,gender,no_hp,alamat,ihs_id,hak_kelas,nama_keluarga_dekat,hubungan_keluarga_dekat,nohp_keluarga_dekat,alamat_keluarga_dekat,deleted_at',
            'patient.guarantor:id,jenis_asuransi,type,kode',
            'guarantor:id,jenis_asuransi,type,kode',
            'referralSource:id,kode,nama,is_inacbg',
            'latestVisit:id,id_admisi,id_poliklinik,id_dokter,status_dilayani,cek_farmasi,cek_billing,cek_lunas_visit,kasus,status,deleted_at,kode_booking',
            'latestVisit.polyclinic:id,kode,nama,jenis,status',
            'latestVisit.doctor:id,id_mpi,id_spesialisasi,status',
            'latestVisit.doctor.person:id,nama',
            'latestVisit.doctor.specialization:id,kode,nama_spesialisasi,title',
            'latestVisit.queue:id,id_admisi,id_visit,id_poliklinik,id_dokter,no_antrian,tanggal,dilayani,status_panggil,status,deleted_at',
            'queue:id,id_admisi,id_visit,id_poliklinik,id_dokter,no_antrian,tanggal,dilayani,status_panggil,status,deleted_at',
        ];
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function withLock(callable $callback): mixed
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return $callback();
        }

        $lockResult = DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [self::ADMISSION_LOCK_NAME]);
        $acquired = is_object($lockResult) ? (int) ($lockResult->acquired ?? 0) : 0;
        if ($acquired !== 1) {
            throw new ServiceUnavailableHttpException(5, 'Sistem sedang memproses pendaftaran/admisi serentak. Silakan coba kembali.');
        }

        try {
            return $callback();
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [self::ADMISSION_LOCK_NAME]);
        }
    }

    public function refreshAdmission(Admission $admission): Admission
    {
        return $admission->load(self::detailRelations());
    }
}
