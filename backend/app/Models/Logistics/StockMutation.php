<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Warehouse;
use App\Models\User;
use App\Support\Editor;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $id_gudang_asal
 * @property int $id_gudang_tujuan
 * @property string $note
 * @property string|CarbonInterface $tanggal
 * @property CarbonInterface|null $created_at
 * @property string|null $updated_at
 * @property string|null $deleted_at
 * @property int $id_user
 * @property int $status
 * @property-read Warehouse|null $sourceWarehouse
 * @property-read Warehouse|null $targetWarehouse
 * @property-read User|null $editor
 * @property-read Collection<int, StockMutationDetail> $items
 * @property-read StockMutationState|null $state
 * @property-read Collection<int, StockMutationStatusLog> $statusLogs
 */
#[Table('lgs_mutasi', timestamps: false)]
#[Fillable([
    'id_gudang_asal',
    'id_gudang_tujuan',
    'note',
    'tanggal',
    'status',
])]
final class StockMutation extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'logistik/mutasi/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_gudang_asal' => 'integer',
            'id_gudang_tujuan' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Kolom updated_at pada lgs_mutasi bertipe DATE di skema SIMRS asli.
     *
     * @return array<string, mixed>
     */
    public function editorColumns(): array
    {
        return [
            'id_user' => Editor::id(),
            'updated_at' => $this->freshTimestamp()->toDateString(),
        ];
    }

    /**
     * Kolom deleted_at pada lgs_mutasi bertipe DATE di skema SIMRS asli.
     *
     * @return array<string, mixed>
     */
    public function softDeleteColumns(): array
    {
        return [
            $this->getDeletedAtColumn() => $this->freshTimestamp()->toDateString(),
            ...$this->editorColumns(),
        ];
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function sourceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'id_gudang_asal')->withDeleted();
    }

    /** @return BelongsTo<Warehouse, $this> */
    public function targetWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'id_gudang_tujuan')->withDeleted();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }

    /** @return HasMany<StockMutationDetail, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(StockMutationDetail::class, 'id_mutasi')->orderBy('id');
    }

    /** @return HasOne<StockMutationState, $this> */
    public function state(): HasOne
    {
        return $this->hasOne(StockMutationState::class, 'id_mutasi');
    }

    /** @return HasMany<StockMutationStatusLog, $this> */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(StockMutationStatusLog::class, 'id_mutasi')->orderBy('id');
    }

    public function mutationNumber(): string
    {
        $dateStr = str_replace('-', '', $this->formattedDate() ?? now()->format('Y-m-d'));

        return 'MUT-'.$dateStr.'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function formattedDate(): ?string
    {
        return Invoice::normalizeDateValue($this->getRawOriginal('tanggal') ?? $this->tanggal);
    }
}
