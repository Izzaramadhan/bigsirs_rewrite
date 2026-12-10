<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Employee;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string|CarbonInterface $tanggal
 * @property int $id_pegawai
 * @property string|null $keperluan
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int $status
 * @property int $id_user
 * @property string|null $pembeli
 * @property string|null $flag
 * @property-read Employee|null $employee
 * @property-read User|null $editor
 * @property-read Collection<int, GoodsIssueDetail> $items
 * @property-read PosSaleState|null $posSaleState
 * @property-read GoodsIssueState|null $goodsIssueState
 */
#[Table('lgs_pengeluaran', timestamps: false)]
#[Fillable([
    'tanggal',
    'id_pegawai',
    'keperluan',
    'status',
    'pembeli',
    'flag',
])]
final class GoodsIssue extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'logistik/pengeluaran/';

    public const POS_SALE_MENU_LINK = 'logistik/pengeluaran/index_apotek';

    public const FLAG_PENGELUARAN = 'pengeluaran';

    public const FLAG_POS_SALE = 'apotek_bebas';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_pegawai' => 'integer',
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Batasi baris khusus klasifikasi Pengeluaran Barang (`flag = 'pengeluaran'`
     * atau baris historis sebelum kolom `flag` terisi: `flag IS NULL` dan `pembeli IS NULL`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePengeluaran(Builder $query): Builder
    {
        return $query->where(static function (Builder $sub): void {
            $sub->where('flag', self::FLAG_PENGELUARAN)
                ->orWhere(static function (Builder $legacy): void {
                    $legacy->whereNull('flag')
                        ->whereNull('pembeli');
                });
        });
    }

    public function isPengeluaran(): bool
    {
        if ($this->flag === self::FLAG_PENGELUARAN) {
            return true;
        }

        return $this->flag === null && $this->pembeli === null;
    }

    /**
     * Batasi baris khusus klasifikasi Penjualan Bebas (`flag = 'apotek_bebas'`).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePosSale(Builder $query): Builder
    {
        return $query->where('flag', self::FLAG_POS_SALE);
    }

    public function isPosSale(): bool
    {
        return $this->flag === self::FLAG_POS_SALE;
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_pegawai')->withArchived();
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user')->withDeleted();
    }

    /** @return HasMany<GoodsIssueDetail, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(GoodsIssueDetail::class, 'id_lgs_pengeluaran');
    }

    /** @return HasOne<PosSaleState, $this> */
    public function posSaleState(): HasOne
    {
        return $this->hasOne(PosSaleState::class, 'id_lgs_pengeluaran');
    }

    /** @return HasOne<GoodsIssueState, $this> */
    public function goodsIssueState(): HasOne
    {
        return $this->hasOne(GoodsIssueState::class, 'id_lgs_pengeluaran');
    }

    public function formattedDate(): string
    {
        $date = Invoice::normalizeDateValue($this->tanggal);
        if ($date === null) {
            return '-';
        }

        $parsed = Carbon::createFromFormat('Y-m-d', $date);

        return $parsed !== null ? $parsed->format('d-m-Y') : $date;
    }
}
