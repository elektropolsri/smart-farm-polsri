<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceReading;
use App\Models\EngineeringCase;
use App\Models\FarmerData;
use App\Services\EngineeringKnowledgeService;
use App\Services\EngineeringMemoryService;
use Carbon\Carbon;

class AdaptiveRecommendationController extends Controller
{
    public function index(
        EngineeringKnowledgeService $knowledgeService,
        EngineeringMemoryService $memoryService
    ) {
        // 1. Data Petani Terakhir
        $farmer = FarmerData::latest('tanggal_pengisian')->first();
        $growthStage = 'Vegetatif';

        $farmerInfo = [
            'crop' => $farmer?->jenis_tanaman ? ucfirst($farmer->jenis_tanaman) : 'Belum diisi',
            'variety' => $farmer?->varietas ? ucwords($farmer->varietas) : '-',
            'growth_stage' => $growthStage,
            'age' => $farmer?->umur_tanaman !== null ? ($farmer->umur_tanaman . ' tahun') : '-',
            'area' => $farmer?->luas_lahan !== null ? ($farmer->luas_lahan . ' ha') : '-',
            'location' => $farmer?->lokasi_lahan ? ucfirst($farmer->lokasi_lahan) : '-',
            'last_activity' => $farmer?->jenis_aktivitas ? ucfirst($farmer->jenis_aktivitas) : '-',
            'input_date' => $farmer?->tanggal_pengisian
                ? Carbon::parse($farmer->tanggal_pengisian)->translatedFormat('d M Y')
                : '-',
        ];

        // 2. Data Sensor Aktual Terbaru + Evaluasi Engineering Knowledge
        $devices = Device::with(['latestReading', 'node.area'])->get();

        $ekResult = null;
        try {
            $ekResult = $knowledgeService->evaluateNodeSensors($devices);
        } catch (\Throwable $e) {
            report($e);
        }

        $analyzedByKey = collect($ekResult['analyzed_sensors'] ?? [])->keyBy('param_key');
        $ekReasoning = $ekResult['engineering_reasoning'] ?? [];

        $latestReadingRecord = DeviceReading::latest('received_at')->first()
            ?? DeviceReading::latest('created_at')->first();

        $sensorUpdatedAt = $latestReadingRecord
            ? Carbon::parse($latestReadingRecord->received_at ?? $latestReadingRecord->created_at)->translatedFormat('d M Y, H:i')
            : '-';

        $sensorMap = [
            'moisture'    => ['name' => 'Moisture', 'value' => null, 'unit' => '%', 'display' => '-', 'is_live' => false],
            'ph'          => ['name' => 'pH Tanah', 'value' => null, 'unit' => '', 'display' => '-', 'is_live' => false],
            'ec'          => ['name' => 'EC', 'value' => null, 'unit' => 'dS/m', 'display' => '-', 'is_live' => false],
            'temperature' => ['name' => 'Suhu Tanah', 'value' => null, 'unit' => '°C', 'display' => '-', 'is_live' => false],
            'nitrogen'    => ['name' => 'N (Nitrogen)', 'value' => null, 'unit' => 'mg/kg', 'display' => '-', 'is_live' => false],
            'phosphorus'  => ['name' => 'P (Phosphorus)', 'value' => null, 'unit' => 'mg/kg', 'display' => '-', 'is_live' => false],
            'potassium'   => ['name' => 'K (Potassium)', 'value' => null, 'unit' => 'mg/kg', 'display' => '-', 'is_live' => false],
            'salinity'    => ['name' => 'Salinity', 'value' => null, 'unit' => 'dS/m', 'display' => '-', 'is_live' => false],
        ];

        foreach ($devices as $d) {
            $norm = strtolower(trim((string) $d->name));
            $reading = $d->latestReading;
            $val = $reading?->value !== null ? (float) $reading->value : null;

            if ($val === null) {
                continue;
            }

            if (str_contains($norm, 'moisture') || str_contains($norm, 'kelembapan tanah') || str_contains($norm, 'kelembaban tanah')) {
                $sensorMap['moisture'] = [
                    'name' => 'Moisture',
                    'value' => round($val, 1),
                    'unit' => '%',
                    'display' => round($val, 1) . ' %',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'ph')) {
                $sensorMap['ph'] = [
                    'name' => 'pH Tanah',
                    'value' => round($val, 1),
                    'unit' => '',
                    'display' => (string) round($val, 1),
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'ec') || str_contains($norm, 'daya hantar')) {
                $sensorMap['ec'] = [
                    'name' => 'EC',
                    'value' => round($val, 2),
                    'unit' => 'dS/m',
                    'display' => round($val, 2) . ' dS/m',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'suhu tanah') || (str_contains($norm, 'temp') && str_contains($norm, 'tanah')) || (str_contains($norm, 'temperature') && !str_contains($norm, 'udara'))) {
                $sensorMap['temperature'] = [
                    'name' => 'Suhu Tanah',
                    'value' => round($val, 1),
                    'unit' => '°C',
                    'display' => round($val, 1) . ' °C',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'nitrogen') || $norm === 'n') {
                $sensorMap['nitrogen'] = [
                    'name' => 'N (Nitrogen)',
                    'value' => round($val, 1),
                    'unit' => 'mg/kg',
                    'display' => round($val, 1) . ' mg/kg',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'phosphorus') || $norm === 'p') {
                $sensorMap['phosphorus'] = [
                    'name' => 'P (Phosphorus)',
                    'value' => round($val, 1),
                    'unit' => 'mg/kg',
                    'display' => round($val, 1) . ' mg/kg',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'potassium') || $norm === 'k') {
                $sensorMap['potassium'] = [
                    'name' => 'K (Potassium)',
                    'value' => round($val, 1),
                    'unit' => 'mg/kg',
                    'display' => round($val, 1) . ' mg/kg',
                    'is_live' => true,
                ];
            } elseif (str_contains($norm, 'salinity') || str_contains($norm, 'salinitas')) {
                $sensorMap['salinity'] = [
                    'name' => 'Salinity',
                    'value' => round($val, 2),
                    'unit' => 'dS/m',
                    'display' => round($val, 2) . ' dS/m',
                    'is_live' => true,
                ];
            }
        }

        $resolveCondition = function (string $ekKey, array $sensor, callable $fallbackEval): array {
            if (!$sensor['is_live']) {
                return ['label' => '-', 'type' => 'neutral'];
            }

            $kb = $analyzedByKey->get($ekKey);
            if ($kb && !empty($kb['condition']) && !str_contains(strtolower($kb['condition']), 'belum')) {
                $label = (string) $kb['condition'];
                $lower = strtolower($label);
                $type = (str_contains($lower, 'normal') || str_contains($lower, 'optimal') || str_contains($lower, 'netral'))
                    ? 'success'
                    : ((str_contains($lower, 'sangat') || str_contains($lower, 'tinggi') || str_contains($lower, 'kritis')) ? 'danger' : 'warning');

                return ['label' => $label, 'type' => $type];
            }

            return $fallbackEval((float) $sensor['value']);
        };

        $moistureCond = $resolveCondition('moisture', $sensorMap['moisture'], fn ($v) => $v < 50
            ? ['label' => 'Rendah', 'type' => 'danger']
            : ($v > 70 ? ['label' => 'Tinggi', 'type' => 'warning'] : ['label' => 'Normal', 'type' => 'success']));
        $phCond = $resolveCondition('ph', $sensorMap['ph'], fn ($v) => $v < 6.0
            ? ['label' => 'Masam', 'type' => 'danger']
            : ($v > 7.5 ? ['label' => 'Basa', 'type' => 'warning'] : ['label' => 'Normal', 'type' => 'success']));
        $ecCond = $sensorMap['ec']['is_live']
            ? ($sensorMap['ec']['value'] > 2.5 ? ['label' => 'Tinggi', 'type' => 'warning'] : ['label' => 'Normal', 'type' => 'success'])
            : ['label' => '-', 'type' => 'neutral'];
        $nCond = $resolveCondition('nitrogen', $sensorMap['nitrogen'], fn ($v) => $v < 20
            ? ['label' => 'Rendah', 'type' => 'danger']
            : ['label' => 'Normal', 'type' => 'success']);
        $pCond = $resolveCondition('phosphorus', $sensorMap['phosphorus'], fn ($v) => $v < 10
            ? ['label' => 'Rendah', 'type' => 'danger']
            : ['label' => 'Normal', 'type' => 'success']);
        $kCond = $resolveCondition('potassium', $sensorMap['potassium'], fn ($v) => $v < 15
            ? ['label' => 'Rendah', 'type' => 'danger']
            : ['label' => 'Normal', 'type' => 'success']);
        $tempCond = $resolveCondition('soil_temperature', $sensorMap['temperature'], fn ($v) => $v > 32
            ? ['label' => 'Tinggi', 'type' => 'danger']
            : ['label' => 'Normal', 'type' => 'success']);
        $salinityCond = $sensorMap['salinity']['is_live']
            ? ($sensorMap['salinity']['value'] > 1.0 ? ['label' => 'Tinggi', 'type' => 'danger'] : ['label' => 'Normal', 'type' => 'success'])
            : ['label' => '-', 'type' => 'neutral'];

        $sensorTiles = [
            ['key' => 'moisture', 'name' => 'Moisture', 'display' => $sensorMap['moisture']['display'], 'condition' => $moistureCond['label'], 'condition_type' => $moistureCond['type'], 'icon' => 'water', 'icon_color' => 'text-blue-500'],
            ['key' => 'ph', 'name' => 'pH Tanah', 'display' => $sensorMap['ph']['display'], 'condition' => $phCond['label'], 'condition_type' => $phCond['type'], 'icon' => 'flask', 'icon_color' => 'text-cyan-500'],
            ['key' => 'ec', 'name' => 'EC', 'display' => $sensorMap['ec']['display'], 'condition' => $ecCond['label'], 'condition_type' => $ecCond['type'], 'icon' => 'lightning', 'icon_color' => 'text-emerald-500'],
            ['key' => 'nitrogen', 'name' => 'N (Nitrogen)', 'display' => $sensorMap['nitrogen']['display'], 'condition' => $nCond['label'], 'condition_type' => $nCond['type'], 'icon' => 'leaf', 'icon_color' => 'text-emerald-600'],
            ['key' => 'phosphorus', 'name' => 'P (Phosphorus)', 'display' => $sensorMap['phosphorus']['display'], 'condition' => $pCond['label'], 'condition_type' => $pCond['type'], 'icon' => 'sprout', 'icon_color' => 'text-lime-500'],
            ['key' => 'potassium', 'name' => 'K (Potassium)', 'display' => $sensorMap['potassium']['display'], 'condition' => $kCond['label'], 'condition_type' => $kCond['type'], 'icon' => 'sprout', 'icon_color' => 'text-amber-500'],
            ['key' => 'temperature', 'name' => 'Suhu Tanah', 'display' => $sensorMap['temperature']['display'], 'condition' => $tempCond['label'], 'condition_type' => $tempCond['type'], 'icon' => 'thermometer', 'icon_color' => 'text-rose-500'],
            ['key' => 'salinity', 'name' => 'Salinity', 'display' => $sensorMap['salinity']['display'], 'condition' => $salinityCond['label'], 'condition_type' => $salinityCond['type'], 'icon' => 'drop-wave', 'icon_color' => 'text-blue-400'],
        ];

        // 3. Retrieval Kasus Serupa dari Engineering Memory menggunakan Weighted Similarity
        $contextFeatures = [
            'crop' => $farmer?->jenis_tanaman ? strtolower(trim($farmer->jenis_tanaman)) : null,
            'growth_stage' => strtolower($growthStage),
            'soil_moisture' => $sensorMap['moisture']['value'],
            'ph' => $sensorMap['ph']['value'],
            'temperature' => $sensorMap['temperature']['value'],
            'nitrogen' => $sensorMap['nitrogen']['value'],
            'phosphorus' => $sensorMap['phosphorus']['value'],
            'potassium' => $sensorMap['potassium']['value'],
        ];

        $casePool = EngineeringCase::with('parameters')->get();
        $similarCases = $memoryService->retrieveSimilarCasesForContext($contextFeatures, $casePool, 3);

        $pickSimilarForCategory = function (array $keywords) use ($memoryService, $contextFeatures, $casePool, $similarCases): array {
            $matched = $memoryService->retrieveSimilarCasesForContext($contextFeatures, $casePool, 1, $keywords);
            $top = $matched[0] ?? ($similarCases[0] ?? null);

            if (!$top) {
                return [
                    'code' => '-',
                    'crop' => '-',
                    'similarity' => '0%',
                    'initial_condition' => 'Belum ada data kasus di Engineering Memory',
                    'action' => '-',
                    'result' => '-',
                    'case_id' => null,
                ];
            }

            return [
                'code' => $top['case_code'],
                'crop' => $top['crop'],
                'similarity' => $top['similarity'],
                'initial_condition' => $top['initial_condition'],
                'action' => $top['action'],
                'result' => $top['result'],
                'case_id' => $top['id'],
            ];
        };

        $moistureParamText = $sensorMap['moisture']['is_live'] ? 'Moisture (' . $sensorMap['moisture']['display'] . ')' : 'Moisture (-)';
        $nParamText = $sensorMap['nitrogen']['is_live'] ? 'N (' . $sensorMap['nitrogen']['display'] . ')' : 'N (-)';
        $pkParamText = ($sensorMap['phosphorus']['is_live'] ? 'P (' . $sensorMap['phosphorus']['display'] . ')' : 'P (-)')
            . ', ' . ($sensorMap['potassium']['is_live'] ? 'K (' . $sensorMap['potassium']['display'] . ')' : 'K (-)');
        $phEcParamText = ($sensorMap['ph']['is_live'] ? 'pH (' . $sensorMap['ph']['display'] . ')' : 'pH (-)')
            . ', ' . ($sensorMap['ec']['is_live'] ? 'EC (' . $sensorMap['ec']['display'] . ')' : 'EC (-)');

        $ekRuleText = !empty($ekReasoning['if_matched']) ? $ekReasoning['if_matched'] : null;
        $ekSummaryText = !empty($ekReasoning['reasoning']) ? $ekReasoning['reasoning'] : null;

        $moistureKb = $analyzedByKey->get('moisture');
        $nKb = $analyzedByKey->get('nitrogen');
        $pKb = $analyzedByKey->get('phosphorus');
        $kKb = $analyzedByKey->get('potassium');
        $phKb = $analyzedByKey->get('ph');

        $waterCase = $pickSimilarForCategory(['irigasi', 'siram', 'penyiraman', 'moisture', 'kering']);
        $nCase = $pickSimilarForCategory(['nitrogen', 'urea', 'npk', 'pemupukan n', 'daun menguning']);
        $pkCase = $pickSimilarForCategory(['fosfor', 'kalium', 'p dan k', 'kcl', 'npk', 'akar']);
        $careCase = $pickSimilarForCategory(['ph', 'kapur', 'pengapuran', 'dolomit', 'hama', 'gulma']);

        $isDry = $sensorMap['moisture']['is_live'] && $sensorMap['moisture']['value'] < 50;
        $isNLow = $sensorMap['nitrogen']['is_live'] && $sensorMap['nitrogen']['value'] < 20;
        $isPKLow = ($sensorMap['phosphorus']['is_live'] && $sensorMap['phosphorus']['value'] < 10)
            || ($sensorMap['potassium']['is_live'] && $sensorMap['potassium']['value'] < 15);
        $isPhAbnormal = $sensorMap['ph']['is_live'] && ($sensorMap['ph']['value'] < 6.0 || $sensorMap['ph']['value'] > 7.5);

        // 4. Susun 4 Rekomendasi Adaptif dari Engineering Knowledge + Engineering Memory
        $recommendations = [
            [
                'id' => 1,
                'category' => 'Penyiraman',
                'title' => 'Penyiraman',
                'priority' => $isDry ? 'Prioritas Tinggi' : 'Prioritas Sedang',
                'priority_type' => $isDry ? 'danger' : 'warning',
                'icon' => 'water',
                'subtitle' => 'Rekomendasi tindakan adaptif berdasarkan Knowledge Base dan pengalaman kasus serupa.',
                'description' => !empty($moistureKb['rekomendasi_petani'])
                    ? $moistureKb['rekomendasi_petani']
                    : ($isDry
                        ? 'Lakukan penyiraman segera karena kelembapan tanah berada di bawah batas optimal.'
                        : 'Pertahankan jadwal penyiraman terukur agar kelembapan tanah tetap stabil.'),
                'param_label' => 'Parameter Terkait',
                'param_value' => $moistureParamText,
                'summary' => ($moistureKb['knowledge'] ?? null)
                    ?: ($ekSummaryText ?? 'Evaluasi kelembapan tanah berdasarkan pembacaan sensor aktual dan riwayat penanganan kasus serupa.'),
                'parameters' => [
                    [
                        'name' => 'Moisture',
                        'value' => $sensorMap['moisture']['display'],
                        'condition' => $moistureCond['label'],
                        'condition_type' => $moistureCond['type'],
                        'ideal' => $moistureKb['range'] ?? '≥ 50 %',
                    ],
                ],
                'reasoning' => [
                    'hasil' => $ekSummaryText ?? ($isDry ? 'Tanah dalam kondisi kering berdasarkan sensor aktual.' : 'Kondisi kelembapan tanah terpantau.'),
                    'rule' => $ekRuleText ?? 'Jika moisture < 50% maka lakukan penyiraman bertahap.',
                    'fase' => $growthStage,
                    'dampak' => 'Kelembapan tanah optimal menjaga penyerapan unsur hara dan pertumbuhan akar.',
                ],
                'similar_case' => $waterCase,
                'actions' => array_values(array_filter([
                    $waterCase['action'] !== '-' ? 'Tindakan kasus rujukan (' . $waterCase['code'] . '): ' . $waterCase['action'] : null,
                    'Lakukan penyiraman sesuai kebutuhan lahan dan fase tanaman.',
                    'Pastikan kelembapan tanah berada pada rentang optimal (≥ 50%).',
                    'Pantau kembali nilai sensor moisture setelah penyiraman.',
                ])),
            ],
            [
                'id' => 2,
                'category' => 'Pemupukan',
                'title' => 'Pemupukan N',
                'priority' => $isNLow ? 'Prioritas Tinggi' : 'Prioritas Sedang',
                'priority_type' => $isNLow ? 'danger' : 'warning',
                'icon' => 'leaf',
                'subtitle' => 'Rekomendasi asupan hara Nitrogen berdasarkan Knowledge Base dan Engineering Memory.',
                'description' => !empty($nKb['rekomendasi_petani'])
                    ? $nKb['rekomendasi_petani']
                    : ($isNLow
                        ? 'Berikan pupuk nitrogen sesuai dosis karena kadar N tanah tergolong rendah.'
                        : 'Pantau ketersediaan Nitrogen untuk menjaga sintesis klorofil pada fase vegetatif.'),
                'param_label' => 'Parameter Terkait',
                'param_value' => $nParamText,
                'summary' => ($nKb['knowledge'] ?? null)
                    ?: 'Unsur N berperan utama dalam pembentukan daun hijau dan pertumbuhan vegetatif tanaman.',
                'parameters' => [
                    [
                        'name' => 'N (Nitrogen)',
                        'value' => $sensorMap['nitrogen']['display'],
                        'condition' => $nCond['label'],
                        'condition_type' => $nCond['type'],
                        'ideal' => $nKb['range'] ?? '≥ 20 mg/kg',
                    ],
                ],
                'reasoning' => [
                    'hasil' => ($nKb['knowledge'] ?? null) ?: ($isNLow ? 'Kandungan Nitrogen tanah di bawah ambang kecukupan.' : 'Kandungan Nitrogen tanah terpantau.'),
                    'rule' => $ekRuleText ?? 'Jika kadar N < 20 mg/kg maka suplai nitrogen rendah.',
                    'fase' => $growthStage,
                    'dampak' => 'Kekurangan N menyebabkan pertumbuhan terhambat dan daun pucat kekuningan.',
                ],
                'similar_case' => $nCase,
                'actions' => array_values(array_filter([
                    $nCase['action'] !== '-' ? 'Tindakan kasus rujukan (' . $nCase['code'] . '): ' . $nCase['action'] : null,
                    'Siapkan pupuk nitrogen (NPK vegetatif atau Urea) sesuai dosis anjuran.',
                    'Aplikasikan di area perakaran pada pagi atau sore hari.',
                    'Evaluasi perkembangan warna daun dan pembacaan sensor N.',
                ])),
            ],
            [
                'id' => 3,
                'category' => 'Pemupukan',
                'title' => 'Pemupukan P & K',
                'priority' => $isPKLow ? 'Prioritas Tinggi' : 'Prioritas Sedang',
                'priority_type' => $isPKLow ? 'danger' : 'warning',
                'icon' => 'sprout',
                'subtitle' => 'Penguatan perakaran dan ketahanan tanaman berbasis evaluasi hara P dan K.',
                'description' => !empty($pKb['rekomendasi_petani'])
                    ? $pKb['rekomendasi_petani']
                    : (!empty($kKb['rekomendasi_petani'])
                        ? $kKb['rekomendasi_petani']
                        : 'Seimbangkan pemupukan P dan K untuk memperkuat perakaran dan batang tanaman.'),
                'param_label' => 'Parameter Terkait',
                'param_value' => $pkParamText,
                'summary' => trim(($pKb['knowledge'] ?? '') . ' ' . ($kKb['knowledge'] ?? ''))
                    ?: 'Fosfor dan Kalium mendukung perkembangan akar, kekuatan batang, dan ketahanan terhadap stres lingkungan.',
                'parameters' => [
                    [
                        'name' => 'P (Phosphorus)',
                        'value' => $sensorMap['phosphorus']['display'],
                        'condition' => $pCond['label'],
                        'condition_type' => $pCond['type'],
                        'ideal' => $pKb['range'] ?? '10 – 25 mg/kg',
                    ],
                    [
                        'name' => 'K (Potassium)',
                        'value' => $sensorMap['potassium']['display'],
                        'condition' => $kCond['label'],
                        'condition_type' => $kCond['type'],
                        'ideal' => $kKb['range'] ?? '15 – 30 mg/kg',
                    ],
                ],
                'reasoning' => [
                    'hasil' => trim(($pKb['knowledge'] ?? '') . ' ' . ($kKb['knowledge'] ?? '')) ?: 'Evaluasi keseimbangan hara Fosfor dan Kalium berdasarkan sensor.',
                    'rule' => $ekRuleText ?? 'Jika kadar P atau K di bawah optimal maka lakukan pemupukan berimbang.',
                    'fase' => $growthStage,
                    'dampak' => 'Mencegah batang lemah dan meningkatkan daya tahan tanaman terhadap perubahan cuaca.',
                ],
                'similar_case' => $pkCase,
                'actions' => array_values(array_filter([
                    $pkCase['action'] !== '-' ? 'Tindakan kasus rujukan (' . $pkCase['code'] . '): ' . $pkCase['action'] : null,
                    'Aplikasikan pupuk berkadar P dan K sesuai kebutuhan tanaman.',
                    'Berikan dengan jarak aman dari pangkal batang dan pantau serapan hara.',
                    'Periksa ulang nilai sensor P dan K secara berkala.',
                ])),
            ],
            [
                'id' => 4,
                'category' => 'Perawatan Tanaman',
                'title' => 'Perawatan Tanaman',
                'priority' => $isPhAbnormal ? 'Prioritas Tinggi' : 'Prioritas Sedang',
                'priority_type' => $isPhAbnormal ? 'danger' : 'warning',
                'icon' => 'sprout',
                'subtitle' => 'Pemantauan stabilitas pH tanah, EC, dan kesehatan tajuk tanaman.',
                'description' => !empty($phKb['rekomendasi_petani'])
                    ? $phKb['rekomendasi_petani']
                    : 'Lakukan pengamatan rutin kondisi pH tanah, EC, dan gejala hama pada daun.',
                'param_label' => 'Parameter Terkait',
                'param_value' => $phEcParamText,
                'summary' => ($phKb['knowledge'] ?? null)
                    ?: 'Menjaga pH tanah dan EC pada rentang ideal memastikan ketersediaan dan penyerapan hara berjalan optimal.',
                'parameters' => [
                    [
                        'name' => 'pH Tanah',
                        'value' => $sensorMap['ph']['display'],
                        'condition' => $phCond['label'],
                        'condition_type' => $phCond['type'],
                        'ideal' => $phKb['range'] ?? '6.0 – 6.8',
                    ],
                    [
                        'name' => 'EC',
                        'value' => $sensorMap['ec']['display'],
                        'condition' => $ecCond['label'],
                        'condition_type' => $ecCond['type'],
                        'ideal' => '1.5 – 2.5 dS/m',
                    ],
                ],
                'reasoning' => [
                    'hasil' => ($phKb['knowledge'] ?? null) ?: ($ekReasoning['land_condition'] ?? 'Nilai pH tanah perlu dipertahankan pada batas ideal serapan unsur hara.'),
                    'rule' => $ekRuleText ?? 'Jika pH < 6.0 maka tanah masam dan memerlukan pengapuran/dolomit.',
                    'fase' => $growthStage,
                    'dampak' => 'Kemasaman atau salinitas berlebih menghambat translokasi unsur hara ke tajuk.',
                ],
                'similar_case' => $careCase,
                'actions' => array_values(array_filter([
                    $careCase['action'] !== '-' ? 'Tindakan kasus rujukan (' . $careCase['code'] . '): ' . $careCase['action'] : null,
                    'Lakukan pengamatan daun terhadap gejala hama atau penyakit.',
                    'Sesuaikan pH tanah menggunakan kapur pertanian (dolomit) bila pH di bawah batas ideal.',
                    'Lakukan monitoring sensor secara berkala.',
                ])),
            ],
        ];

        return view('pages.adaptive-recommendation.index', compact(
            'farmerInfo',
            'sensorTiles',
            'sensorUpdatedAt',
            'recommendations',
            'similarCases'
        ));
    }
}
