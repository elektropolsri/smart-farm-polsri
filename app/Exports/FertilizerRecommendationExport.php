<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;

class FertilizerRecommendationExport implements
    FromCollection,
    WithHeadings,
    ShouldAutoSize,
    WithStyles,
    WithColumnFormatting,
    WithStrictNullComparison
{
    protected $tanaman;
    protected $lang;

    public function __construct(
        string $tanaman,
        string $lang = 'id'
    ) {
        $this->tanaman = $tanaman;

        $this->lang = in_array($lang, ['id', 'en'], true)
            ? $lang
            : 'id';
    }

    private function translateCrop($value)
    {
        if ($this->lang !== 'en') {
            return $value;
        }

        return match ($value) {
            'Kelapa' => 'Coconut',
            'Karet' => 'Rubber',
            default => $value,
        };
    }

    private function translateDecision($value)
    {
        if ($this->lang !== 'en') {
            return $value;
        }

        return match ($value) {
            'Berikan' => 'Apply',
            'Jangan Ditambahkan' => 'Do Not Apply',
            'Tidak Perlu Ditambahkan' => 'No Need to Apply',
            'Perlu Pemeriksaan' => 'Further Inspection Required',
            default => $value,
        };
    }

    private function translateSummary($value)
    {
        if ($this->lang !== 'en' || $value === null) {
            return $value;
        }

        return strtr($value, [
            'Tidak ada pupuk yang perlu ditambahkan'
                => 'No fertilizer application is needed',

            'Tidak Perlu Ditambahkan'
                => 'No Need to Apply',

            'Jangan Ditambahkan'
                => 'Do Not Apply',

            'Perlu Pemeriksaan'
                => 'Further Inspection Required',

            'Berikan'
                => 'Apply',
        ]);
    }

public function collection()
{
    return DB::table('fertilizer_readings as fr')
        ->leftJoin(
            'fertilizer_measurements as fm',
            'fr.measurement_id',
            '=',
            'fm.id'
        )
        ->select('fr.*')
        ->selectRaw(
            "COALESCE(fm.source, 'historical') as measurement_source"
        )
        ->where('fr.tanaman', $this->tanaman)
        ->where(function ($query) {
            $query->whereNull('fr.measurement_id')
                ->orWhere('fm.source', 'live');
        })
        ->orderBy('fr.created_at')
        ->orderBy('fr.id')
        ->get()
        ->map(function ($row, $index) {

            $source = $row->measurement_source === 'live'
                ? 'MQTT (Real-time)'
                : ($this->lang === 'en'
                    ? 'Historical'
                    : 'Historis');

            return [
                $index + 1,
                $row->created_at,
                $this->translateCrop($row->tanaman),
                $row->sensor_code,

                $row->n_val === null
                    ? null : (float) $row->n_val,

                $row->p_val === null
                    ? null : (float) $row->p_val,

                $row->k_val === null
                    ? null : (float) $row->k_val,

                $row->skor_n === null
                    ? null : (float) $row->skor_n,

                $this->translateDecision($row->kategori_n),

                $row->skor_p === null
                    ? null : (float) $row->skor_p,

                $this->translateDecision($row->kategori_p),

                $row->skor_k === null
                    ? null : (float) $row->skor_k,

                $this->translateDecision($row->kategori_k),

                $this->translateSummary($row->rekomendasi_teks),

                $source,
            ];
        });
}

    public function headings(): array
    {
        if ($this->lang === 'en') {
            return [
                'No',
                'Timestamp',
                'Crop',
                'Sensor',
                'Nitrogen (mg/kg)',
                'Phosphorus (mg/kg)',
                'Potassium (mg/kg)',
                'Urea Score (0-1)',
                'Urea Decision',
                'SP-36 Score (0-1)',
                'SP-36 Decision',
                'KCl Score (0-1)',
                'KCl Decision',
                'Fertilizer Recommendation',
                'Data Source',
            ];
        }

        return [
            'No',
            'Waktu Pencatatan',
            'Tanaman',
            'Sensor',
            'Nitrogen (mg/kg)',
            'Fosfor (mg/kg)',
            'Kalium (mg/kg)',
            'Skor Urea (0-1)',
            'Keputusan Urea',
            'Skor SP-36 (0-1)',
            'Keputusan SP-36',
            'Skor KCl (0-1)',
            'Keputusan KCl',
            'Rekomendasi Pemupukan',
            'Sumber Data',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'H' => '0.0000',
            'J' => '0.0000',
            'L' => '0.0000',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('E2');

        $sheet->setAutoFilter(
            'A1:O' . $sheet->getHighestRow()
        );

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => [
                        'rgb' => 'FFFFFF',
                    ],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => [
                        'rgb' => '166534',
                    ],
                ],
            ],
        ];
    }
}
