<?php

namespace App\Models\Logistics;

use App\Models\MasterData\Employee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id_lgs_pengeluaran
 * @property string $status
 * @property string|null $recipient_name
 * @property int|null $recipient_employee_id
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $cancelled_at
 * @property int|null $completed_by
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 * @property-read Employee|null $recipientEmployee
 */
#[Table('lgs_goods_issue_states', key: 'id_lgs_pengeluaran', keyType: 'int', incrementing: false, timestamps: false)]
#[Fillable(['status', 'recipient_name', 'recipient_employee_id', 'completed_at', 'completed_by', 'cancelled_at', 'cancelled_by', 'cancel_reason'])]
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
            'recipient_employee_id' => 'integer',
            'completed_at' => 'datetime',
            'completed_by' => 'integer',
            'cancelled_at' => 'datetime',
            'cancelled_by' => 'integer',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function recipientEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'recipient_employee_id')->withArchived();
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
