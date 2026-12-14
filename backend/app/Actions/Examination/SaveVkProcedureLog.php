<?php

namespace App\Actions\Examination;

use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\ProcedureOrder;
use App\Models\Examination\VkProcedureLog;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveVkProcedureLog
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'procedureOrder:id,id_visit,id_tindakan,status',
            'procedureOrder.procedure:id,kode,nama,status',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{log: VkProcedureLog, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $vkLogId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $vkLogId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($vkLogId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'vk_log')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['vk_log_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? VkProcedureLog::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof VkProcedureLog) {
                        return ['log' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($vkLogId !== null) {
                $existing = VkProcedureLog::query()
                    ->where('id_visit', $visit->id)
                    ->lockForUpdate()
                    ->find($vkLogId);

                if (! $existing instanceof VkProcedureLog) {
                    throw (new ModelNotFoundException)->setModel(VkProcedureLog::class, [$vkLogId]);
                }
            }

            $procedureOrder = ProcedureOrder::query()
                ->where('id_visit', $visit->id)
                ->where('status', 1)
                ->whereKey((int) $payload['procedure_order_id'])
                ->lockForUpdate()
                ->first();

            if (! $procedureOrder instanceof ProcedureOrder) {
                throw ValidationException::withMessages([
                    'procedure_order_id' => ['Tindakan kunjungan yang dipilih tidak valid atau bukan milik kunjungan ini.'],
                ]);
            }

            $attrs = [
                'id_visit' => $visit->id,
                'id_trx_tindakan' => $procedureOrder->id,
                'jml' => (int) $payload['qty'],
                'jam' => (string) $payload['time'],
                'response' => (string) $payload['response_time'],
                'jml_tdk_pagi' => (int) $payload['morning_qty'],
                'jam_tdk_pagi' => (string) $payload['morning_time'],
                'response_tdk_pagi' => (string) $payload['morning_response'],
                'jml_tdk_siang' => (int) $payload['afternoon_qty'],
                'jam_tdk_siang' => (string) $payload['afternoon_time'],
                'response_tdk_siang' => (string) $payload['afternoon_response'],
                'jml_tdk_malam' => (int) $payload['night_qty'],
                'jam_tdk_malam' => (string) $payload['night_time'],
                'response_tdk_malam' => (string) $payload['night_response'],
                'status' => 1,
            ];

            if ($existing instanceof VkProcedureLog) {
                $existing->fill($attrs);
                $existing->save();
                $log = $existing;
            } else {
                $log = VkProcedureLog::create($attrs);
            }

            if ($vkLogId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'vk_log',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['vk_log_id' => $log->id],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return [
                'log' => $log->load(self::relations()),
                'idempotent_replay' => false,
            ];
        });
    }
}
