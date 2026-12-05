<?php

namespace App\Models\MasterData;

use App\Enums\GuarantorType;
use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $jenis_asuransi
 * @property bool $pemerintah
 * @property int $status
 * @property GuarantorType|null $type
 * @property string $id_inacbg
 * @property string|null $kode
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
#[Table('ref_jenis_asuransi', timestamps: false)]
#[Fillable(['jenis_asuransi', 'pemerintah', 'status', 'type', 'id_inacbg', 'kode'])]
final class Guarantor extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public const MENU_LINK = 'masterdata/jenis_asuransi/';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pemerintah' => 'boolean',
            'status' => 'integer',
            'type' => GuarantorType::class,
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 1;
    }
}
