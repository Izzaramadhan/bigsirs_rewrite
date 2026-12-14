<?php

namespace App\Actions\Examination;

use App\Models\Admission\Visit;
use App\Models\Examination\VitalSign;
use App\Models\MasterData\MasterPersonIndex;
use Illuminate\Support\Facades\DB;

final class SaveVitals
{
    public function __construct(private readonly VisitFinder $finder) {}

    /** @param array<string, mixed> $columns */
    public function handle(int $visitId, array $columns): VitalSign
    {
        return DB::transaction(function () use ($visitId, $columns): VitalSign {
            $visit = $this->finder->findOrFail($visitId, ['admission.patient.person'], lock: true);
            $this->finder->assertServiceEditable($visit);

            return $this->writeForVisit($visit, $columns);
        });
    }

    /** @param array<string, mixed> $columns */
    public function writeForVisit(Visit $visit, array $columns): VitalSign
    {
        $vital = VitalSign::query()
            ->where('id_visit', $visit->id)
            ->where('status', 1)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $systole = $columns['has_systole']
            ? (float) ($columns['sistole'] ?? 0)
            : ($vital instanceof VitalSign ? $vital->sistole : 0.0);
        $diastole = $columns['has_diastole']
            ? (float) ($columns['diastole'] ?? 0)
            : ($vital instanceof VitalSign ? $vital->diastole : 0.0);

        $bpText = ($systole > 0 && $diastole > 0)
            ? sprintf('%s/%s', (int) $systole, (int) $diastole)
            : ($columns['nilai_tensi'] ?? ($vital instanceof VitalSign ? $vital->nilai_tensi : null));

        $weight = $columns['berat_badan'] !== null
            ? (float) $columns['berat_badan']
            : ($vital instanceof VitalSign ? $vital->berat_badan : 0.0);
        $height = $columns['tinggi_badan'] !== null
            ? (float) $columns['tinggi_badan']
            : ($vital instanceof VitalSign ? $vital->tinggi_badan : 0.0);

        $imt = '-';
        if ($weight > 0 && $height > 0) {
            $heightM = $height / 100;
            $imt = number_format($weight / ($heightM * $heightM), 1, '.', '');
        }

        $attributes = [
            'id_visit' => $visit->id,
            'sistole' => $systole,
            'diastole' => $diastole,
            'nilai_tensi' => $bpText,
            'nadi' => $columns['nadi'] !== null ? (float) $columns['nadi'] : ($vital instanceof VitalSign ? $vital->nadi : 0.0),
            'pernafasan' => $columns['pernafasan'] !== null ? (float) $columns['pernafasan'] : ($vital instanceof VitalSign ? $vital->pernafasan : 0.0),
            'suhu' => $columns['suhu'] !== null ? (float) $columns['suhu'] : ($vital instanceof VitalSign ? $vital->suhu : 0.0),
            'spo2' => $columns['spo2'] !== null ? (float) $columns['spo2'] : ($vital instanceof VitalSign ? $vital->spo2 : 0.0),
            'berat_badan' => $weight,
            'tinggi_badan' => $height,
            'imt' => $imt,
            'gol_darah' => $columns['gol_darah'] ?? ($vital instanceof VitalSign ? $vital->gol_darah : '-'),
            'keluhan' => $columns['keluhan'] ?? ($vital instanceof VitalSign ? $vital->keluhan : ''),
            'temuan' => $columns['temuan'] ?? ($vital instanceof VitalSign ? $vital->temuan : ''),
            'lingkar_pinggang' => $columns['has_waist']
                ? $columns['lingkar_pinggang']
                : ($vital instanceof VitalSign ? $vital->lingkar_pinggang : null),
            'skor_gcs' => $columns['has_gcs']
                ? $columns['skor_gcs']
                : ($vital instanceof VitalSign ? $vital->skor_gcs : null),
            'status' => 1,
        ];

        if (! empty($columns['gol_darah'])) {
            $person = $visit->admission?->patient?->person;
            if ($person instanceof MasterPersonIndex) {
                $person->gol_darah = (string) $columns['gol_darah'];
                $person->save();
            }
        }

        if ($vital instanceof VitalSign) {
            $vital->fill($attributes);
            $vital->save();
            $this->finder->markVisitInProgress($visit);

            return $vital;
        }

        $now = now('Asia/Jakarta');

        $created = VitalSign::create([
            ...$attributes,
            'group' => 'ranap',
            'created_at' => $now,
            'create_time_stamp' => $now,
        ]);
        $this->finder->markVisitInProgress($visit);

        return $created;
    }
}
