<?php

namespace App\Models\Logistics;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $status
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $cancelled_at
 * @property int|null $completed_by
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 */
#[Table('lgs_goods_issue_states', key: 'id_lgs_pengeluaran', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable(['status', 'completed_at', 'completed_by', 'cancelled_at', 'cancelled_by', 'cancel_reason'])]
final class GoodsIssueState extends Model
{
    public const DRAFT = 'draft';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const HISTORICAL = 'historical';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'completed_by' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_by' => 'integer',
        ];
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::DRAFT => 'Draf',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
            default => 'Historis',
        };
    }
}
