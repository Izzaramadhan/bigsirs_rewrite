<?php

namespace App\Actions\Examination;

use App\Models\Billing\BillingDetail;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\LabOrder;
use App\Models\Examination\LabOrderItem;
use App\Models\MasterData\LaboratoryGroup;
use App\Models\MasterData\LaboratoryItem;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLabOrder
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function relations(): array
    {
        return [
            'details.group:id,nama,id_kategori_lab,harga,diskon,harga_jaspel,status',
            'details.item:id,nama,satuan,status',
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{order: LabOrder, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $payload, ?int $labId = null): array
    {
        return DB::transaction(function () use ($visitId, $payload, $labId): array {
            $visit = $this->finder->findOrFail($visitId, lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($payload['idempotency_key'] ?? '');
            if ($labId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'lab')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $replayedId = (int) ($existingKey->response_payload['order_id'] ?? 0);
                    $replayed = $replayedId > 0
                        ? LabOrder::query()->with(self::relations())->where('id_visit', $visit->id)->find($replayedId)
                        : null;
                    if ($replayed instanceof LabOrder) {
                        return ['order' => $replayed, 'idempotent_replay' => true];
                    }
                }
            }

            $existing = null;
            if ($labId !== null) {
                $existing = LabOrder::query()
                    ->with('details')
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->whereKey($labId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof LabOrder) {
                    throw (new ModelNotFoundException)->setModel(LabOrder::class, [$labId]);
                }

                self::assertEditable($existing);
            }

            $resolvedRows = $this->resolveDetailRows($payload['items']);

            $headerAttrs = [
                'id_visit' => $visit->id,
                'dokter_pengirim' => $payload['doctor_id'] ?? ($existing instanceof LabOrder ? $existing->dokter_pengirim : ($visit->id_dokter > 0 ? $visit->id_dokter : null)),
                'dokter_lab' => $payload['lab_doctor_id'] ?? ($existing instanceof LabOrder ? $existing->dokter_lab : null),
                'laboran' => $payload['laboran_id'] ?? ($existing instanceof LabOrder ? $existing->laboran : null),
                'keterangan' => $payload['notes'] !== '' ? $payload['notes'] : ($existing instanceof LabOrder ? $existing->keterangan : null),
                'detail_rujukan' => $payload['referral_detail'] !== '' ? $payload['referral_detail'] : ($existing instanceof LabOrder ? $existing->detail_rujukan : null),
                'status_pemeriksaan' => 'proses',
                'status' => 1,
            ];

            if ($existing instanceof LabOrder) {
                foreach ($existing->details as $oldDetail) {
                    if ((int) $oldDetail->status !== 1) {
                        continue;
                    }
                    $oldDetail->status = 0;
                    $oldDetail->save();
                    $oldDetail->delete();
                }
                $existing->fill($headerAttrs);
                $existing->save();
                $order = $existing;
            } else {
                $order = LabOrder::create([
                    ...$headerAttrs,
                    'created_at' => now('Asia/Jakarta'),
                ]);
            }

            $now = now('Asia/Jakarta');
            foreach ($resolvedRows as $row) {
                LabOrderItem::create([
                    'id_trx_lab' => $order->id,
                    'id_grup_lab' => $row['group_id'],
                    'id_item_lab' => $row['item_id'],
                    'nama_grup_lab' => $row['group_name'],
                    'catatan' => $row['note'],
                    'status_pemeriksaan' => 'proses',
                    'status' => 1,
                    'created_at' => $now,
                ]);
            }

            if ($labId === null && $idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'lab',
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

    public static function assertEditable(LabOrder $order): void
    {
        if (strtolower((string) ($order->status_pemeriksaan ?? 'proses')) !== 'proses') {
            throw ValidationException::withMessages([
                'status_pemeriksaan' => ['Order laboratorium sudah selesai dikerjakan dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        if (trim((string) ($order->ihs_id ?? '')) !== '') {
            throw ValidationException::withMessages([
                'ihs_id' => ['Order laboratorium sudah terintegrasi ke SatuSehat dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }

        foreach ($order->details as $detail) {
            if ((int) $detail->status !== 1) {
                continue;
            }
            if (strtolower((string) $detail->status_pemeriksaan) !== 'proses'
                || trim((string) ($detail->hasil ?? '')) !== ''
                || trim((string) ($detail->fhir_id ?? '')) !== ''
                || trim((string) ($detail->observation_id ?? '')) !== '') {
                throw ValidationException::withMessages([
                    'status_pemeriksaan' => ['Hasil laboratorium sudah diisi atau diverifikasi sehingga order tidak dapat diubah/dibatalkan.'],
                ]);
            }
        }

        $billed = BillingDetail::query()
            ->where('ref_id_trx_lab', $order->id)
            ->where('status', 1)
            ->lockForUpdate()
            ->exists();

        if ($billed) {
            throw ValidationException::withMessages([
                'lab_id' => ['Order laboratorium sudah masuk ke rincian billing dan tidak dapat diubah atau dibatalkan.'],
            ]);
        }
    }

    /**
     * @param  array<int, array{group_id: int|null, item_id: int|null, note: string}>  $items
     * @return list<array{group_id: int|null, item_id: int|null, group_name: string|null, note: string}>
     */
    private function resolveDetailRows(array $items): array
    {
        $rows = [];
        $seenPairs = [];

        foreach ($items as $idx => $entry) {
            $groupId = $entry['group_id'];
            $itemId = $entry['item_id'];
            $note = $entry['note'];

            if ($groupId !== null && $itemId === null) {
                $group = LaboratoryGroup::query()
                    ->with('items')
                    ->where('status', '1')
                    ->whereKey($groupId)
                    ->lockForUpdate()
                    ->first();

                if (! $group instanceof LaboratoryGroup) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.group_id" => ['Grup laboratorium tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $childItems = $group->items->filter(static fn (LaboratoryItem $i): bool => $i->status === '1');
                if ($childItems->isNotEmpty()) {
                    foreach ($childItems as $child) {
                        $key = "{$group->id}:{$child->id}";
                        if (isset($seenPairs[$key])) {
                            continue;
                        }
                        $seenPairs[$key] = true;
                        $rows[] = [
                            'group_id' => $group->id,
                            'item_id' => $child->id,
                            'group_name' => $group->nama,
                            'note' => $note,
                        ];
                    }
                } else {
                    $key = "{$group->id}:0";
                    if (! isset($seenPairs[$key])) {
                        $seenPairs[$key] = true;
                        $rows[] = [
                            'group_id' => $group->id,
                            'item_id' => null,
                            'group_name' => $group->nama,
                            'note' => $note,
                        ];
                    }
                }

                continue;
            }

            $groupName = null;
            if ($groupId !== null) {
                $group = LaboratoryGroup::query()->where('status', '1')->whereKey($groupId)->first();
                if (! $group instanceof LaboratoryGroup) {
                    throw ValidationException::withMessages([
                        "items.{$idx}.group_id" => ['Grup laboratorium tidak ditemukan atau tidak aktif.'],
                    ]);
                }
                $groupName = $group->nama;
            } else {
                $item = LaboratoryItem::query()->where('status', '1')->whereKey((int) $itemId)->first();
                $groupName = $item?->nama;
            }

            $key = ($groupId ?? 0).':'.($itemId ?? 0);
            if (isset($seenPairs[$key])) {
                continue;
            }
            $seenPairs[$key] = true;

            $rows[] = [
                'group_id' => $groupId,
                'item_id' => $itemId,
                'group_name' => $groupName,
                'note' => $note,
            ];
        }

        return $rows;
    }
}
