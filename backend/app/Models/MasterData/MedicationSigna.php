<?php

namespace App\Models\MasterData;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string|null $nama
 * @property int|null $status
 * @property CarbonInterface|null $created_at
 * @property string|null $updated_at
 * @property int|null $id_user
 */
#[Table('ref_signa', timestamps: false)]
#[Fillable(['nama', 'status'])]
final class MedicationSigna extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/signa/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'id_user' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }
}
