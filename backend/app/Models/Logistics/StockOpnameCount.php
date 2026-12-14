<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_lgs_log_stok
 * @property int $system_quantity
 * @property int $counted_quantity
 * @property string $notes
 * @property int $version
 * @property int $id_user
 * @property int|null $created_by
 * @property bool $recorder_verified
 * @property int|null $applied_by
 * @property CarbonInterface|null $applied_at
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read StockLog|null $stock
 * @property-read User|null $editor
 * @property-read User|null $creator
 * @property-read User|null $applier
 */
#[Table('lgs_stock_opname_counts')]
#[Fillable(['id_lgs_log_stok', 'system_quantity', 'counted_quantity', 'notes', 'version', 'created_by', 'recorder_verified', 'applied_by', 'applied_at'])]
final class StockOpnameCount extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MAX_QUANTITY = 2147483647;

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_lgs_log_stok' => 'integer',
            'system_quantity' => 'integer',
            'counted_quantity' => 'integer',
            'version' => 'integer',
            'id_user' => 'integer',
            'created_by' => 'integer',
            'recorder_verified' => 'boolean',
            'applied_by' => 'integer',
            'applied_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<StockLog, $this> */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(StockLog::class, 'id_lgs_log_stok')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function applier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by')->withDeleted();
    }
}
