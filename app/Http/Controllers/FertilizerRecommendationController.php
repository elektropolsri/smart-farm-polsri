<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use RuntimeException;
use App\Exports\FertilizerRecommendationExport;
use App\Services\FertilizerReadingQuery;
use Maatwebsite\Excel\Facades\Excel;

class FertilizerRecommendationController extends Controller
{
    // Menampilkan halaman rekomendasi pemupukan
    public function index(Request $request)
    {
        // Memilih dan menyimpan bahasa halaman rekomendasi pemupukan
        $lang = $request->query('lang');

        if (in_array($lang, ['id', 'en'], true)) {
            $request->session()->put('fertilizer_lang', $lang);
        } else {
            $lang = $request->session()->get('fertilizer_lang', 'id');
        }

        // Memilih tanaman, default Kelapa
        $tanaman = $request->query('tanaman', 'Kelapa');

        if (!in_array($tanaman, ['Kelapa', 'Karet'], true)) {
            $tanaman = 'Kelapa';
        }

        // Daftar tiga sensor
        $sensorCodes = [
            'Sensor Soil',
            'Sensor Soil 1',
            'Sensor Soil 2',
            'Sensor Soil 3',
        ];

        $sensors = [];

        // Mengambil filter dari halaman
        $filters = FertilizerReadingQuery::filters($request);

        // Query seluruh data untuk pemantauan sensor terbaru
        $readingsQuery = FertilizerReadingQuery::query($tanaman);

        // Pemeriksaan perubahan data untuk pembaruan realtime
        $versionData = (clone $readingsQuery)
            ->select([])
            ->selectRaw('COALESCE(MAX(fr.id), 0) AS max_id, COUNT(*) AS total')
            ->first();

        $frVersion = (string) $versionData->max_id
            . ':' . $versionData->total;

        if ($request->query('fr_version') === '1') {
            return response()->json([
                'version' => $frVersion,
            ])->header('Cache-Control', 'no-store, private');
        }

        // Waktu penerimaan MQTT terakhir setiap sensor
        $lastMqttTimes = DB::table('fertilizer_measurements')
            ->where('source', 'live')
            ->whereIn('sensor_code', $sensorCodes)
            ->selectRaw('sensor_code, MAX(received_at) AS last_received_at')
            ->groupBy('sensor_code')
            ->pluck('last_received_at', 'sensor_code');

        // Mengambil data terakhir setiap sensor
        foreach ($sensorCodes as $sensorCode) {
            $sensors[$sensorCode] = (clone $readingsQuery)
                ->where('fr.sensor_code', $sensorCode)
                ->orderByRaw('fr.created_at DESC NULLS LAST')
                ->orderByDesc('fr.id')
                ->first();
        }

        // Mengambil riwayat sesuai filter
        $history = FertilizerReadingQuery::query(
            $tanaman,
            $filters
        )
            ->orderBy('fr.created_at')
            ->orderBy('fr.id')
            ->get();

        // Menghitung jumlah data historis
        $totalData = $history->count();

        // Mengelompokkan data historis berdasarkan interval 1 jam
        $hourlyData = $history
            ->filter(fn ($row) => !empty($row->created_at))
            ->groupBy(function ($row) {
                return \Carbon\Carbon::parse($row->created_at)
                    ->format('Y-m-d H:00');
            })
            ->map(function ($rows, $hour) {
                return [
                    'waktu' => $hour,

                    // Rata-rata nilai NPK
                    'n' => round($rows->avg('n_val'), 2),
                    'p' => round($rows->avg('p_val'), 2),
                    'k' => round($rows->avg('k_val'), 2),

                    // Rata-rata skor defuzzifikasi
                    'skor_n' => round($rows->avg('skor_n'), 4),
                    'skor_p' => round($rows->avg('skor_p'), 4),
                    'skor_k' => round($rows->avg('skor_k'), 4),
                ];
            })
            ->values();

        // Mengirim data ke halaman Blade
        return view('pages.rekomendasi-pemupukan.index', [

            'tanaman' => $tanaman,
            'sensors' => $sensors,
            'history' => $history,
            'totalData' => $totalData,
            'hourlyData' => $hourlyData,
            'lang' => $lang,
            'filters' => $filters,
            'frVersion' => $frVersion,
            'lastMqttTimes' => $lastMqttTimes,
        ]);
    }

    // Menjalankan algoritma Fuzzy Mamdani Python
    public function runFuzzy($tanaman, $n, $p, $k)
    {
        $python = PHP_OS_FAMILY === 'Windows'
            ? 'python'
            : '/opt/smartfarm-fuzzy-venv/bin/python';

        $script = base_path('fuzzy/fuzzy_api.py');

        $process = new Process([
            $python,
            $script,
            '--tanaman', strtolower($tanaman),
            '--n', (string) $n,
            '--p', (string) $p,
            '--k', (string) $k,
        ]);

        $process->setWorkingDirectory(base_path('fuzzy'));

        $process->setTimeout(60);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException(
                $process->getErrorOutput()
                ?: $process->getOutput()
                ?: 'Program Python gagal dijalankan.'
            );
        }

        $hasil = json_decode(
            $process->getOutput(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($hasil) || empty($hasil['success'])) {
            throw new RuntimeException(
                'Hasil perhitungan fuzzy tidak valid.'
            );
        }

        return $hasil;
    }

    // Menerima input NPK dari halaman website
    public function calculate(Request $request)
    {
        $data = $request->validate([
            'tanaman' => 'required|in:karet,kelapa',
            'n' => 'required|numeric|min:0',
            'p' => 'required|numeric|min:0',
            'k' => 'required|numeric|min:0',
        ]);

        try {
            $hasil = $this->runFuzzy(
                $data['tanaman'],
                $data['n'],
                $data['p'],
                $data['k']
            );

            return response()->json($hasil);

        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'error' => 'Perhitungan fuzzy gagal dijalankan.'
            ], 500);
        }
    }


    // Mengekspor data rekomendasi pemupukan ke Excel
    public function exportExcel(Request $request)
    {
        $tanaman = $request->query('tanaman', 'Kelapa');

        if (!in_array($tanaman, ['Kelapa', 'Karet'], true)) {
            $tanaman = 'Kelapa';
        }

        // Mengambil bahasa
        $lang = $request->query(
            'lang',
            $request->session()->get('fertilizer_lang', 'id')
        );

        if (!in_array($lang, ['id', 'en'], true)) {
            $lang = 'id';
        }

        // Mengambil filter data
        $filters = FertilizerReadingQuery::filters($request);

        // Menentukan nama file berdasarkan bahasa
        if ($lang === 'en') {
            $crop = $tanaman === 'Kelapa'
                ? 'coconut'
                : 'rubber';

            $filename = 'fertilizer_recommendation_' . $crop;
        } else {
            $filename = 'rekomendasi_' . strtolower($tanaman);
        }

        // Menambahkan periode pada nama file
        if ($filters['period'] === 'day') {
            $filename .= '_' . $filters['date'];
        }

        if ($filters['period'] === 'range') {
            $filename .= '_' . $filters['date_from']
                . '_' . $filters['date_to'];
        }

        $filename .= '.xlsx';

        return Excel::download(
            new FertilizerRecommendationExport(
                $tanaman,
                $lang,
                $filters
            ),
            $filename
        );
    }
}