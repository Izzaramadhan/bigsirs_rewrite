<?php

namespace App\Models\Logistics;

use App\Enums\DeletedMarker;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use App\Models\MasterData\Supplier;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nomor
 * @property int $id_supplier
 * @property string|CarbonInterface $tanggal
 * @property float $jumlah
 * @property float $diskon
 * @property float|null $ppn
 * @property float $total
 * @property int|null $lunas
 * @property string|null $jatuh_tempo
 * @property string|null $keterangan
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property int $id_user
 * @property int $status
 * @property string|null $tanggal_lunas
 * @property float|null $jumlah_bayar
 * @property-read Supplier|null $supplier
 * @property-read Collection<int, InvoiceDetail> $items
 */
#[Table('lgs_faktur', timestamps: false)]
#[Fillable([
    'nomor',
    'id_supplier',
    'tanggal',
    'jumlah',
    'diskon',
    'ppn',
    'total',
    'lunas',
    'jatuh_tempo',
    'keterangan',
    'status',
    'tanggal_lunas',
    'jumlah_bayar',
])]
final class Invoice extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'logistik/faktur/';

    public function deletedMarker(): DeletedMarker
    {
        return DeletedMarker::Null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_supplier' => 'integer',
            'jumlah' => 'float',
            'diskon' => 'float',
            'ppn' => 'float',
            'total' => 'float',
            'lunas' => 'integer',
            'id_user' => 'integer',
            'status' => 'integer',
            'jumlah_bayar' => 'float',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Supplier, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'id_supplier')->withDeleted();
    }

    /** @return HasMany<InvoiceDetail, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceDetail::class, 'id_lgs_faktur')->orderBy('id');
    }

    public function isPaid(): bool
    {
        return (int) $this->lunas === 1 || abs(round((float) $this->total, 2)) < 0.005;
    }

    public function formattedInvoiceDate(): ?string
    {
        return self::normalizeDateValue($this->getRawOriginal('tanggal') ?? $this->tanggal);
    }

    public function formattedDueDate(): ?string
    {
        return self::normalizeDateValue($this->getRawOriginal('jatuh_tempo') ?? $this->jatuh_tempo);
    }

    public function formattedPaidAt(): ?string
    {
        return self::normalizeDateValue($this->getRawOriginal('tanggal_lunas') ?? $this->tanggal_lunas);
    }

    public static function normalizeDateValue(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_string($value)) {
            return null;
        }

        $date = substr(trim($value), 0, 10);
        if ($date === '' || $date === '0000-00-00') {
            return null;
        }

        return $date;
    }
}
