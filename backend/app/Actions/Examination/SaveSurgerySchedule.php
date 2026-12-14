<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Models\Admission\Visit;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\SurgeryReport;
use App\Models\Examination\SurgerySchedule;
use App\Models\MasterData\Bed;
use App\Models\MasterData\Room;
use App\Models\MasterData\RoomClass;
use App\Models\MasterData\Specialization;
use App\Models\MasterData\Ward;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SaveSurgerySchedule
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'bed:id,id_kamar,nama,tersedia,status',
            'bed.room:id,id_bangsal,id_kelas,kode,nama,status',
            'bed.room.ward:id,id_lantai,kode,nama,status',
            'bed.room.roomClass:id,kode,nama,status',
            'specialization:id,kode,nama_spesialisasi,status',
            'polyclinic:id,kode,nama,status',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{schedule: SurgerySchedule, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $scheduleId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $scheduleId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($scheduleId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'surgery_schedule')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['schedule_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? SurgerySchedule::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof SurgerySchedule) {
                        return ['schedule' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($scheduleId !== null) {
                $existing = SurgerySchedule::query()
                    ->where('id_visit', $visit->id)
                    ->lockForUpdate()
                    ->find($scheduleId);

                if (! $existing instanceof SurgerySchedule) {
                    throw (new ModelNotFoundException)->setModel(SurgerySchedule::class, [$scheduleId]);
                }

                self::assertScheduleEditable($visit, $existing);
            }

            $bedQuery = Bed::query()
                ->with(['room.ward.floor.building', 'room.roomClass'])
                ->whereKey((int) $payload['bed_id'])
                ->lockForUpdate();
            Bed::selectHasActiveRanapFlag($bedQuery);
            $bed = $bedQuery->first();

            if (! $bed instanceof Bed || ! $bed->isActive()) {
                throw ValidationException::withMessages([
                    'bed_id' => ['Bed tidak ditemukan atau sudah tidak aktif.'],
                ]);
            }

            $room = $bed->room;
            $ward = $room?->ward;
            $roomClass = $room?->roomClass;
            if (! $room instanceof Room || ! $room->isActive()
                || ! $ward instanceof Ward || ! $ward->isActive()
                || ! $roomClass instanceof RoomClass || ! $roomClass->isActive()
            ) {
                throw ValidationException::withMessages([
                    'bed_id' => ['Kamar, bangsal, atau kelas bed operasi tidak aktif.'],
                ]);
            }

            if ($bed->effectiveAvailability() === 'terpakai') {
                throw ValidationException::withMessages([
                    'bed_id' => ['Bed yang dipilih sedang terpakai dan tidak dapat dijadwalkan untuk operasi.'],
                ]);
            }

            $spec = Specialization::query()->whereKey((int) $payload['specialization_id'])->first();
            if (! $spec instanceof Specialization || $spec->status !== ActiveFlag::Active) {
                throw ValidationException::withMessages([
                    'specialization_id' => ['Spesialisasi operasi tidak ditemukan atau tidak aktif.'],
                ]);
            }

            $scheduledAt = Carbon::parse((string) $payload['scheduled_at'])->format('Y-m-d H:i:s');

            $conflict = SurgerySchedule::query()
                ->where('id_bed', $bed->id)
                ->where('waktu', $scheduledAt)
                ->where('status', 1)
                ->where(static fn ($q) => $q->whereNull('terlaksana')->orWhere('terlaksana', 0))
                ->when($existing instanceof SurgerySchedule, static fn ($q) => $q->where('id', '!=', $existing->id))
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw ValidationException::withMessages([
                    'scheduled_at' => ['Bed dan waktu operasi yang dipilih bentrok dengan jadwal operasi aktif lainnya.'],
                ]);
            }

            $bookingCode = (string) ($payload['booking_code'] ?? '');
            if ($bookingCode === '') {
                $bookingCode = $existing?->kode_booking ?: 'OP-'.now('Asia/Jakarta')->format('ymd').'-'.strtoupper(Str::random(6));
            }

            $attrs = [
                'id_visit' => $visit->id,
                'id_bed' => $bed->id,
                'id_spesialisasi' => $spec->id,
                'id_poliklinik' => $payload['polyclinic_id'] ?? $visit->id_poliklinik,
                'waktu' => $scheduledAt,
                'terlaksana' => $existing instanceof SurgerySchedule ? ($existing->terlaksana ?? 0) : 0,
                'kode_booking' => $bookingCode,
                'jenis_tindakan' => (string) $payload['procedure_type'],
                'status' => 1,
            ];

            if ($existing instanceof SurgerySchedule) {
                $existing->fill($attrs);
                $existing->save();
                $schedule = $existing;
            } else {
                $schedule = SurgerySchedule::create([
                    ...$attrs,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            if ($scheduleId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'surgery_schedule',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['schedule_id' => $schedule->id],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return [
                'schedule' => $schedule->load(self::relations()),
                'idempotent_replay' => false,
            ];
        });
    }

    public static function assertScheduleEditable(Visit $visit, SurgerySchedule $schedule): void
    {
        if ((int) ($schedule->terlaksana ?? 0) === 1) {
            throw ValidationException::withMessages([
                'surgery_schedule_id' => ['Jadwal operasi sudah terlaksana dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        $hasReport = SurgeryReport::query()
            ->where('id_visit', $visit->id)
            ->where('status', 1)
            ->lockForUpdate()
            ->exists();

        if ($hasReport) {
            throw ValidationException::withMessages([
                'surgery_schedule_id' => ['Laporan operasi kunjungan ini sudah tercatat sehingga jadwal operasi terkunci.'],
            ]);
        }
    }
}
