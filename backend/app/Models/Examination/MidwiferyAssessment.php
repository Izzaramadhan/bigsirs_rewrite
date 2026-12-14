<?php

namespace App\Models\Examination;

use App\Models\Admission\Visit;
use App\Models\MasterData\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_visit
 * @property int $id_bidan
 * @property string|null $tanggal
 * @property string|null $jam
 * @property string|null $keluhan_utama
 * @property string|null $hpht
 * @property string|null $hpl
 * @property string|null $usia_kehamilan_minggu
 * @property string|null $usia_kehamilan_hari
 * @property array<string, mixed>|null $payload
 * @property int $status
 */
class MidwiferyAssessment extends Model
{
    protected $table = 'trx_pemeriksaan_obsteri_bidan';

    protected $fillable = [
        'id_visit',
        'id_bidan',
        'tanggal',
        'jam',
        'keluhan_utama',
        'hpht',
        'hpl',
        'usia_kehamilan_minggu',
        'usia_kehamilan_hari',
        'payload',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'id_visit' => 'integer',
            'id_bidan' => 'integer',
            'payload' => 'array',
            'status' => 'integer',
        ];
    }

    /** @return BelongsTo<Visit, $this> */
    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class, 'id_visit');
    }

    /** @return BelongsTo<Employee, $this> */
    public function midwife(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'id_bidan');
    }

    /**
     * Format data asesmen kebidanan secara konsisten untuk response detail & simpan klinis.
     *
     * @return array<string, mixed>
     */
    public function toPayloadArray(): array
    {
        /** @var array<string, mixed> $payloadData */
        $payloadData = is_array($this->payload) ? $this->payload : [];
        $midwife = $this->relationLoaded('midwife') ? $this->midwife : null;
        $person = $midwife?->person;
        $midwifeName = $person !== null ? (string) $person->nama : '';
        $fallbackMidwife = is_string($payloadData['midwife'] ?? null) ? $payloadData['midwife'] : '';
        $resolvedMidwifeName = $midwifeName !== '' ? $midwifeName : $fallbackMidwife;

        $fallbackComplaint = is_string($payloadData['chief_complaint'] ?? null) ? $payloadData['chief_complaint'] : '';

        return [
            ...$payloadData,
            'id' => $this->id,
            'midwife_id' => $this->id_bidan > 0 ? $this->id_bidan : null,
            'midwife_name' => $resolvedMidwifeName,
            'midwife' => $resolvedMidwifeName,
            'date' => $this->tanggal ?? (is_string($payloadData['date'] ?? null) ? $payloadData['date'] : null),
            'time' => $this->jam ?? (is_string($payloadData['time'] ?? null) ? $payloadData['time'] : null),
            'chief_complaint' => $this->keluhan_utama !== null && $this->keluhan_utama !== '' ? $this->keluhan_utama : $fallbackComplaint,
            'hpht' => $this->hpht ?? (is_string($payloadData['hpht'] ?? null) ? $payloadData['hpht'] : ''),
            'hpl' => $this->hpl ?? (is_string($payloadData['hpl'] ?? null) ? $payloadData['hpl'] : ''),
            'gestational_weeks' => $this->usia_kehamilan_minggu ?? (is_string($payloadData['gestational_weeks'] ?? null) ? $payloadData['gestational_weeks'] : ''),
            'gestational_days' => $this->usia_kehamilan_hari ?? (is_string($payloadData['gestational_days'] ?? null) ? $payloadData['gestational_days'] : ''),
        ];
    }
}
