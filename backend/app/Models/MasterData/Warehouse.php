<?php

namespace App\Models\MasterData;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Referensi gudang untuk pilihan gudang default poliklinik.
 *
 * @property int $id
 * @property string|null $kode
 * @property string|null $nama
 */
#[Table('ref_gudang', timestamps: false)]
final class Warehouse extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;
}
