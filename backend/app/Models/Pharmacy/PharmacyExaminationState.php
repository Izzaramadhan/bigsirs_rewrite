<?php

namespace App\Models\Pharmacy;

use App\Models\Examination\PrescriptionOrder;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Menyimpan versi kontrol konkurensi & audit penyimpanan pemeriksaan Farmasi per order (`trx_resep`).
 * Memakai tabel pendamping agar struktur kolom `trx_resep` SIMRS lama tidak perlu diubah.
 *
 * @property int $id
 * @property int $id_resep
 * @property int $version
 * @property CarbonInterface|null $last_saved_at
 * @property int|null $last_saved_by
 * @property CarbonInterface|null $completed_at
 * @property int|null $completed_by
 * @property CarbonInterface|null $dispensed_at
 * @property int|null $dispensed_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Table('pharmacy_examination_states', timestamps: false)]
#[Fillable([
    'id_resep',
    'version',
    'last_saved_at',
    'last_saved_by',
    'completed_at',
    'completed_by',
    'dispensed_at',
    'dispensed_by',
    'created_at',
    'updated_at',
])]
final class PharmacyExaminationState extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = [
        'version' => 1,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_resep' => 'integer',
            'version' => 'integer',
            'last_saved_at' => 'datetime',
            'last_saved_by' => 'integer',
            'completed_at' => 'datetime',
            'completed_by' => 'integer',
            'dispensed_at' => 'datetime',
            'dispensed_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PrescriptionOrder, $this> */
    public function prescriptionOrder(): BelongsTo
    {
        return $this->belongsTo(PrescriptionOrder::class, 'id_resep');
    }

    /** @return BelongsTo<User, $this> */
    public function lastSavedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_saved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function completedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** @return BelongsTo<User, $this> */
    public function dispensedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispensed_by');
    }
}
