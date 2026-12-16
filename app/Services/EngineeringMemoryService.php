<?php

namespace App\Services;

use App\Models\EngineeringCase;
use Illuminate\Support\Collection;

class EngineeringMemoryService
{
    /**
     * Bobot fitur untuk perhitungan Weighted Similarity (CBR).
     */
    protected array $weights = [
        'crop' => 0.20,
        'growth_stage' => 0.10,
        'soil_moisture' => 0.20,
        'ph' => 0.15,
        'temperature' => 0.10,
        'nitrogen' => 0.10,
        'phosphorus' => 0.075,
        'potassium' => 0.075,
    ];

    /**
     * Rentang normalisasi nilai numerik sensor.
     */
    protected array $numericRanges = [
        'soil_moisture' => 100.0,
        'ph' => 7.0,
        'temperature' => 40.0,
        'nitrogen' => 100.0,
        'phosphorus' => 100.0,
        'potassium' => 100.0,
    ];

    /**
     * Ekstrak fitur dari EngineeringCase (kolom utama + fallback CaseParameter).
     */
    public function extractCaseFeatures(EngineeringCase $case): array
    {
        $paramMap = [];
        if ($case->relationLoaded('parameters') && $case->parameters) {
            foreach ($case->parameters as $param) {
                $key = strtolower(trim((string) $param->parameter));
                if ($param->threshold_value !== null && $param->threshold_value !== '') {
                    $paramMap[$key] = (float) $param->threshold_value;
                }
            }
        }

        $pickNumeric = function (?string $column, array $aliases) use ($case, $paramMap): ?float {
            if ($column !== null && $case->{$column} !== null && $case->{$column} !== '') {
                return (float) $case->{$column};
            }

            foreach ($aliases as $alias) {
                if (isset($paramMap[$alias])) {
                    return $paramMap[$alias];
                }
            }

            return null;
        };

        return [
            'crop' => $case->crop ? strtolower(trim((string) $case->crop)) : null,
            'growth_stage' => $case->growth_stage ? strtolower(trim((string) $case->growth_stage)) : null,
            'soil_moisture' => $pickNumeric('soil_moisture', ['moisture', 'soil moisture']),
            'ph' => $pickNumeric('ph', ['ph tanah', 'ph']),
            'temperature' => $pickNumeric('temperature', ['suhu udara', 'suhu tanah', 'temperature']),
            'nitrogen' => $pickNumeric('nitrogen', ['nitrogen (n)', 'nitrogen']),
            'phosphorus' => $pickNumeric('phosphorus', ['phosphorus (p)', 'phosphorus']),
            'potassium' => $pickNumeric('potassium', ['potassium (k)', 'potassium']),
        ];
    }

    /**
     * Hitung Weighted Similarity (%) antara fitur target dan kandidat EngineeringCase.
     */
    public function calculateWeightedSimilarity(array $targetFeatures, EngineeringCase $candidate): int
    {
        $candidateFeatures = $this->extractCaseFeatures($candidate);

        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($this->weights as $key => $weight) {
            $targetVal = $targetFeatures[$key] ?? null;
            $candVal = $candidateFeatures[$key] ?? null;

            if ($targetVal === null || $targetVal === '' || $candVal === null || $candVal === '') {
                continue;
            }

            if (isset($this->numericRanges[$key])) {
                $range = $this->numericRanges[$key];
                $diff = abs((float) $targetVal - (float) $candVal);
                $sim = max(0.0, 1.0 - ($diff / $range));
            } else {
                $tNorm = strtolower(trim((string) $targetVal));
                $cNorm = strtolower(trim((string) $candVal));
                if ($tNorm === $cNorm) {
                    $sim = 1.0;
                } elseif (str_contains($tNorm, $cNorm) || str_contains($cNorm, $tNorm)) {
                    $sim = 0.6;
                } else {
                    $sim = 0.0;
                }
            }

            $weightedSum += $weight * $sim;
            $totalWeight += $weight;
        }

        if ($totalWeight <= 0.0) {
            return 0;
        }

        return (int) round(($weightedSum / $totalWeight) * 100);
    }

    /**
     * Format ringkasan kondisi awal suatu EngineeringCase.
     */
    public function formatMainCondition(EngineeringCase $case): string
    {
        $parts = [];

        if ($case->soil_moisture !== null) {
            $parts[] = 'Moisture ' . rtrim(rtrim(number_format((float) $case->soil_moisture, 1), '0'), '.') . '%';
        }
        if ($case->ph !== null) {
            $parts[] = 'pH ' . rtrim(rtrim(number_format((float) $case->ph, 1), '0'), '.');
        }
        if ($case->temperature !== null) {
            $parts[] = 'Suhu ' . rtrim(rtrim(number_format((float) $case->temperature, 1), '0'), '.') . '°C';
        }
        if ($case->nitrogen !== null) {
            $parts[] = 'N ' . rtrim(rtrim(number_format((float) $case->nitrogen, 1), '0'), '.') . ' mg/kg';
        }
        if ($case->phosphorus !== null && count($parts) < 3) {
            $parts[] = 'P ' . rtrim(rtrim(number_format((float) $case->phosphorus, 1), '0'), '.') . ' mg/kg';
        }
        if ($case->potassium !== null && count($parts) < 3) {
            $parts[] = 'K ' . rtrim(rtrim(number_format((float) $case->potassium, 1), '0'), '.') . ' mg/kg';
        }

        if (empty($parts) && $case->relationLoaded('parameters') && $case->parameters->isNotEmpty()) {
            foreach ($case->parameters->take(3) as $param) {
                $val = rtrim(rtrim(number_format((float) $param->threshold_value, 1), '0'), '.');
                $parts[] = $param->parameter . ' ' . $param->operator . ' ' . $val . ($param->unit ? ' ' . $param->unit : '');
            }
        }

        return !empty($parts) ? implode(', ', array_slice($parts, 0, 3)) : ($case->problem ?: '-');
    }

    /**
     * Ambil kasus serupa berdasarkan Weighted Similarity terhadap suatu EngineeringCase.
     */
    public function retrieveSimilarCases(EngineeringCase $targetCase, ?Collection $pool = null, int $limit = 3): array
    {
        $cases = $pool ?? EngineeringCase::with('parameters')->get();
        $targetFeatures = $this->extractCaseFeatures($targetCase);

        $scored = [];
        foreach ($cases as $candidate) {
            if ($candidate->id === $targetCase->id) {
                continue;
            }

            $similarity = $this->calculateWeightedSimilarity($targetFeatures, $candidate);
            $performance = (float) ($candidate->performance ?? 0);
            $isSuccess = strtolower(trim((string) $candidate->status)) === 'berhasil';

            $scored[] = [
                'id' => $candidate->id,
                'case_code' => $candidate->case_code ?? ('CASE-' . str_pad($candidate->id, 3, '0', STR_PAD_LEFT)),
                'crop' => $candidate->crop ?? '-',
                'growth_stage' => $candidate->growth_stage ?? '-',
                'main_condition' => $this->formatMainCondition($candidate),
                'initial_condition' => $this->formatMainCondition($candidate),
                'action' => $candidate->action ?? '-',
                'result' => $candidate->result ?? '-',
                'status' => $candidate->status ?? 'Berhasil',
                'similarity' => $similarity,
                'performance' => (int) round($performance),
                '_rank' => ($similarity * 1.0) + ($isSuccess ? 5.0 : 0.0) + ($performance * 0.05),
            ];
        }

        usort($scored, fn (array $a, array $b) => $b['_rank'] <=> $a['_rank']);

        return array_map(function (array $item) {
            unset($item['_rank']);
            return $item;
        }, array_slice($scored, 0, $limit));
    }

    /**
     * Ambil kasus serupa berdasarkan konteks sensor aktual & data petani saat ini.
     */
    public function retrieveSimilarCasesForContext(
        array $contextFeatures,
        ?Collection $pool = null,
        int $limit = 3,
        array $topicKeywords = []
    ): array {
        $cases = $pool ?? EngineeringCase::with('parameters')->get();
        $scored = [];

        foreach ($cases as $candidate) {
            $similarity = $this->calculateWeightedSimilarity($contextFeatures, $candidate);
            $performance = (float) ($candidate->performance ?? 0);
            $isSuccess = strtolower(trim((string) $candidate->status)) === 'berhasil';

            $topicBonus = 0.0;
            if (!empty($topicKeywords)) {
                $haystack = strtolower(implode(' ', [
                    (string) $candidate->problem,
                    (string) $candidate->action,
                    (string) $candidate->result,
                    (string) $candidate->description,
                    (string) $candidate->recommendation,
                ]));
                foreach ($topicKeywords as $kw) {
                    if (str_contains($haystack, strtolower($kw))) {
                        $topicBonus += 10.0;
                        break;
                    }
                }
            }

            $scored[] = [
                'id' => $candidate->id,
                'case_code' => $candidate->case_code ?? ('CASE-' . str_pad($candidate->id, 3, '0', STR_PAD_LEFT)),
                'crop' => $candidate->crop ?? '-',
                'growth_stage' => $candidate->growth_stage ?? '-',
                'initial_condition' => $this->formatMainCondition($candidate),
                'action' => $candidate->action ?? '-',
                'result' => $candidate->result ?? '-',
                'status' => $candidate->status ?? 'Berhasil',
                'similarity_score' => $similarity,
                'similarity' => $similarity . '%',
                'performance' => (int) round($performance),
                '_rank' => $similarity + $topicBonus + ($isSuccess ? 5.0 : 0.0) + ($performance * 0.05),
            ];
        }

        usort($scored, fn (array $a, array $b) => $b['_rank'] <=> $a['_rank']);

        $result = [];
        foreach (array_slice($scored, 0, $limit) as $idx => $item) {
            unset($item['_rank']);
            $item['no'] = $idx + 1;
            $result[] = $item;
        }

        return $result;
    }
}
