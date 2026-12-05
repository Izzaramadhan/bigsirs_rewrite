<?php

namespace App\Models\MasterData;

use App\Models\Concerns\HasDeletedMarker;
use App\Models\Concerns\TracksEditor;
use App\Models\Contracts\MarksDeletedRows;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $nama
 * @property string $kode_provinsi
 */
#[Table('ref_provinsi', timestamps: false)]
#[Fillable(['id', 'nama', 'kode_provinsi'])]
final class Province extends Model implements MarksDeletedRows
{
    use HasDeletedMarker, TracksEditor;

    public $incrementing = false;

    protected $keyType = 'string';
}
