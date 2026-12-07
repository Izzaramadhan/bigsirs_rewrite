<?php

namespace App\Models\MasterData;

use App\Enums\ActiveFlag;
use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Schema;

/**
 * @property int $id
 * @property int|null $id_kamar
 * @property string|null $nama
 * @property string|null $deskripsi
 * @property string|null $tersedia
 * @property ActiveFlag $status
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property int|null $id_user
 * @property-read bool|null $has_active_ranap
 * @property-read Room|null $room
 */
#[Table('ref_bed', timestamps: false)]
#[Fillable(['id_kamar', 'nama', 'deskripsi', 'status'])]
final class Bed extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/bed/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_kamar' => 'integer',
            'status' => ActiveFlag::class,
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'has_active_ranap' => 'boolean',
        ];
    }

    /** @return BelongsTo<Room, $this> */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'id_kamar');
    }

    public function isActive(): bool
    {
        return $this->status === ActiveFlag::Active;
    }

    public function effectiveAvailability(): string
    {
        if (array_key_exists('has_active_ranap', $this->attributes) && (bool) $this->getAttribute('has_active_ranap')) {
            return 'terpakai';
        }

        return ($this->tersedia === null || $this->tersedia === '') ? 'kosong' : $this->tersedia;
    }

    /**
     * @param  Builder<self>  $query
     */
    public static function constrainOperationalActive(Builder $query): void
    {
        $query->where('status', ActiveFlag::Active)
            ->whereHas('room', static function (Builder $room): void {
                Room::constrainOperationalActive($room);
            });
    }

    /**
     * @param  Builder<self>  $query
     */
    public static function selectHasActiveRanapFlag(Builder $query): void
    {
        if (! self::hasTrxBedTable()) {
            return;
        }

        $bedIdCol = $query->qualifyColumn('id');

        $query->addSelect([
            'has_active_ranap' => static function (QueryBuilder $sub) use ($bedIdCol): void {
                self::buildActiveRanapSubquery($sub, $bedIdCol);
            },
        ]);
    }

    /**
     * @param  Builder<self>  $query
     */
    public static function applyAvailabilityFilter(Builder $query, string $availability): void
    {
        $col = $query->qualifyColumn('tersedia');
        $bedIdCol = $query->qualifyColumn('id');
        $hasTrxBed = self::hasTrxBedTable();

        if ($availability === 'kosong') {
            $query->where(static function (Builder $where) use ($col): void {
                $where->where($col, 'kosong')
                    ->orWhereNull($col)
                    ->orWhere($col, '');
            });

            if ($hasTrxBed) {
                $query->whereNotExists(static function (QueryBuilder $sub) use ($bedIdCol): void {
                    self::buildActiveRanapSubquery($sub, $bedIdCol);
                });
            }

            return;
        }

        if ($availability === 'terpakai') {
            $query->where(static function (Builder $where) use ($col, $bedIdCol, $hasTrxBed): void {
                $where->where($col, 'terpakai');
                if ($hasTrxBed) {
                    $where->orWhereExists(static function (QueryBuilder $sub) use ($bedIdCol): void {
                        self::buildActiveRanapSubquery($sub, $bedIdCol);
                    });
                }
            });
        }
    }

    private static function hasTrxBedTable(): bool
    {
        return Schema::connection((new self)->getConnectionName())->hasTable('trx_bed');
    }

    private static function buildActiveRanapSubquery(QueryBuilder $sub, string $bedIdColumn): void
    {
        $connection = (new self)->getConnectionName();
        $schema = Schema::connection($connection);

        $sub->selectRaw('1')
            ->from('trx_bed')
            ->whereColumn('trx_bed.id_bed', $bedIdColumn)
            ->where('trx_bed.status', ActiveFlag::Active->value)
            ->where(static function (QueryBuilder $del): void {
                $del->where('trx_bed.deleted_at', DeletedMarker::ZERO)
                    ->orWhereNull('trx_bed.deleted_at');
            });

        if ($schema->hasColumn('trx_bed', 'cek_ranap')) {
            $sub->where(static function (QueryBuilder $cek): void {
                $cek->whereIn('trx_bed.cek_ranap', ['Proses', 'Ranap'])
                    ->orWhereNull('trx_bed.cek_ranap');
            });
        }

        if ($schema->hasColumn('trx_bed', 'waktu_keluar_ranap')) {
            $sub->where(static function (QueryBuilder $out): void {
                $out->where('trx_bed.waktu_keluar_ranap', DeletedMarker::ZERO)
                    ->orWhereNull('trx_bed.waktu_keluar_ranap');
            });
        }
    }
}
