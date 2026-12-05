<?php

namespace App\Actions\MasterData\MedicalProcedure;

use App\Http\Requests\MasterData\MedicalProcedure\ListMedicalProceduresRequest;
use App\Http\Resources\MasterData\MedicalProcedureResource;
use App\Models\MasterData\MedicalProcedure;
use App\Support\SimpleXlsxWriter;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ExportMedicalProcedures
{
    public function handle(ListMedicalProceduresRequest $request): JsonResponse|StreamedResponse
    {
        $procedures = $request->apply(
            MedicalProcedure::query()->with(SaveMedicalProcedure::RESOURCE_RELATIONS)
        )->get();

        if ($procedures->isEmpty()) {
            return response()->json([
                'message' => 'Tidak ada data tindakan yang dapat diunduh.',
                'data' => [],
            ], 200);
        }

        $rows = [[
            ['type' => 'string', 'value' => 'No'],
            ['type' => 'string', 'value' => 'Kategori'],
            ['type' => 'string', 'value' => 'Kode'],
            ['type' => 'string', 'value' => 'ICD-9-CM'],
            ['type' => 'string', 'value' => 'Tindakan'],
            ['type' => 'string', 'value' => 'Jenis Tarif'],
            ['type' => 'string', 'value' => 'Harga'],
            ['type' => 'string', 'value' => 'Unit Layanan'],
            ['type' => 'string', 'value' => 'Status'],
        ]];

        $rowNo = 1;
        foreach ($procedures as $procedure) {
            $resourceData = MedicalProcedureResource::make($procedure)->resolve($request);
            $categoryName = SimpleXlsxWriter::sanitizeFormula($procedure->category?->nama);
            $codeVal = SimpleXlsxWriter::sanitizeFormula($procedure->kode);
            $icdVal = SimpleXlsxWriter::sanitizeFormula(
                $procedure->icd9Cm !== null ? $procedure->icd9Cm->kode : $procedure->icd9_code
            );
            $nameVal = SimpleXlsxWriter::sanitizeFormula($procedure->nama);
            $polyclinicsStr = SimpleXlsxWriter::sanitizeFormula(
                $procedure->polyclinics->pluck('nama')->filter()->join(', ')
            );
            $statusStr = $procedure->status === '1' ? 'Aktif' : 'Nonaktif';

            /** @var array<int, array<string, mixed>> $tariffs */
            $tariffs = $resourceData['tariffs'] ?? [];

            if ($tariffs === []) {
                $rows[] = [
                    ['type' => 'number', 'value' => $rowNo++],
                    ['type' => 'string', 'value' => $categoryName],
                    ['type' => 'string', 'value' => $codeVal],
                    ['type' => 'string', 'value' => $icdVal],
                    ['type' => 'string', 'value' => $nameVal],
                    ['type' => 'string', 'value' => '-'],
                    ['type' => 'string', 'value' => '-'],
                    ['type' => 'string', 'value' => $polyclinicsStr],
                    ['type' => 'string', 'value' => $statusStr],
                ];

                continue;
            }

            foreach ($tariffs as $tariff) {
                $tariffTypeName = SimpleXlsxWriter::sanitizeFormula(
                    isset($tariff['tariff_type']['name']) ? (string) $tariff['tariff_type']['name'] : null
                );
                $amount = (int) ($tariff['total_amount'] ?? 0);

                $rows[] = [
                    ['type' => 'number', 'value' => $rowNo++],
                    ['type' => 'string', 'value' => $categoryName],
                    ['type' => 'string', 'value' => $codeVal],
                    ['type' => 'string', 'value' => $icdVal],
                    ['type' => 'string', 'value' => $nameVal],
                    ['type' => 'string', 'value' => $tariffTypeName],
                    ['type' => 'currency', 'value' => $amount],
                    ['type' => 'string', 'value' => $polyclinicsStr],
                    ['type' => 'string', 'value' => $statusStr],
                ];
            }
        }

        $binary = SimpleXlsxWriter::toBinary(
            $rows,
            'Data Tindakan',
            [6, 20, 16, 16, 36, 20, 18, 30, 14],
        );

        $filename = 'data-tindakan-'.now()->format('Y-m-d-His').'.xlsx';

        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, must-revalidate',
            'Pragma' => 'public',
        ]);
    }
}
