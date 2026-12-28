
<x-app-layout>
    @php
        // ==================================================
        // 1. DATA KOMODITAS
        // ==================================================

        $data = $data ?? [];
        $dataSawit = $dataSawit ?? [];

        // ==================================================
        // 2. FUNGSI MENGHITUNG RINGKASAN STATUS
        // ==================================================

        $hitungStatus = function ($items) {
            $hasil = [
                'total' => count($items),
                'tinggi' => 0,
                'sedang' => 0,
                'rendah' => 0,
            ];

            foreach ($items as $item) {
                $status = strtolower(trim(
                    $item['Prediksi Status Hara Tanah'] ?? ''
                ));

                if ($status === 'tinggi') {
                    $hasil['tinggi']++;
                } elseif ($status === 'sedang') {
                    $hasil['sedang']++;
                } elseif ($status === 'rendah') {
                    $hasil['rendah']++;
                }
            }

            return $hasil;
        };

        $ringkasanKelapa = $hitungStatus($data);
        $ringkasanSawit = $hitungStatus($dataSawit);

        // ==================================================
        // 3. DATA SENSOR KELAPA TERBARU
        // ==================================================

        $sensor = $data[0] ?? [];

        $statusSVM = $sensor['Prediksi Status Hara Tanah']
            ?? 'Belum tersedia';

        $moisture = $sensor['Moisture'] ?? 0;
        $ph = $sensor['pH'] ?? 0;
        $ec = $sensor['EC'] ?? 0;
        $nitrogen = $sensor['Nitrogen (N)'] ?? 0;
        $fosfor = $sensor['Phosphorus (P)'] ?? 0;
        $kalium = $sensor['Pottasium (K)'] ?? 0;
        $temperature = $sensor['Temperature'] ?? 0;

        // ==================================================
        // 4. ANALISIS MOISTURE KELAPA
        // ==================================================

        if ($moisture < 10) {
            $kondisiMoisture = 'Sangat Kering';
        } elseif ($moisture < 45) {
            $kondisiMoisture = 'Kering';
        } elseif ($moisture < 76) {
            $kondisiMoisture = 'Normal';
        } elseif ($moisture < 95) {
            $kondisiMoisture = 'Basah';
        } else {
            $kondisiMoisture = 'Sangat Basah';
        }

        // ==================================================
        // 5. REKOMENDASI PEMUPUKAN KELAPA
        // ==================================================

        $daftarUnsur = [
            [
                'nama' => 'Nitrogen (N)',
                'nilai' => $nitrogen,
                'kondisi' => $sensor['Kondisi Nitrogen'] ?? '-',
                'pupuk' => 'Urea atau ZA',
            ],
            [
                'nama' => 'Fosfor (P)',
                'nilai' => $fosfor,
                'kondisi' => $sensor['Kondisi Fosfor'] ?? '-',
                'pupuk' => 'SP-36 atau superfosfat',
            ],
            [
                'nama' => 'Kalium (K)',
                'nilai' => $kalium,
                'kondisi' => $sensor['Kondisi Kalium'] ?? '-',
                'pupuk' => 'KCl atau MOP',
            ],
        ];

        $rekomendasi = [];

        foreach ($daftarUnsur as $unsur) {
            $kondisi = strtolower(trim($unsur['kondisi']));

            if (
                str_contains($kondisi, 'rendah') ||
                str_contains($kondisi, 'kurang')
            ) {
                $rekomendasi[] = [
                    'unsur' => $unsur['nama'],
                    'kondisi' => $unsur['kondisi'],
                    'pupuk' => $unsur['pupuk'],
                    'saran' => 'Perlu diperhatikan pemenuhan unsur hara ini.',
                ];
            } elseif (
                str_contains($kondisi, 'sedang') ||
                str_contains($kondisi, 'medium')
            ) {
                $rekomendasi[] = [
                    'unsur' => $unsur['nama'],
                    'kondisi' => $unsur['kondisi'],
                    'pupuk' => $unsur['pupuk'],
                    'saran' => 'Pertahankan ketersediaan unsur hara.',
                ];
            } elseif (str_contains($kondisi, 'tinggi')) {
                $rekomendasi[] = [
                    'unsur' => $unsur['nama'],
                    'kondisi' => $unsur['kondisi'],
                    'pupuk' => $unsur['pupuk'],
                    'saran' => 'Ketersediaan unsur hara tergolong tinggi.',
                ];
            }
        }

        // ==================================================
        // 6. DATA GRAFIK KELAPA
        // ==================================================

        $labelStatus = ['Tinggi', 'Sedang', 'Rendah'];

        $dataStatus = [
            $ringkasanKelapa['tinggi'],
            $ringkasanKelapa['sedang'],
            $ringkasanKelapa['rendah'],
        ];

        $labelSensor = ['Nitrogen (N)', 'Fosfor (P)', 'Kalium (K)'];

        $dataNPK = [
            (float) $nitrogen,
            (float) $fosfor,
            (float) $kalium,
        ];

        $dataMoisture = array_map(
            fn($item) => (float) ($item['Moisture'] ?? 0),
            $data
        );

        $dataTemperature = array_map(
            fn($item) => (float) ($item['Temperature'] ?? 0),
            $data
        );

        $dataPH = array_map(
            fn($item) => (float) ($item['pH'] ?? 0),
            $data
        );

        $dataEC = array_map(
            fn($item) => (float) ($item['EC'] ?? 0),
            $data
        );

        $labelData = count($data) > 0
            ? range(1, count($data))
            : [];

        // ==================================================
        // 7. DATA SENSOR KELAPA SAWIT TERBARU
        // ==================================================

        $sensorSawit = $dataSawit[0] ?? [];

    @endphp

    <div class="min-h-screen bg-gray-100 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl space-y-6">

            <!-- JUDUL DASHBOARD -->

            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Dashboard Rekomendasi Pemupukan
                </h1>

                <p class="mt-1 text-sm text-gray-500">
                    Monitoring Soil Sensor dan Prediksi Status Hara Tanah
                    menggunakan Random Forest dan SVM.
                </p>
            </div>

            <!-- PILIH KOMODITAS: HANYA SATU DROPDOWN -->

            <div class="rounded-xl bg-white p-5 shadow-sm">
                <label for="pilihKomoditas"
                    class="mb-2 block text-sm font-semibold text-gray-700">
                    Pilih Data Komoditas
                </label>

                <select
                    id="pilihKomoditas"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm md:w-72"
                >
                    <option value="kelapa">Kelapa</option>
                    <option value="sawit">Kelapa Sawit</option>
                </select>
            </div>

            <!-- ==================================================
                 DASHBOARD KELAPA
            =================================================== -->



<!-- MONITORING 4 SOIL SENSOR -->
{{-- Monitoring 4 Soil Sensor - pembacaan historis + status data langsung --}}
@php
    $sensorNodes = \App\Models\Node::with(['area', 'devices.latestReading'])
        ->whereIn('mqtt_topic', ['polsri/TA1', 'lora-swarm/soil/1', 'lora-swarm/soil/2', 'lora-swarm/soil/3'])
        ->orderBy('id')
        ->get();
@endphp

<style>
    #soil-monitoring .soil-meta { margin: .6rem 0 1rem; font-size: .75rem; color: #64748b; line-height: 1.5; }
    #soil-monitoring .soil-source { font-weight: 600; color: #475569; }
    #soil-monitoring .soil-badge { display: inline-block; border-radius: .4rem; padding: .25rem .55rem; margin: .45rem 0; font-size: .72rem; font-weight: 700; background:#e0e7ff; color:#3730a3; }
    #soil-monitoring .soil-badge[data-state="active"] { background:#dcfce7; color:#166534; }
    #soil-monitoring .soil-badge[data-state="inactive"] { background:#fef3c7; color:#92400e; }
    #soil-monitoring .soil-badge[data-state="waiting"] { background:#e0e7ff; color:#3730a3; }
    #soil-monitoring .soil-time { overflow-wrap:anywhere; }
    .dark #soil-monitoring .soil-meta { color:#94a3b8; }
    .dark #soil-monitoring .soil-source { color:#cbd5e1; }
    .dark #soil-monitoring .soil-shell, .dark #soil-monitoring .soil-card { background:#111827; color:#e5e7eb; border-color:#374151; }
    .dark #soil-monitoring .soil-title, .dark #soil-monitoring .soil-number { color:#f1f5f9; }
    .dark #soil-monitoring .soil-value-box { background:#1f2937; }
    .dark #soil-monitoring .soil-footer { border-color:#374151; }
</style>

<div id="soil-monitoring">
    <div class="soil-shell rounded-xl bg-white p-5 shadow-sm">
        <h2 class="soil-title mb-2 text-lg font-semibold text-gray-800">Monitoring 4 Soil Sensor</h2>
        <p class="mb-5 text-sm text-gray-500">
            Pemantauan unsur hara Nitrogen (N), Fosfor (P), dan Kalium (K).
            Status aktif menunjukkan data diterima dalam 5 menit terakhir.
        </p>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
            @forelse ($sensorNodes as $node)
                @php
                    $latestStored = $node->devices
                        ->pluck('latestReading.received_at')
                        ->filter()
                        ->map(fn ($time) => \Carbon\Carbon::parse($time))
                        ->max();
                    $isMqtt = strtoupper((string) $node->protocol_type) === 'MQTT';
                    $storedFresh = $latestStored && abs($latestStored->diffInSeconds(now())) <= 300;
                    $initialInactive = $latestStored && (!$node->is_active || !$storedFresh);
                    $initialStatus = $initialInactive ? 'Tidak Aktif' :
                        ($isMqtt ? ($latestStored ? 'Menunggu MQTT' : 'Belum Ada Data MQTT') : 'Menunggu data');
                @endphp
                <div class="soil-card rounded-xl border border-gray-200 p-4"
                     data-soil-node="{{ $node->id }}"
                     data-soil-enabled="{{ $node->is_active ? '1' : '0' }}"
                     data-soil-mqtt="{{ $isMqtt ? '1' : '0' }}"
                     data-soil-stored-time="{{ $latestStored?->toIso8601String() ?? '' }}">
                    <h3 class="soil-title font-bold text-gray-800">{{ $node->name }}</h3>
                    <div class="soil-meta">
                        <div class="soil-source">{{ $latestStored ? 'Data historis' : 'Belum ada data' }}</div>
                        <div>Diperbarui: <span class="soil-updated soil-time">{{ $latestStored?->format('Y-m-d H:i:s') ?? '-' }}</span></div>
                        <span class="soil-badge" data-state="{{ $initialInactive ? 'inactive' : 'waiting' }}">{{ $initialStatus }}</span>
                        <div>{{ $isMqtt ? 'Penerimaan MQTT Terakhir:' : 'Penerimaan data langsung:' }}
                            <span class="soil-live-time soil-time">-</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3">
                        @foreach ($node->devices->filter(fn ($device) => in_array(strtolower(trim($device->name)), ['nitrogen (n)', 'phosphorus (p)', 'potassium (k)']))->sortBy(fn ($device) => array_search(strtolower(trim($device->name)), ['nitrogen (n)', 'phosphorus (p)', 'potassium (k)'])) as $device)
                            <div class="soil-value-box rounded-lg bg-gray-50 p-3"
                                 data-soil-device="{{ $device->id }}"
                                 data-soil-decimals="{{ $device->display_decimals ?? '' }}"
                                 data-soil-device-time="{{ $device->latestReading?->received_at?->toIso8601String() ?? '' }}">
                                <p class="text-xs text-gray-500">{{ $device->name }}</p>
                                <p class="soil-number mt-1 text-xl font-bold text-gray-800">
                                    <span class="soil-reading">{{ $device->latestReading?->value ?? '--' }}</span>
                                    <span class="text-sm font-normal text-gray-500">{{ $device->unit ?? '' }}</span>
                                </p>
                            </div>
                        @endforeach
                    </div>
                    <div class="soil-footer mt-4 border-t border-gray-100 pt-3">
                        <p class="text-xs text-gray-500">Area: {{ $node->area?->name ?? 'Belum ditentukan' }}</p>
                    </div>
                </div>
            @empty
                <div class="rounded-lg bg-yellow-50 p-4 text-sm text-yellow-800 md:col-span-2 xl:col-span-4">
                    Belum ditemukan data 4 Soil Sensor.
                </div>
            @endforelse
        </div>
    </div>
</div>

<script>
(function () {
    function initSoilMonitoring() {
        const root = document.getElementById('soil-monitoring');
        if (!root || root.dataset.soilReady) return;
        root.dataset.soilReady = '1';

        const cards = [...root.querySelectorAll('[data-soil-node]')];
        const rows = new Map([...root.querySelectorAll('[data-soil-device]')]
            .map(row => [row.dataset.soilDevice, row]));
        const liveTimes = new Map();
        const timeoutMs = 5 * 60 * 1000;

        function dateMs(value) {
            if (!value) return null;
            const ms = new Date(value).getTime();
            return Number.isFinite(ms) ? ms : null;
        }

        function formatTime(ms) {
            if (ms === null) return '-';
            return new Date(ms).toLocaleString('sv-SE');
        }

        function refresh(card) {
            const id = card.dataset.soilNode;
            const live = liveTimes.get(id) ?? null;
            const stored = dateMs(card.dataset.soilStoredTime);
            const latest = Math.max(live ?? -Infinity, stored ?? -Infinity);
            const mqtt = card.dataset.soilMqtt === '1';
            const enabled = card.dataset.soilEnabled === '1';
            const source = card.querySelector('.soil-source');
            const badge = card.querySelector('.soil-badge');

            card.querySelector('.soil-updated').textContent = Number.isFinite(latest) ? formatTime(latest) : '-';
            card.querySelector('.soil-live-time').textContent = formatTime(live);
            source.textContent = live !== null && live >= (stored ?? -Infinity)
                ? (mqtt ? 'Data MQTT' : 'Data langsung')
                : (stored !== null ? 'Data historis' : 'Belum ada data');

            const now = Date.now();
            if (live === null && stored === null) {
                badge.dataset.state = 'waiting';
                badge.textContent = mqtt ? 'Belum Ada Data MQTT' : 'Menunggu data';
            } else if (!enabled || (live !== null && now - live > timeoutMs) ||
                (live === null && stored !== null && now - stored > timeoutMs)) {
                badge.dataset.state = 'inactive';
                badge.textContent = 'Tidak Aktif';
            } else if (live !== null && now - live >= -60000 && now - live <= timeoutMs) {
                badge.dataset.state = 'active';
                badge.textContent = 'Aktif';
            } else {
                badge.dataset.state = 'waiting';
                badge.textContent = mqtt
                    ? (stored === null && live === null ? 'Belum Ada Data MQTT' : 'Menunggu MQTT')
                    : 'Menunggu data';
            }
        }

        function handleSensorData(data) {
            if (!data || data.deviceId == null || data.value == null || data.value === '') return;
            const row = rows.get(String(data.deviceId));
            if (!row) return;
            const card = row.closest('[data-soil-node]');
            if (!card) return;
            if (data.nodeId != null && String(data.nodeId) !== card.dataset.soilNode) return;

            const time = dateMs(data.receivedAt);
            const value = Number(data.value);
            if (time === null || !Number.isFinite(value) || time > Date.now() + 60000) return;

            const nodeId = card.dataset.soilNode;
            const oldLive = liveTimes.get(nodeId);
            if (oldLive === undefined || time > oldLive) liveTimes.set(nodeId, time);

            const previousReading = dateMs(row.dataset.soilDeviceTime);
            if (previousReading === null || time >= previousReading) {
                const dpRaw = data.displayDecimals ?? row.dataset.soilDecimals;
                const dp = Number(dpRaw);
                row.querySelector('.soil-reading').textContent =
                    dpRaw !== '' && dpRaw != null && Number.isInteger(dp) && dp >= 0 && dp <= 20
                        ? value.toFixed(dp) : String(value);
                row.dataset.soilDeviceTime = new Date(time).toISOString();
            }
            refresh(card);
        }

        cards.forEach(refresh);
        setInterval(() => cards.forEach(refresh), 1000);

        // Layout utama proyek sudah menginisialisasi Socket.IO pada window.socket.
        if (window.socket && typeof window.socket.on === 'function') {
            window.socket.on('sensor_data', handleSensorData);
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSoilMonitoring, { once: true });
    } else {
        initSoilMonitoring();
    }
})();
</script>


                <div id="dashboardKelapa" class="space-y-6">
                <!-- RINGKASAN KELAPA -->

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Data Kelapa</p>
                        <h2 class="mt-2 text-3xl font-bold text-gray-800">
                            {{ $ringkasanKelapa['total'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Data sensor tersimpan</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Tinggi</p>
                        <h2 class="mt-2 text-3xl font-bold text-green-600">
                            {{ $ringkasanKelapa['tinggi'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Hasil klasifikasi SVM</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Sedang</p>
                        <h2 class="mt-2 text-3xl font-bold text-yellow-600">
                            {{ $ringkasanKelapa['sedang'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Hasil klasifikasi SVM</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Rendah</p>
                        <h2 class="mt-2 text-3xl font-bold text-red-600">
                            {{ $ringkasanKelapa['rendah'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Hasil klasifikasi SVM</p>
                    </div>

                </div>

                <!-- GRAFIK STATUS DAN RANDOM FOREST -->

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="mb-4 font-semibold text-gray-800">
                            Distribusi Prediksi Status Hara Tanah
                        </h2>
                        <div class="mx-auto h-72 max-w-md">
                            <canvas id="statusChart"></canvas>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="mb-4 font-semibold text-gray-800">
                            Feature Importance Random Forest
                        </h2>
                        <div class="h-72">
                            <canvas id="featureChart"></canvas>
                        </div>
                    </div>

                </div>

                <!-- EVALUASI MACHINE LEARNING -->
                @include('rekomendasi-pemupukan.ml-evaluation')

                <!-- GRAFIK SENSOR -->

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="mb-4 font-semibold text-gray-800">
                            Monitoring Moisture dan Temperature
                        </h2>
                        <div class="h-72">
                            <canvas id="moistureChart"></canvas>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <h2 class="mb-4 font-semibold text-gray-800">
                            Monitoring pH dan EC
                        </h2>
                        <div class="h-72">
                            <canvas id="phChart"></canvas>
                        </div>
                    </div>

                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="mb-4 font-semibold text-gray-800">
                        Monitoring Unsur Hara NPK
                    </h2>
                    <div class="h-72">
                        <canvas id="npkChart"></canvas>
                    </div>
                </div>

                <!-- INFORMASI SENSOR KELAPA -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-800">
                        Informasi Sensor Kelapa Terbaru
                    </h2>

                    @if(count($data) > 0)
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                            @foreach ([
                                ['Moisture', $moisture, '%'],
                                ['pH Tanah', $ph, ''],
                                ['EC', $ec, ''],
                                ['Nitrogen (N)', $nitrogen, ''],
                                ['Fosfor (P)', $fosfor, ''],
                                ['Kalium (K)', $kalium, ''],
                                ['Temperature', $temperature, '°C'],
                                ['Kondisi Moisture', $kondisiMoisture, ''],
                            ] as $item)
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs text-gray-500">{{ $item[0] }}</p>
                                    <p class="mt-2 text-xl font-bold text-gray-800">
                                        {{ $item[1] }} {{ $item[2] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                            Belum ada data sensor Kelapa.
                        </p>
                    @endif
                </div>

                <!-- HASIL PREDIKSI SVM KELAPA -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-800">
                        Hasil Prediksi Status Hara Tanah
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Hasil klasifikasi menggunakan metode Support Vector Machine (SVM).
                    </p>

                    <div class="mt-4 rounded-lg bg-gray-50 p-5">
                        <p class="text-sm text-gray-500">
                            Status hara tanah pada data sensor terbaru
                        </p>

                        <p class="mt-2 text-2xl font-bold
                            @if(strtolower($statusSVM) === 'tinggi')
                                text-green-600
                            @elseif(strtolower($statusSVM) === 'sedang')
                                text-yellow-600
                            @elseif(strtolower($statusSVM) === 'rendah')
                                text-red-600
                            @else
                                text-gray-700
                            @endif">
                            {{ $statusSVM }}
                        </p>
                    </div>
                </div>

                <!-- REKOMENDASI PEMUPUKAN KELAPA -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="text-lg font-semibold text-gray-800">
                        Rekomendasi Pemupukan Kelapa
                    </h2>

                    <p class="mt-1 text-sm text-gray-500">
                        Rekomendasi disusun berdasarkan kondisi unsur hara
                        dan aturan pada knowledge base Kelapa.
                    </p>

                    <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3">
                        @forelse ($rekomendasi as $item)
                            <div class="rounded-lg border border-gray-200 p-4">
                                <h3 class="font-semibold text-gray-800">
                                    {{ $item['unsur'] }}
                                </h3>

                                <p class="mt-2 text-sm text-gray-500">
                                    Kondisi:
                                    <span class="font-semibold text-gray-700">
                                        {{ $item['kondisi'] }}
                                    </span>
                                </p>

                                <p class="mt-2 text-sm text-gray-500">
                                    Saran pupuk:
                                </p>

                                <p class="mt-1 font-semibold text-green-700">
                                    {{ $item['pupuk'] }}
                                </p>

                                <p class="mt-2 text-sm text-gray-600">
                                    {{ $item['saran'] }}
                                </p>
                            </div>
                        @empty
                            <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 md:col-span-3">
                                Informasi kondisi unsur hara belum tersedia.
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-5 rounded-lg bg-blue-50 p-4 text-sm text-blue-800">
                        <strong>Catatan:</strong>
                        Rekomendasi pupuk merupakan saran berdasarkan kondisi unsur
                        hara dan knowledge base. Sistem tidak menentukan dosis
                        maupun jadwal pemupukan secara otomatis.
                    </div>
                </div>

                <!-- TABEL DATA KELAPA -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-5">
                        <h2 class="text-lg font-semibold text-gray-800">
                            Tabel Data Prediksi dan Rekomendasi Pemupukan Kelapa
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Data hasil prediksi status hara tanah menggunakan SVM.
                        </p>
                    </div>

                    <div class="mb-4 flex flex-col gap-3">
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                type="text"
                                id="searchDataKelapa"
                                placeholder="Cari data Kelapa..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm sm:max-w-xs"
                            >

                            <select
                                id="filterStatusKelapa"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm sm:max-w-xs"
                            >
                                <option value="">Semua Status</option>
                                <option value="Tinggi">Tinggi</option>
                                <option value="Sedang">Sedang</option>
                                <option value="Rendah">Rendah</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="exportExcel()"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700">
                                Excel
                            </button>

                            <button type="button" onclick="exportPDF()"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                                PDF
                            </button>

                            <button type="button" onclick="printTable()"
                                class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                Print
                            </button>

                            <button type="button" onclick="copyTable()"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                Copy
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="dataTableKelapa"
                            class="min-w-full border-collapse text-left text-sm">

                            <thead class="bg-gray-100 text-gray-700">
                                <tr>
                                    <th class="border px-3 py-3">No</th>
                                    <th class="border px-3 py-3">Nitrogen (N)</th>
                                    <th class="border px-3 py-3">Fosfor (P)</th>
                                    <th class="border px-3 py-3">Kalium (K)</th>
                                    <th class="border px-3 py-3">Kondisi N</th>
                                    <th class="border px-3 py-3">Kondisi P</th>
                                    <th class="border px-3 py-3">Kondisi K</th>
                                    <th class="border px-3 py-3">Prediksi SVM</th>
                                    <th class="border px-3 py-3">Rekomendasi Pemupukan</th>
                                    <th class="border px-3 py-3">Saran Pupuk</th>
                                </tr>
                            </thead>

                            <tbody id="predictionTableKelapa">
                                @forelse ($data as $index => $row)
                                    @php
                                        $status = $row['Prediksi Status Hara Tanah'] ?? '-';
                                        $kondisiN = $row['Kondisi Nitrogen'] ?? '-';
                                        $kondisiP = $row['Kondisi Fosfor'] ?? '-';
                                        $kondisiK = $row['Kondisi Kalium'] ?? '-';

                                        $saranPupuk = [];

                                        if (
                                            str_contains(strtolower($kondisiN), 'rendah') ||
                                            str_contains(strtolower($kondisiN), 'kurang')
                                        ) {
                                            $saranPupuk[] = 'Urea/ZA';
                                        }

                                        if (
                                            str_contains(strtolower($kondisiP), 'rendah') ||
                                            str_contains(strtolower($kondisiP), 'kurang')
                                        ) {
                                            $saranPupuk[] = 'SP-36';
                                        }

                                        if (
                                            str_contains(strtolower($kondisiK), 'rendah') ||
                                            str_contains(strtolower($kondisiK), 'kurang')
                                        ) {
                                            $saranPupuk[] = 'KCl/MOP';
                                        }

                                        $rekomendasiBaris = count($saranPupuk) > 0
                                            ? 'Perhatikan unsur hara yang rendah'
                                            : 'Pertahankan kondisi unsur hara';
                                    @endphp

                                    <tr class="hover:bg-gray-50">
                                        <td class="border px-3 py-3">{{ $index + 1 }}</td>
                                        <td class="border px-3 py-3">{{ $row['Nitrogen (N)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Phosphorus (P)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Pottasium (K)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $kondisiN }}</td>
                                        <td class="border px-3 py-3">{{ $kondisiP }}</td>
                                        <td class="border px-3 py-3">{{ $kondisiK }}</td>

                                        <td class="border px-3 py-3 font-semibold
                                            @if(strtolower($status) === 'tinggi')
                                                text-green-600
                                            @elseif(strtolower($status) === 'sedang')
                                                text-yellow-600
                                            @elseif(strtolower($status) === 'rendah')
                                                text-red-600
                                            @endif">
                                            {{ $status }}
                                        </td>

                                        <td class="border px-3 py-3">{{ $rekomendasiBaris }}</td>
                                        <td class="border px-3 py-3">
                                            {{ count($saranPupuk) > 0 ? implode(', ', $saranPupuk) : 'Tidak ada saran khusus' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="border px-3 py-5 text-center text-gray-500">
                                            Belum ada data prediksi Kelapa.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- ==================================================
                 DASHBOARD KELAPA SAWIT
            =================================================== -->

            <div id="dashboardSawit" class="hidden space-y-6">

                <!-- RINGKASAN SAWIT -->

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Data Sawit</p>
                        <h2 class="mt-2 text-3xl font-bold text-gray-800">
                            {{ $ringkasanSawit['total'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Data sensor tersimpan</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Tinggi</p>
                        <h2 class="mt-2 text-3xl font-bold text-green-600">
                            {{ $ringkasanSawit['tinggi'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Data prediksi Sawit</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Sedang</p>
                        <h2 class="mt-2 text-3xl font-bold text-yellow-600">
                            {{ $ringkasanSawit['sedang'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Data prediksi Sawit</p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Status Rendah</p>
                        <h2 class="mt-2 text-3xl font-bold text-red-600">
                            {{ $ringkasanSawit['rendah'] }}
                        </h2>
                        <p class="mt-1 text-xs text-gray-400">Data prediksi Sawit</p>
                    </div>

                </div>

                <!-- INFORMASI SENSOR SAWIT -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-lg font-semibold text-gray-800">
                        Informasi Sensor Kelapa Sawit Terbaru
                    </h2>

                    @if(count($dataSawit) > 0)
                        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                            @foreach ([
                                ['Nitrogen (N)', $sensorSawit['Nitrogen (N)'] ?? '-'],
                                ['Fosfor (P)', $sensorSawit['Phosphorus (P)'] ?? '-'],
                                ['Kalium (K)', $sensorSawit['Pottasium (K)'] ?? '-'],
                                ['pH Tanah', $sensorSawit['pH'] ?? '-'],
                                ['EC', $sensorSawit['EC'] ?? '-'],
                                ['Prediksi SVM', $sensorSawit['Prediksi Status Hara Tanah'] ?? 'Belum tersedia'],
                            ] as $item)
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs text-gray-500">{{ $item[0] }}</p>
                                    <p class="mt-2 text-xl font-bold text-gray-800">
                                        {{ $item[1] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-lg bg-yellow-50 p-5 text-sm text-yellow-800">
                            Data sensor Kelapa Sawit belum tersedia.
                            Data Sawit harus dimasukkan melalui sumber data tersendiri.
                        </div>
                    @endif
                </div>

                <!-- TABEL DATA SAWIT -->

                <div class="rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-5">
                        <h2 class="text-lg font-semibold text-gray-800">
                            Tabel Data Prediksi dan Rekomendasi Pemupukan Kelapa Sawit
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Data Sawit ditampilkan secara terpisah dari data Kelapa.
                        </p>
                    </div>

                    <div class="mb-4 flex flex-col gap-3">
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input
                                type="text"
                                id="searchDataSawit"
                                placeholder="Cari data Sawit..."
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm sm:max-w-xs"
                            >

                            <select
                                id="filterStatusSawit"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm sm:max-w-xs"
                            >
                                <option value="">Semua Status</option>
                                <option value="Tinggi">Tinggi</option>
                                <option value="Sedang">Sedang</option>
                                <option value="Rendah">Rendah</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" onclick="exportExcel()"
                                class="rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700">
                                Excel
                            </button>

                            <button type="button" onclick="exportPDF()"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700">
                                PDF
                            </button>

                            <button type="button" onclick="printTable()"
                                class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800">
                                Print
                            </button>

                            <button type="button" onclick="copyTable()"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                                Copy
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table id="dataTableSawit"
                            class="min-w-full border-collapse text-left text-sm">

                            <thead class="bg-gray-100 text-gray-700">
                                <tr>
                                    <th class="border px-3 py-3">No</th>
                                    <th class="border px-3 py-3">Nitrogen (N)</th>
                                    <th class="border px-3 py-3">Fosfor (P)</th>
                                    <th class="border px-3 py-3">Kalium (K)</th>
                                    <th class="border px-3 py-3">pH</th>
                                    <th class="border px-3 py-3">EC</th>
                                    <th class="border px-3 py-3">Prediksi SVM</th>
                                    <th class="border px-3 py-3">Rekomendasi Pemupukan</th>
                                    <th class="border px-3 py-3">Saran Pupuk</th>
                                </tr>
                            </thead>

                            <tbody id="predictionTableSawit">
                                @forelse ($dataSawit as $index => $row)
                                    <tr class="hover:bg-gray-50">
                                        <td class="border px-3 py-3">{{ $index + 1 }}</td>
                                        <td class="border px-3 py-3">{{ $row['Nitrogen (N)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Phosphorus (P)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Pottasium (K)'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['pH'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['EC'] ?? '-' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Prediksi Status Hara Tanah'] ?? 'Belum tersedia' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Rekomendasi Pemupukan'] ?? 'Belum tersedia' }}</td>
                                        <td class="border px-3 py-3">{{ $row['Saran Pupuk'] ?? 'Belum tersedia' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="border px-3 py-5 text-center text-gray-500">
                                            Belum ada data prediksi Kelapa Sawit.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- LIBRARY -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.4/jspdf.plugin.autotable.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {

            // ==================================================
            // 1. PILIH DASHBOARD KOMODITAS
            // ==================================================

            const pilihKomoditas = document.getElementById('pilihKomoditas');
            const dashboardKelapa = document.getElementById('dashboardKelapa');
            const dashboardSawit = document.getElementById('dashboardSawit');

            function tampilkanDashboard() {
                if (pilihKomoditas.value === 'kelapa') {
                    dashboardKelapa.classList.remove('hidden');
                    dashboardSawit.classList.add('hidden');
                } else {
                    dashboardKelapa.classList.add('hidden');
                    dashboardSawit.classList.remove('hidden');
                }
            }

            pilihKomoditas.addEventListener('change', tampilkanDashboard);
            tampilkanDashboard();

            // ==================================================
            // 2. GRAFIK KELAPA
            // ==================================================

            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: @json($labelStatus),
                    datasets: [{
                        data: @json($dataStatus),
                        backgroundColor: ['#16a34a', '#eab308', '#dc2626'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            new Chart(document.getElementById('featureChart'), {
                type: 'bar',
                data: {
                    labels: ['Fosfor (P)', 'Nitrogen (N)', 'Kalium (K)'],
                    datasets: [{
                        label: 'Feature Importance',
                        data: [0.370621, 0.354538, 0.274841],
                        backgroundColor: '#2563eb'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 0.5
                        }
                    }
                }
            });

            new Chart(document.getElementById('moistureChart'), {
                type: 'line',
                data: {
                    labels: @json($labelData),
                    datasets: [
                        {
                            label: 'Moisture',
                            data: @json($dataMoisture),
                            borderColor: '#2563eb',
                            tension: 0.3
                        },
                        {
                            label: 'Temperature',
                            data: @json($dataTemperature),
                            borderColor: '#dc2626',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            new Chart(document.getElementById('phChart'), {
                type: 'line',
                data: {
                    labels: @json($labelData),
                    datasets: [
                        {
                            label: 'pH',
                            data: @json($dataPH),
                            borderColor: '#16a34a',
                            tension: 0.3
                        },
                        {
                            label: 'EC',
                            data: @json($dataEC),
                            borderColor: '#9333ea',
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            new Chart(document.getElementById('npkChart'), {
                type: 'bar',
                data: {
                    labels: @json($labelSensor),
                    datasets: [{
                        label: 'Nilai Unsur Hara',
                        data: @json($dataNPK),
                        backgroundColor: ['#2563eb', '#16a34a', '#eab308']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });

            // ==================================================
            // 3. PENCARIAN DAN FILTER TABEL
            // ==================================================

            function pasangFilter(searchId, filterId, tableBodyId, statusColumn) {
                const searchInput = document.getElementById(searchId);
                const filterStatus = document.getElementById(filterId);
                const tableBody = document.getElementById(tableBodyId);

                if (!searchInput || !filterStatus || !tableBody) {
                    return;
                }

                function filterTable() {
                    const searchValue = searchInput.value.toLowerCase();
                    const statusValue = filterStatus.value.toLowerCase();

                    tableBody.querySelectorAll('tr').forEach(function (row) {
                        if (row.cells.length <= statusColumn) {
                            return;
                        }

                        const rowText = row.innerText.toLowerCase();
                        const statusText = row.cells[statusColumn].innerText.toLowerCase();

                        const cocokSearch = rowText.includes(searchValue);
                        const cocokStatus =
                            statusValue === '' || statusText.includes(statusValue);

                        row.style.display =
                            cocokSearch && cocokStatus ? '' : 'none';
                    });
                }

                searchInput.addEventListener('input', filterTable);
                filterStatus.addEventListener('change', filterTable);
            }

            pasangFilter(
                'searchDataKelapa',
                'filterStatusKelapa',
                'predictionTableKelapa',
                7
            );

            pasangFilter(
                'searchDataSawit',
                'filterStatusSawit',
                'predictionTableSawit',
                6
            );
        });

        // ==================================================
        // 4. MENGAMBIL TABEL SESUAI KOMODITAS TERPILIH
        // ==================================================

        function getTableData() {
            const komoditas = document.getElementById('pilihKomoditas').value;

            const tableId = komoditas === 'kelapa'
                ? 'dataTableKelapa'
                : 'dataTableSawit';

            const table = document.getElementById(tableId);

            const headers = Array.from(table.querySelectorAll('thead th'))
                .map(th => th.innerText.trim());

            const rows = Array.from(table.querySelectorAll('tbody tr'))
                .filter(row => row.style.display !== 'none')
                .filter(row => row.cells.length === headers.length)
                .map(row =>
                    Array.from(row.querySelectorAll('td'))
                        .map(td => td.innerText.trim())
                );

            return {
                headers: headers,
                rows: rows,
                komoditas: komoditas
            };
        }

        // ==================================================
        // 5. EKSPOR EXCEL
        // ==================================================

        function exportExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Library Excel belum berhasil dimuat.');
                return;
            }

            const { headers, rows, komoditas } = getTableData();

            const worksheet = XLSX.utils.aoa_to_sheet([
                headers,
                ...rows
            ]);

            const workbook = XLSX.utils.book_new();

            XLSX.utils.book_append_sheet(
                workbook,
                worksheet,
                'Data Prediksi'
            );

            XLSX.writeFile(
                workbook,
                'Data_Rekomendasi_Pemupukan_' + komoditas + '.xlsx'
            );
        }

        // ==================================================
        // 6. EKSPOR PDF
        // ==================================================

        function exportPDF() {
            if (!window.jspdf) {
                alert('Library PDF belum berhasil dimuat.');
                return;
            }

            const { jsPDF } = window.jspdf;
            const { headers, rows, komoditas } = getTableData();

            const doc = new jsPDF('l', 'mm', 'a3');

            doc.text(
                'Data Prediksi dan Rekomendasi Pemupukan ' + komoditas,
                14,
                15
            );

            doc.autoTable({
                head: [headers],
                body: rows,
                startY: 22,
                theme: 'grid',
                styles: {
                    fontSize: 7,
                    cellPadding: 2,
                    overflow: 'linebreak'
                }
            });

            doc.save('Data_Rekomendasi_Pemupukan_' + komoditas + '.pdf');
        }

        // ==================================================
        // 7. PRINT TABEL
        // ==================================================

        function printTable() {
            const { headers, rows, komoditas } = getTableData();

            const tableHTML = `
                <table>
                    <thead>
                        <tr>
                            ${headers.map(h => `<th>${h}</th>`).join('')}
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(row =>
                            `<tr>${row.map(cell => `<td>${cell}</td>`).join('')}</tr>`
                        ).join('')}
                    </tbody>
                </table>
            `;

            const win = window.open('', '_blank');

            if (!win) {
                alert('Izinkan pop-up browser untuk mencetak.');
                return;
            }

            win.document.write(`
                <html>
                    <head>
                        <title>Data Pemupukan ${komoditas}</title>
                        <style>
                            body {
                                font-family: Arial, sans-serif;
                                padding: 20px;
                            }

                            table {
                                width: 100%;
                                border-collapse: collapse;
                            }

                            th, td {
                                border: 1px solid #999;
                                padding: 6px;
                                text-align: left;
                                font-size: 11px;
                            }

                            th {
                                background: #eee;
                            }
                        </style>
                    </head>
                    <body>
                        <h2>Data Rekomendasi Pemupukan ${komoditas}</h2>
                        ${tableHTML}
                    </body>
                </html>
            `);

            win.document.close();
            win.focus();
            win.print();
        }

        // ==================================================
        // 8. SALIN TABEL
        // ==================================================

        function copyTable() {
            const { headers, rows } = getTableData();

            const text = [
                headers.join('\t'),
                ...rows.map(row => row.join('\t'))
            ].join('\n');

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text)
                    .then(() => alert('Data berhasil disalin!'))
                    .catch(() => alert('Gagal menyalin data.'));
            } else {
                alert('Fitur salin tidak tersedia pada browser ini.');
            }
        }
    </script>
</x-app-layout>
