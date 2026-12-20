<?php

namespace App\Services;

use App\Models\Node;
use App\Http\Controllers\FertilizerRecommendationController;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use RuntimeException;

class FertilizerMeasurementService
{
    public function record(array $input): array
    {
        $data = validator($input, [
            'sample_key' => 'required|uuid',
            'node_id' => 'required|integer',
            'n' => 'required|numeric|min:0|max:99999999.9999',
            'p' => 'required|numeric|min:0|max:99999999.9999',
            'k' => 'required|numeric|min:0|max:99999999.9999',
            'source' => 'required|in:live,simulation',
            'measured_crop' => 'nullable|in:Kelapa,Karet',
            'received_at' => 'required|date',
        ])->validate();

        $node = Node::findOrFail($data['node_id']);

        // Identitas sensor berdasarkan MQTT Topic
        $sensorCode = match ($node->mqtt_topic) {
            'polsri/TA1' => 'Sensor Soil',
            'lora-swarm/soil/1' => 'Sensor Soil 1',
            'lora-swarm/soil/2' => 'Sensor Soil 2',
            'lora-swarm/soil/3' => 'Sensor Soil 3',
            default => throw new RuntimeException('Sensor tidak dikenali.'),
        };

        if ($data['source'] === 'live' &&
            (!$node->is_active || !($node->mqttBroker?->is_active))) {
            throw new RuntimeException('Sensor atau broker belum aktif.');
        }

        $n = round((float) $data['n'], 4);
        $p = round((float) $data['p'], 4);
        $k = round((float) $data['k'], 4);

        if (!is_finite($n) || !is_finite($p) || !is_finite($k)) {
            throw new RuntimeException('Nilai NPK tidak valid.');
        }

        $receivedAt = CarbonImmutable::parse($data['received_at']);

        $measurement = [
            'sample_key' => $data['sample_key'],
            'node_id' => $node->id,
            'sensor_code' => $sensorCode,
            'mqtt_topic' => $node->mqtt_topic,
            'source' => $data['source'],
            'measured_crop' => $data['measured_crop'] ?? null,
            'n_val' => $n,
            'p_val' => $p,
            'k_val' => $k,
            'received_at' => $receivedAt->utc()->format('Y-m-d H:i:sP'),
        ];

        $controller = app(FertilizerRecommendationController::class);
        $rows = [];

        // Menghitung fuzzy untuk kedua tanaman
        foreach (['Kelapa', 'Karet'] as $tanaman) {
            $hasil = $controller->runFuzzy($tanaman, $n, $p, $k);

            $row = [
                'sensor_code' => $sensorCode,
                'tanaman' => $tanaman,
                'n_val' => $n,
                'p_val' => $p,
                'k_val' => $k,
                'created_at' => $receivedAt
                    ->setTimezone('Asia/Jakarta')
                    ->format('Y-m-d H:i:s'),
            ];

            $pupuk = [];
            $periksa = false;

            foreach (['N' => 'Urea', 'P' => 'SP-36', 'K' => 'KCl'] as $unsur => $nama) {
                $skor = $hasil['skor'][$unsur] ?? null;
                $keputusan = $hasil['rekomendasi'][$nama] ?? null;

                if (!is_numeric($skor) ||
                    !is_finite((float) $skor) ||
                    $skor < 0 || $skor > 1 ||
                    !in_array($keputusan, [
                        'Berikan',
                        'Tidak Perlu Ditambahkan',
                        'Jangan Ditambahkan',
                        'Perlu Pemeriksaan',
                    ], true)) {
                    throw new RuntimeException('Hasil fuzzy tidak valid.');
                }

                $key = strtolower($unsur);

                $row['skor_' . $key] = round((float) $skor, 4);
                $row['kategori_' . $key] = $keputusan;

                if ($keputusan === 'Berikan') {
                    $pupuk[] = $nama;
                }

                if ($keputusan === 'Perlu Pemeriksaan') {
                    $periksa = true;
                }
            }

            if ($periksa) {
                $pupuk[] = 'Perlu pemeriksaan';
            }

            $row['rekomendasi_teks'] = empty($pupuk)
                ? 'Tidak ada pupuk yang perlu ditambahkan'
                : implode(', ', $pupuk);

            $rows[] = $row;
        }

        // Menyimpan kedua hasil dalam satu transaksi
        return DB::transaction(function () use ($measurement, $rows) {
            $now = now('UTC')->format('Y-m-d H:i:sP');

            $inserted = DB::table('fertilizer_measurements')
                ->insertOrIgnore($measurement + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

            $query = DB::table('fertilizer_measurements');

            foreach ($measurement as $column => $value) {
                $query->where($column, $value);
            }

            $measurementId = $query->value('id');

            if (!$measurementId) {
                throw new RuntimeException('Identitas pengukuran tidak sesuai.');
            }

            if ($inserted) {
                DB::table('fertilizer_readings')->insert(
                    array_map(
                        fn ($row) => $row + ['measurement_id' => $measurementId],
                        $rows
                    )
                );
            }

            $results = DB::table('fertilizer_readings')
                ->where('measurement_id', $measurementId)
                ->get();

            if ($results->count() !== 2) {
                throw new RuntimeException('Hasil rekomendasi tidak lengkap.');
            }

            return [
                'success' => true,
                'measurement_id' => $measurementId,
                'duplicate' => !$inserted,
                'results' => $results,
            ];
        });
    }
}