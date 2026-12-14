<?php

namespace App\Models\Logistics;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_mutasi
 * @property string|null $from_status
 * @property string $to_status
 * @property int $id_user
 * @property string|null $note
 * @property CarbonInterface $created_at
 * @property-read User|null $actor
 */
#[Table('lgs_mutasi_status_logs', timestamps: false)]
#[Fillable([
    'id_mutasi',
    'from_status',
    'to_status',
    'id_user',
    'note',
    'created_at',
])]
final class StockMutationStatusLog extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_mutasi' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }
}
