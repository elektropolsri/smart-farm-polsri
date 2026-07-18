<x-app-layout>
    <div x-data="{ pageName: `Value Path Guide` }">
        <x-breadcrumb />
    </div>

    <div class="max-w-5xl mx-auto mt-6 space-y-6">

        {{-- Header --}}
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 bg-gradient-to-r from-primary-500/10 to-indigo-500/10 dark:from-primary-900/20 dark:to-indigo-900/20 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-primary-500/20 dark:bg-primary-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Value Path Syntax Guide</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Reference for extracting data from any MQTT JSON payload</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Schema Cards --}}
        @php
            $schemas = [
                [
                    'title' => 'Plain Number',
                    'desc' => 'Payload berupa angka langsung tanpa JSON.',
                    'color' => 'emerald',
                    'path' => '(Kosongkan)',
                    'payload' => '42.5',
                    'result' => '42.5',
                ],
                [
                    'title' => 'Flat JSON Object',
                    'desc' => 'Object sederhana dengan key langsung.',
                    'color' => 'blue',
                    'path' => 'temperature',
                    'payload' => "{\n  \"temperature\": 28.5,\n  \"humidity\": 70\n}",
                    'result' => '28.5',
                ],
                [
                    'title' => 'Nested JSON Object',
                    'desc' => 'Object bertingkat / bersarang.',
                    'color' => 'violet',
                    'path' => 'sensor.data.temperature',
                    'payload' => "{\n  \"sensor\": {\n    \"data\": {\n      \"temperature\": 32.1\n    }\n  }\n}",
                    'result' => '32.1',
                ],
                [
                    'title' => 'Array Index',
                    'desc' => 'Mengambil elemen array berdasarkan posisi index.',
                    'color' => 'amber',
                    'path' => 'readings[0].value',
                    'payload' => "{\n  \"readings\": [\n    { \"value\": 100 },\n    { \"value\": 200 }\n  ]\n}",
                    'result' => '100',
                ],
                [
                    'title' => 'Array Filter (Multiplexed)',
                    'desc' => 'Mencari item dalam array berdasarkan nilai key tertentu. Cocok untuk sensor multi-parameter yang mengirim data satu per satu.',
                    'color' => 'rose',
                    'path' => 'smart_farm.[name=temperature].data',
                    'payload' => "{\n  \"smart_farm\": [\n    {\n      \"data\": \"[384]\",\n      \"name\": \"temperature\"\n    }\n  ]\n}",
                    'result' => '384',
                ],
                [
                    'title' => 'String Angka',
                    'desc' => 'Nilai berupa string yang berisi angka, otomatis dikonversi.',
                    'color' => 'cyan',
                    'path' => 'value',
                    'payload' => "{\n  \"value\": \"25.7\"\n}",
                    'result' => '25.7',
                ],
                [
                    'title' => 'Array Angka (Auto First)',
                    'desc' => 'Jika value path mengarah ke array angka, elemen pertama otomatis diambil.',
                    'color' => 'orange',
                    'path' => 'data',
                    'payload' => "{\n  \"data\": [918, 920, 915]\n}",
                    'result' => '918',
                ],
                [
                    'title' => 'String Berkurung Siku',
                    'desc' => 'Format [918] dari sensor tertentu, kurung siku otomatis dibersihkan.',
                    'color' => 'pink',
                    'path' => 'data',
                    'payload' => "{\n  \"data\": \"[918]\"\n}",
                    'result' => '918',
                ],
                [
                    'title' => 'Kombinasi Kompleks',
                    'desc' => 'Gabungan nested + array index + array filter.',
                    'color' => 'indigo',
                    'path' => 'gateway.sensors[2].readings.[type=avg].value',
                    'payload' => "{\n  \"gateway\": {\n    \"sensors\": [\n      { \"id\": \"A\" },\n      { \"id\": \"B\" },\n      {\n        \"id\": \"C\",\n        \"readings\": [\n          { \"type\": \"min\", \"value\": 10 },\n          { \"type\": \"avg\", \"value\": 25.3 }\n        ]\n      }\n    ]\n  }\n}",
                    'result' => '25.3',
                ],
            ];
        @endphp

        @foreach ($schemas as $i => $schema)
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-{{ $schema['color'] }}-100 dark:bg-{{ $schema['color'] }}-900/30 text-{{ $schema['color'] }}-600 dark:text-{{ $schema['color'] }}-400 text-sm font-black">{{ $i + 1 }}</span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $schema['title'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $schema['desc'] }}</p>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Payload --}}
                    <div>
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Payload (MQTT)</span>
                        <pre class="mt-2 bg-slate-50 dark:bg-slate-800/80 rounded-xl p-4 text-xs font-mono text-slate-700 dark:text-slate-300 overflow-x-auto border border-slate-100 dark:border-slate-700 leading-relaxed">{{ $schema['payload'] }}</pre>
                    </div>
                    {{-- Config --}}
                    <div class="space-y-3">
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Value Path</span>
                            <div class="mt-2 bg-{{ $schema['color'] }}-50 dark:bg-{{ $schema['color'] }}-900/20 rounded-xl px-4 py-3 text-sm font-mono font-bold text-{{ $schema['color'] }}-700 dark:text-{{ $schema['color'] }}-300 border border-{{ $schema['color'] }}-200 dark:border-{{ $schema['color'] }}-800">
                                {{ $schema['path'] }}
                            </div>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Extracted Value</span>
                            <div class="mt-2 bg-emerald-50 dark:bg-emerald-900/20 rounded-xl px-4 py-3 text-lg font-mono font-black text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 flex items-center gap-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                {{ $schema['result'] }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

        {{-- Syntax Cheatsheet --}}
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">⚡ Quick Syntax Cheatsheet</h3>
            </div>
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-slate-500 dark:text-slate-400 text-xs uppercase tracking-wider font-bold border-b border-slate-100 dark:border-slate-800">
                                <th class="px-4 py-3 text-left">Syntax</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-left">Contoh</th>
                            </tr>
                        </thead>
                        <tbody class="text-slate-700 dark:text-slate-300">
                            <tr class="border-b border-slate-50 dark:border-slate-800/50">
                                <td class="px-4 py-3 font-mono font-bold text-primary-600 dark:text-primary-400">key</td>
                                <td class="px-4 py-3">Akses key pada object</td>
                                <td class="px-4 py-3 font-mono text-xs">temperature</td>
                            </tr>
                            <tr class="border-b border-slate-50 dark:border-slate-800/50">
                                <td class="px-4 py-3 font-mono font-bold text-primary-600 dark:text-primary-400">key1.key2</td>
                                <td class="px-4 py-3">Akses nested object</td>
                                <td class="px-4 py-3 font-mono text-xs">sensor.data.value</td>
                            </tr>
                            <tr class="border-b border-slate-50 dark:border-slate-800/50">
                                <td class="px-4 py-3 font-mono font-bold text-primary-600 dark:text-primary-400">[0]</td>
                                <td class="px-4 py-3">Akses array berdasarkan index</td>
                                <td class="px-4 py-3 font-mono text-xs">readings[0].value</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 font-mono font-bold text-rose-600 dark:text-rose-400">[key=value]</td>
                                <td class="px-4 py-3">Cari item dalam array yang memiliki <code class="bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-xs">key</code> sama dengan <code class="bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-xs">value</code></td>
                                <td class="px-4 py-3 font-mono text-xs">data.[name=temp].value</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Configuration Recipes --}}
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-xl overflow-hidden">
            <div class="px-6 py-6 bg-gradient-to-r from-amber-500/10 to-orange-500/10 dark:from-amber-900/20 dark:to-orange-900/20 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/20 dark:bg-amber-500/10 flex items-center justify-center">
                        <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Resep Konfigurasi (Node + Device)</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">Contoh cara mengisi form Sensor Device (Node) dan Parameter (Device) secara bersamaan</p>
                    </div>
                </div>
            </div>
        </div>

        @php
            $recipes = [
                [
                    'title' => 'Skenario 1: Sensor Sederhana (1 Topik = 1 Nilai)',
                    'desc' => 'Sensor curah hujan mengirim satu angka lewat satu topik MQTT.',
                    'color' => 'emerald',
                    'icon' => '🌧️',
                    'payload' => "Topic: station/rainfall\n─────────────────────\n{ \"value\": 12.5 }",
                    'node' => [
                        'MQTT Broker' => 'Broker Utama',
                        'MQTT Topic' => 'station/rainfall',
                        'Filter Key' => '— (Kosong)',
                        'Filter Value' => '— (Kosong)',
                    ],
                    'devices' => [
                        ['Parent' => 'Sensor Curah Hujan', 'Value Path' => 'value', 'Formula' => '— (Kosong)', 'Decimals' => '1'],
                    ],
                ],
                [
                    'title' => 'Skenario 2: Multi-Sensor dalam 1 Topik (Flat JSON)',
                    'desc' => 'Satu perangkat mengirim banyak parameter sekaligus dalam satu kali publish.',
                    'color' => 'blue',
                    'icon' => '🌡️',
                    'payload' => "Topic: greenhouse/data\n─────────────────────\n{\n  \"temperature\": 28.5,\n  \"humidity\": 70,\n  \"light\": 850\n}",
                    'node' => [
                        'MQTT Broker' => 'Broker Utama',
                        'MQTT Topic' => 'greenhouse/data',
                        'Filter Key' => '— (Kosong)',
                        'Filter Value' => '— (Kosong)',
                    ],
                    'devices' => [
                        ['Parent' => 'Greenhouse Monitor', 'Value Path' => 'temperature', 'Formula' => '— (Kosong)', 'Decimals' => '1'],
                        ['Parent' => 'Greenhouse Monitor', 'Value Path' => 'humidity', 'Formula' => '— (Kosong)', 'Decimals' => '0'],
                        ['Parent' => 'Greenhouse Monitor', 'Value Path' => 'light', 'Formula' => '— (Kosong)', 'Decimals' => '0'],
                    ],
                ],
                [
                    'title' => 'Skenario 3: Sensor Soil 9-in-1 Multiplexed (Data Dicicil)',
                    'desc' => 'Sensor tanah mengirim 9 parameter SATU PER SATU via topik yang sama, dibedakan berdasarkan field "name".',
                    'color' => 'rose',
                    'icon' => '🌱',
                    'payload' => "Topic: polsri/TA\n─────────────────────\nPublish ke-1:\n{ \"smart_farm\": [{ \"data\": \"[384]\",\n  \"name\": \"temperature\" }] }\n\nPublish ke-2:\n{ \"smart_farm\": [{ \"data\": \"[70]\",\n  \"name\": \"PH\" }] }\n\n... (dst 9x giliran)",
                    'node' => [
                        'MQTT Broker' => 'Broker Utama',
                        'MQTT Topic' => 'polsri/TA',
                        'Filter Key' => '— (Kosong)',
                        'Filter Value' => '— (Kosong)',
                    ],
                    'devices' => [
                        ['Parent' => 'Soil Sensor', 'Value Path' => 'smart_farm.[name=temperature].data', 'Formula' => 'x / 10', 'Decimals' => '1'],
                        ['Parent' => 'Soil Sensor', 'Value Path' => 'smart_farm.[name=PH].data', 'Formula' => 'x / 10', 'Decimals' => '2'],
                        ['Parent' => 'Soil Sensor', 'Value Path' => 'smart_farm.[name=tds].data', 'Formula' => '— (Kosong)', 'Decimals' => '0'],
                        ['Parent' => 'Soil Sensor', 'Value Path' => 'smart_farm.[name=moisture].data', 'Formula' => '— (Kosong)', 'Decimals' => '0'],
                    ],
                ],
                [
                    'title' => 'Skenario 4: Menggunakan Node Filter (1 Topik, Banyak Perangkat Berbeda)',
                    'desc' => 'Banyak perangkat berbeda mengirim data ke topik yang sama, dibedakan oleh field "device_id" dalam payload.',
                    'color' => 'violet',
                    'icon' => '🏭',
                    'payload' => "Topic: factory/sensors\n─────────────────────\nDari Mesin A:\n{ \"device_id\": \"machine_A\",\n  \"temp\": 85.2, \"rpm\": 1200 }\n\nDari Mesin B:\n{ \"device_id\": \"machine_B\",\n  \"temp\": 42.1, \"rpm\": 800 }",
                    'node' => [
                        'MQTT Broker' => 'Broker Pabrik',
                        'MQTT Topic' => 'factory/sensors',
                        'Filter Key' => 'device_id',
                        'Filter Value' => 'machine_A',
                    ],
                    'devices' => [
                        ['Parent' => 'Mesin A Monitor', 'Value Path' => 'temp', 'Formula' => '— (Kosong)', 'Decimals' => '1'],
                        ['Parent' => 'Mesin A Monitor', 'Value Path' => 'rpm', 'Formula' => '— (Kosong)', 'Decimals' => '0'],
                    ],
                ],
            ];
        @endphp

        @foreach ($recipes as $ri => $recipe)
        <div class="rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900 shadow-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
                <span class="text-2xl">{{ $recipe['icon'] }}</span>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">{{ $recipe['title'] }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $recipe['desc'] }}</p>
                </div>
            </div>
            <div class="p-6 space-y-5">
                {{-- Payload Preview --}}
                <div>
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Contoh Payload dari Perangkat</span>
                    <pre class="mt-2 bg-slate-50 dark:bg-slate-800/80 rounded-xl p-4 text-xs font-mono text-slate-700 dark:text-slate-300 overflow-x-auto border border-slate-100 dark:border-slate-700 leading-relaxed">{{ $recipe['payload'] }}</pre>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    {{-- Node Config --}}
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-{{ $recipe['color'] }}-100 dark:bg-{{ $recipe['color'] }}-900/30 text-{{ $recipe['color'] }}-600 dark:text-{{ $recipe['color'] }}-400 text-xs font-black">N</span>
                            <span class="text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest">Isi Form Sensor Device (Node)</span>
                        </div>
                        <div class="rounded-xl border border-{{ $recipe['color'] }}-200 dark:border-{{ $recipe['color'] }}-800 overflow-hidden">
                            @foreach ($recipe['node'] as $label => $val)
                            <div class="flex border-b border-slate-100 dark:border-slate-800 last:border-b-0">
                                <div class="w-1/3 px-3 py-2.5 bg-slate-50 dark:bg-slate-800/50 text-[11px] font-bold text-slate-500 dark:text-slate-400">{{ $label }}</div>
                                <div class="w-2/3 px-3 py-2.5 text-sm font-mono text-slate-800 dark:text-slate-200">{{ $val }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Device Config --}}
                    <div>
                        <div class="flex items-center gap-2 mb-3">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-md bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 text-xs font-black">D</span>
                            <span class="text-xs font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest">Isi Form Parameter (Device) — {{ count($recipe['devices']) }} buah</span>
                        </div>
                        <div class="space-y-2">
                            @foreach ($recipe['devices'] as $di => $dev)
                            <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 overflow-hidden">
                                <div class="px-3 py-1.5 bg-emerald-50 dark:bg-emerald-900/20 text-[10px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Device {{ $di + 1 }}</div>
                                @foreach ($dev as $label => $val)
                                <div class="flex border-t border-slate-100 dark:border-slate-800">
                                    <div class="w-1/3 px-3 py-2 bg-slate-50 dark:bg-slate-800/50 text-[11px] font-bold text-slate-500 dark:text-slate-400">{{ $label }}</div>
                                    <div class="w-2/3 px-3 py-2 text-xs font-mono text-slate-800 dark:text-slate-200">{{ $val }}</div>
                                </div>
                                @endforeach
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach

    </div>
</x-app-layout>
