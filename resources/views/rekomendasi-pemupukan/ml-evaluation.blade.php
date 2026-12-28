<div id="ml-evaluation" class="space-y-6">

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">
            Data Quality dan Preprocessing
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Hasil audit dataset historis Kelapa.
        </p>

        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['Total Dataset', '104'],
                ['Missing Value', '0'],
                ['Duplikasi Baris', '0'],
                ['Kombinasi NPK Unik', '69'],
                ['Pengulangan NPK', '35'],
                ['Fitur Input', '3'],
                ['Data Training', '83'],
                ['Kandidat Testing', '21']
            ] as $metric)
                <div class="rounded-lg bg-gray-50 p-4">
                    <p class="text-sm text-gray-500">
                        {{ $metric[0] }}
                    </p>
                    <p class="mt-2 text-2xl font-bold text-gray-800">
                        {{ $metric[1] }}
                    </p>
                </div>
            @endforeach
        </div>

        <h3 class="mt-6 font-semibold text-gray-800">
            Pipeline Machine Learning
        </h3>

        <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
            @foreach ([
                ['Input NPK', 'Nitrogen, Fosfor, Kalium'],
                ['Random Forest', '100 trees, 3 fitur dipertahankan'],
                ['StandardScaler', 'Standardisasi fitur'],
                ['SVM', 'Kernel RBF, C = 1']
            ] as $step)
                <div class="rounded-lg border border-gray-200 p-4">
                    <p class="font-semibold text-green-700">
                        {{ $step[0] }}
                    </p>
                    <p class="mt-2 text-sm text-gray-600">
                        {{ $step[1] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">
            Correlation Heatmap NPK
        </h2>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full border-collapse text-center text-sm">
                <thead>
                    <tr>
                        <th class="p-3">Parameter</th>
                        <th class="p-3">Nitrogen</th>
                        <th class="p-3">Fosfor</th>
                        <th class="p-3">Kalium</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (['Nitrogen', 'Fosfor', 'Kalium'] as $i => $name)
                        <tr>
                            <th class="border p-3">{{ $name }}</th>
                            @for ($j = 0; $j < 3; $j++)
                                <td class="border p-5 font-bold" style="background-color: #166534; color: #ffffff;">
                                    {{ $i === $j ? '1.0000' : '0.9999' }}
                                </td>
                            @endfor
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-sm text-gray-600">
            Korelasi Pearson menunjukkan hubungan linear
            positif yang sangat kuat antara ketiga fitur NPK.
        </p>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="text-lg font-semibold text-gray-800">
            Machine Learning Model Evaluation
        </h2>

        <p class="mt-1 text-sm text-gray-500">
            Random Forest dan Support Vector Machine.
            Evaluasi kandidat testing hasil rekonstruksi split 80:20.
        </p>

        <div class="mt-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['Accuracy', '95.24%'],
                ['Precision Weighted', '95.71%'],
                ['Recall Weighted', '95.24%'],
                ['F1-score Weighted', '94.89%']
            ] as $metric)
                <div class="rounded-lg bg-gray-50 p-4">
                    <p class="text-sm text-gray-500">
                        {{ $metric[0] }}
                    </p>
                    <p class="mt-2 text-2xl font-bold text-green-700">
                        {{ $metric[1] }}
                    </p>
                </div>
            @endforeach
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

            <div>
                <h3 class="mb-4 font-semibold text-gray-800">
                    Perbandingan Accuracy
                </h3>

                @foreach ([
                    ['Training', 98.80, '82/83'],
                    ['Testing', 95.24, '20/21'],
                    ['Testing NPK Baru', 92.31, '12/13'],
                    ['Seluruh Dataset', 98.08, '102/104']
                ] as $metric)
                    <div class="mb-4">
                        <div class="mb-1 flex justify-between text-sm">
                            <span>{{ $metric[0] }}</span>
                            <strong>{{ $metric[1] }}%</strong>
                        </div>

                        <div class="h-4 rounded-full bg-gray-200">
                            <div class="h-4 rounded-full bg-green-600"
                                style="width: {{ $metric[1] }}%">
                            </div>
                        </div>

                        <p class="mt-1 text-xs text-gray-500">
                            {{ $metric[2] }} prediksi benar
                        </p>
                    </div>
                @endforeach
            </div>

            <div>
                <h3 class="mb-4 font-semibold text-gray-800">
                    Confusion Matrix Testing
                </h3>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-center text-sm">
                        <thead>
                            <tr>
                                <th class="p-2">Aktual / Prediksi</th>
                                <th class="p-2">Rendah</th>
                                <th class="p-2">Sedang</th>
                                <th class="p-2">Tinggi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ([
                                ['Rendah', [9, 0, 0]],
                                ['Sedang', [1, 2, 0]],
                                ['Tinggi', [0, 0, 9]]
                            ] as $i => $row)
                                <tr>
                                    <th class="border p-3">
                                        {{ $row[0] }}
                                    </th>

                                    @foreach ($row[1] as $j => $value)
                                        <td class="border p-5 text-xl font-bold
                                            {{ $i === $j
                                                ? 'bg-green-600 text-white'
                                                : ($value > 0
                                                    ? 'bg-red-100 text-red-700'
                                                    : 'bg-gray-50 text-gray-500') }}">
                                            {{ $value }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-sm text-gray-500">
                    20 prediksi benar dan 1 salah klasifikasi.
                </p>
            </div>
        </div>

        <div class="mt-5 rounded-lg bg-yellow-50 p-4 text-sm text-yellow-800">
            <strong>Catatan evaluasi:</strong>
            Hasil ini merupakan snapshot audit dataset Kelapa.
            Pembagian training dan testing direkonstruksi menggunakan
            stratifikasi dan random_state 42.
            Sebanyak 8 dari 21 observasi testing memiliki kombinasi
            NPK yang sama dengan training.
            Validasi eksternal masih diperlukan.
        </div>
    </div>

</div>
