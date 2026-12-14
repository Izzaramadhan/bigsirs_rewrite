<?php

namespace App\Actions\Examination;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Enums\PolyclinicServiceType;
use App\Models\Admission\Visit;
use App\Models\Billing\BillingDetail;
use App\Models\Examination\ExaminationIdempotency;
use App\Models\Examination\Odontogram;
use App\Models\Examination\ProcedureMedicalFee;
use App\Models\Examination\ProcedureOrder;
use App\Models\MasterData\Doctor;
use App\Models\MasterData\Employee;
use App\Models\MasterData\MedicalProcedure;
use App\Models\MasterData\ProcedurePackage;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveVisitProcedure
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @return array<int, string> */
    public static function itemRelations(): array
    {
        return [
            'procedure:id,kode,nama,satuan,harga,status',
            'odontogram:id,id_visit,no_gigi,kategori_gigi,status',
            'medicalFees.actor:id,id_mpi,id_jabatan,status',
            'medicalFees.actor.person:id,nama',
            'medicalFees.actor.position:id,jabatan',
            'billingDetails:id,ref_id_trx_tindakan,status',
        ];
    }

    /**
     * @param  array<string, mixed>  $columns
     * @return array{orders: Collection<int, ProcedureOrder>, idempotent_replay: bool}
     */
    public function handle(int $visitId, array $columns, ?int $orderId = null): array
    {
        return DB::transaction(function () use ($visitId, $columns, $orderId): array {
            $visit = $this->finder->findOrFail($visitId, ['polyclinic', 'doctor'], lock: true);
            $this->finder->assertServiceEditable($visit);

            $idempotencyKey = (string) ($columns['idempotency_key'] ?? '');
            if ($orderId === null && $idempotencyKey !== '') {
                $existingKey = ExaminationIdempotency::query()
                    ->where('scope', 'procedure')
                    ->where('id_visit', $visit->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingKey instanceof ExaminationIdempotency) {
                    $ids = array_map('intval', $existingKey->response_payload['order_ids'] ?? []);
                    $replayed = $ids !== []
                        ? ProcedureOrder::query()->with(self::itemRelations())->where('id_visit', $visit->id)->whereIn('id', $ids)->orderBy('id')->get()
                        : collect();

                    return ['orders' => $replayed, 'idempotent_replay' => true];
                }
            }

            $existing = null;
            if ($orderId !== null) {
                $existing = ProcedureOrder::query()
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->whereKey($orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $existing instanceof ProcedureOrder) {
                    throw (new ModelNotFoundException)->setModel(ProcedureOrder::class, [$orderId]);
                }

                $this->assertProcedureNotReferenced($existing);
            }

            $odontogramId = $columns['has_odontogram_id']
                ? $columns['odontogram_id']
                : ($existing instanceof ProcedureOrder ? $existing->id_odontogram : null);

            if ($odontogramId !== null) {
                $ownsOdo = Odontogram::query()
                    ->whereKey($odontogramId)
                    ->where('id_visit', $visit->id)
                    ->where('status', 1)
                    ->lockForUpdate()
                    ->exists();
                if (! $ownsOdo) {
                    throw ValidationException::withMessages([
                        'odontogram_id' => ['Data odontogram yang dipilih bukan milik kunjungan ini atau tidak aktif.'],
                    ]);
                }
            }

            $group = $columns['has_group']
                ? (string) $columns['group']
                : ($odontogramId !== null ? 'gigi' : ($existing instanceof ProcedureOrder ? $existing->group : $this->resolveDefaultGroup($visit)));

            $actorIds = $this->resolveActorEmployeeIds($columns, $visit);

            if ($existing instanceof ProcedureOrder) {
                $procedureId = $columns['has_procedure_id'] ? (int) $columns['procedure_id'] : $existing->id_tindakan;
                $procedure = $this->findVerifiedProcedure($procedureId, $visit);

                $qty = $columns['has_qty'] ? (int) $columns['qty'] : max(1, (int) ($existing->qty ?? 1));
                $discount = $columns['has_discount'] ? (int) $columns['discount'] : (int) $existing->diskon;
                $gross = max(0, (int) ($procedure->harga ?? 0)) * $qty;
                if ($discount > $gross) {
                    throw ValidationException::withMessages([
                        'discount' => ['Nominal diskon tidak boleh melebihi total tarif tindakan.'],
                    ]);
                }

                $notes = $columns['has_notes'] ? (string) $columns['notes'] : (string) ($existing->keterangan ?? '');

                $existing->fill([
                    'id_tindakan' => $procedure->id,
                    'id_odontogram' => $odontogramId,
                    'qty' => $qty,
                    'diskon' => $discount,
                    'group' => $group,
                    'keterangan' => $notes,
                    'status' => 1,
                ]);
                $existing->save();

                if ($columns['has_actor_ids'] || $columns['has_paramedic_id'] || $columns['has_doctor_id']) {
                    $this->syncActors($existing, $actorIds);
                }

                $this->finder->markVisitInProgress($visit);

                return [
                    'orders' => collect([$existing->load(self::itemRelations())]),
                    'idempotent_replay' => false,
                ];
            }

            $createdOrders = collect();

            if (! empty($columns['has_package_id']) && $columns['package_id'] !== null) {
                $package = ProcedurePackage::query()
                    ->with(['items.procedure.polyclinics'])
                    ->where('status', ActiveFlag::Active->value)
                    ->whereKey((int) $columns['package_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $package instanceof ProcedurePackage) {
                    throw ValidationException::withMessages([
                        'package_id' => ['Paket tindakan tidak ditemukan atau tidak aktif.'],
                    ]);
                }

                $activeProcedures = $package->items
                    ->map(static fn ($item) => $item->procedure)
                    ->filter(static fn ($proc): bool => $proc instanceof MedicalProcedure && $proc->status === '1')
                    ->values();

                if ($activeProcedures->isEmpty()) {
                    throw ValidationException::withMessages([
                        'package_id' => ['Paket tindakan tidak memiliki item tindakan aktif yang dapat diterapkan.'],
                    ]);
                }

                $qty = (int) ($columns['qty'] ?? 1);
                $notes = $columns['has_notes'] && $columns['notes'] !== ''
                    ? (string) $columns['notes']
                    : 'Paket: '.(string) ($package->nama ?? '');

                foreach ($activeProcedures as $proc) {
                    $this->assertProcedureAllowedInPolyclinic($proc, $visit);
                    $created = ProcedureOrder::create([
                        'id_visit' => $visit->id,
                        'id_tindakan' => $proc->id,
                        'id_odontogram' => $odontogramId,
                        'qty' => $qty,
                        'diskon' => 0,
                        'group' => $group,
                        'keterangan' => $notes,
                        'status' => 1,
                        'created_at' => now('Asia/Jakarta'),
                    ]);
                    $this->syncActors($created, $actorIds);
                    $createdOrders->push($created->load(self::itemRelations()));
                }
            } else {
                $procedure = $this->findVerifiedProcedure((int) $columns['procedure_id'], $visit);
                $qty = (int) ($columns['qty'] ?? 1);
                $discount = (int) ($columns['discount'] ?? 0);
                $gross = max(0, (int) ($procedure->harga ?? 0)) * $qty;

                if ($discount > $gross) {
                    throw ValidationException::withMessages([
                        'discount' => ['Nominal diskon tidak boleh melebihi total tarif tindakan.'],
                    ]);
                }

                $created = ProcedureOrder::create([
                    'id_visit' => $visit->id,
                    'id_tindakan' => $procedure->id,
                    'id_odontogram' => $odontogramId,
                    'qty' => $qty,
                    'diskon' => $discount,
                    'group' => $group,
                    'keterangan' => (string) ($columns['notes'] ?? ''),
                    'status' => 1,
                    'created_at' => now('Asia/Jakarta'),
                ]);
                $this->syncActors($created, $actorIds);
                $createdOrders->push($created->load(self::itemRelations()));
            }

            if ($idempotencyKey !== '') {
                ExaminationIdempotency::create([
                    'scope' => 'procedure',
                    'id_visit' => $visit->id,
                    'idempotency_key' => $idempotencyKey,
                    'response_payload' => ['order_ids' => $createdOrders->pluck('id')->all()],
                    'id_user' => auth()->id() !== null ? (int) auth()->id() : null,
                ]);
            }

            $this->finder->markVisitInProgress($visit);

            return ['orders' => $createdOrders, 'idempotent_replay' => false];
        });
    }

    private function findVerifiedProcedure(int $procedureId, Visit $visit): MedicalProcedure
    {
        $procedure = MedicalProcedure::query()
            ->with('polyclinics:id,nama,status')
            ->where('status', '1')
            ->whereKey($procedureId)
            ->lockForUpdate()
            ->first();

        if (! $procedure instanceof MedicalProcedure) {
            throw ValidationException::withMessages([
                'procedure_id' => ['Tindakan medis tidak ditemukan atau tidak aktif pada master tarif.'],
            ]);
        }

        $this->assertProcedureAllowedInPolyclinic($procedure, $visit);

        return $procedure;
    }

    private function assertProcedureAllowedInPolyclinic(MedicalProcedure $procedure, Visit $visit): void
    {
        $mappedPolyclinics = $procedure->polyclinics;
        if ($mappedPolyclinics->isEmpty()) {
            return;
        }

        if ($mappedPolyclinics->contains('id', (int) $visit->id_poliklinik)) {
            return;
        }

        throw ValidationException::withMessages([
            'procedure_id' => ['Tindakan ini tidak dipetakan untuk poliklinik kunjungan saat ini.'],
        ]);
    }

    private function assertProcedureNotReferenced(ProcedureOrder $order): void
    {
        $billed = BillingDetail::query()
            ->where('ref_id_trx_tindakan', $order->id)
            ->where('status', 1)
            ->lockForUpdate()
            ->exists();

        if ($billed) {
            throw ValidationException::withMessages([
                'procedure_id' => ['Tindakan sudah masuk ke rincian billing dan tidak dapat diubah atau dihapus.'],
            ]);
        }

        $vkLinked = DB::table('trx_tindakan_waktu_penatalasana_vk')
            ->where('id_trx_tindakan', $order->id)
            ->where('status', 1)
            ->where(static function ($q): void {
                $q->whereNull('deleted_at')->orWhere('deleted_at', DeletedMarker::ZERO);
            })
            ->exists();

        if ($vkLinked) {
            throw ValidationException::withMessages([
                'procedure_id' => ['Tindakan masih dirujuk pada catatan waktu penatalaksanaan VK.'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $columns
     * @return list<int>
     */
    private function resolveActorEmployeeIds(array $columns, Visit $visit): array
    {
        $ids = [];

        if (! empty($columns['paramedic_id'])) {
            $ids[] = (int) $columns['paramedic_id'];
        }

        if (! empty($columns['doctor_id'])) {
            $doctor = Doctor::query()->whereKey((int) $columns['doctor_id'])->first(['id', 'id_mpi']);
            if ($doctor instanceof Doctor && $doctor->id_mpi > 0) {
                $empId = Employee::query()
                    ->where('id_mpi', $doctor->id_mpi)
                    ->where('status', ActiveFlag::Active->value)
                    ->value('id');
                if ($empId !== null) {
                    $ids[] = (int) $empId;
                }
            }
        }

        foreach ($columns['actor_ids'] ?? [] as $aid) {
            if ((int) $aid > 0) {
                $ids[] = (int) $aid;
            }
        }

        return array_values(array_unique($ids));
    }

    /** @param list<int> $actorIds */
    private function syncActors(ProcedureOrder $order, array $actorIds): void
    {
        $existingFees = ProcedureMedicalFee::query()
            ->where('id_trx_tindakan', $order->id)
            ->where('status', 1)
            ->lockForUpdate()
            ->get();

        foreach ($existingFees as $fee) {
            $fee->status = 0;
            $fee->save();
            $fee->delete();
        }

        $now = now('Asia/Jakarta');
        foreach ($actorIds as $actorId) {
            ProcedureMedicalFee::create([
                'id_trx_tindakan' => $order->id,
                'id_aktor' => $actorId,
                'status' => 1,
                'created_at' => $now,
            ]);
        }
    }

    private function resolveDefaultGroup(Visit $visit): string
    {
        $poli = $visit->polyclinic;
        if ($poli?->jenis === PolyclinicServiceType::RawatInap) {
            return 'ranap';
        }
        if ($poli !== null && str_contains(strtolower($poli->nama), 'gigi')) {
            return 'gigi';
        }

        return 'umum';
    }
}
