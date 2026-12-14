<?php

namespace App\Actions\Examination;

use App\Models\Billing\BillingDetail;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\RadiologyOrder;
use App\Models\Examination\RadiologyOrderItem;
use App\Models\MasterData\RadiologyGroup;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveRadiologyOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'details.group:id,id_kategori_rad,id_tipe_rad,nama,harga,harga_interpretasi,status',
            'details.group.category:id,nama,status',
            'details.group.type:id,nama,status',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{order: RadiologyOrder, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $radId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $radId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($radId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'radiology')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['order_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? RadiologyOrder::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof RadiologyOrder) {
                        return ['order' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($radId !== null) {
                $existing = RadiologyOrder::query()
                    ->with('details')
                    ->where('id_visit', $visit->id)
                    ->where('status', '1')
                    ->whereKey($radId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof RadiologyOrder) {
                    throw (new ModelNotFoundException)->setModel(RadiologyOrder::class, [$radId]);
                }

                self::assertEditable($existing, $visit->id);
            }

            $groupsById = [];
            foreach ($payload['items'] as $idx => $item) {
                $group = RadiologyGroup::query()
                    ->where('status', 1)
                    ->whereKey((int) $item['group_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $group instanceof RadiologyGroup) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.group_id" => ['Grup pemeriksaan radiologi tidak ditemukan atau tidak aktif.'],
                    ]);
                }
                $groupsById[$group->id] = $group;
            }

            $headerAttrs = [
                'id_visit' => $visit->id,
                'dokter_pengirim' => $payload['doctor_id'] ?? ($existing instanceof RadiologyOrder ? $existing->dokter_pengirim : ($visit->id_dokter > 0 ? $visit->id_dokter : null)),
                'dokter_rad' => $payload['rad_doctor_id'] ?? ($existing instanceof RadiologyOrder ? $existing->dokter_rad : null),
                'radiografer' => $payload['radiographer_id'] ?? ($existing instanceof RadiologyOrder ? $existing->radiografer : null),
                'keterangan' => $payload['notes'] !== '' ? $payload['notes'] : ($existing instanceof RadiologyOrder ? $existing->keterangan : null),
                'detail_rujukan' => $payload['referral_detail'] !== '' ? $payload['referral_detail'] : ($existing instanceof RadiologyOrder ? $existing->detail_rujukan : null),
                'status_pemeriksaan' => 'proses',
                'status' => '1',
            ];

            if ($existing instanceof RadiologyOrder) {
                foreach ($existing->details as $oldDetail) {
                    if ((string) $oldDetail->status !== '1') {
                        continue;
                    }
                    $oldDetail->status = '0';
                    $oldDetail->save();
                    $oldDetail->delete();
                }
                $existing->fill($headerAttrs);
                $existing->save();
                $order = $existing;
            } else {
                $order = RadiologyOrder::create([
                    ...$headerAttrs,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            $now = now('Asia/Jakarta');
            $seenGroupIds = [];
            foreach ($payload['items'] as $item) {
                $gid = (int) $item['group_id'];
                if (isset($seenGroupIds[$gid])) {
                    continue;
                }
                $seenGroupIds[$gid] = true;

                RadiologyOrderItem::create([
                    'id_trx_rad' => $order->id,
                    'id_grup_rad' => $gid,
                    'keterangan' => $item['note'],
                    'status_pemeriksaan' => 0,
                    'interpretasi' => 0,
                    'status' => '1',
                    'created_at' => $now,
                ]);
            }

            if ($radId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'radiology',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['order_id' => $order->id],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return [
                'order' => $order->load(self::relations()),
                'idempotent_replay' => false,
            ];
        });
    }

    public static function assertEditable(RadiologyOrder $order, int $visitId): void
    {
        if (strtolower((string) ($order->status_pemeriksaan ?? 'proses')) !== 'proses') {
            throw ValidationException::withMessages([
                'status_pemeriksaan' => ['Order radiologi sudah selesai dikerjakan dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        if (trim((string) ($order->ihs_id ?? '')) !== '') {
            throw ValidationException::withMessages([
                'ihs_id' => ['Order radiologi sudah terintegrasi ke SatuSehat dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        $groupIds = [];
        foreach ($order->details as $detail) {
            if ((string) $detail->status !== '1') {
                continue;
            }
            if ((int) ($detail->status_pemeriksaan ?? 0) === 1 || (int) $detail->interpretasi === 1) {
                throw ValidationException::withMessages([
                    'status_pemeriksaan' => ['Order radiologi sudah diperiksa/diinterpretasi dan tidak dapat diubah atau dibatalkan.'],
                ]);
            }
            if ($detail->id_grup_rad !== null) {
                $groupIds[] = (int) $detail->id_grup_rad;
            }
        }

        $hasRadExamRows = DB::table('trx_rad_detail_pemeriksaan')
            ->where('id_trx_rad', $order->id)
            ->where('status', '1')
            ->where(static function ($q): void {
                $q->where('status_pemeriksaan', '1')
                    ->orWhere(static function ($sub): void {
                        $sub->whereNotNull('hasil')->where('hasil', '!=', '');
                    });
            })
            ->exists();

        if ($hasRadExamRows) {
            throw ValidationException::withMessages([
                'status_pemeriksaan' => ['Hasil radiologi sudah tercatat sehingga order tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        if ($groupIds !== []) {
            $billed = BillingDetail::query()
                ->where('id_visit', $visitId)
                ->where('jenis', 'RAD')
                ->whereIn('ref_id', $groupIds)
                ->where('status', 1)
                ->lockForUpdate()
                ->exists();

            if ($billed) {
                throw ValidationException::withMessages([
                    'radiology_id' => ['Grup radiologi pada order ini sudah masuk rincian billing dan tidak dapat diubah atau dibatalkan.'],
                ]);
            }
        }
    }
}
