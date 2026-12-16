<x-app-layout>

<div class="max-w-5xl mx-auto px-6 py-8">

    {{-- Header --}}
    <div class="flex items-center gap-4 mb-6">

        <a href="{{ route('engineering-cases.index') }}"
           class="w-10 h-10 rounded-xl border border-gray-200 flex items-center justify-center text-gray-500 hover:text-blue-600 hover:border-blue-300">
            ←
        </a>

        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                Tambah Engineering Case
            </h1>

            <p class="text-sm text-gray-500 mt-1">
                Simpan pengalaman lapangan sebagai bagian dari Engineering Memory.
            </p>
        </div>

    </div>


    {{-- Form --}}
    <form
        action="{{ route('engineering-cases.store') }}"
        method="POST"
        enctype="multipart/form-data"
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-6"
    >

        @csrf


        {{-- INFORMASI KASUS --}}
        <div class="mb-8">

            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-5">
                Informasi Kasus
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                {{-- Komoditas --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Komoditas
                    </label>

                    <input
                        type="text"
                        name="crop"
                        value="{{ old('crop') }}"
                        placeholder="Contoh: Kelapa"
                        required
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>


                {{-- Tanggal --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Tanggal
                    </label>

                    <input
                        type="date"
                        name="case_date"
                        value="{{ old('case_date', date('Y-m-d')) }}"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >
                </div>


                {{-- Fase --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Fase Tanaman
                    </label>

                    <select
                        name="growth_stage"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >
                        <option value="">Pilih fase</option>
                        <option value="Vegetatif">Vegetatif</option>
                        <option value="Generatif">Generatif</option>
                        <option value="Panen">Panen</option>
                    </select>
                </div>


                {{-- Lokasi --}}
                <div>
                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Lokasi
                    </label>

                    <input
                        type="text"
                        name="location"
                        value="{{ old('location') }}"
                        placeholder="Contoh: Blok A"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >
                </div>

            </div>

        </div>


        <div class="border-t border-gray-100 dark:border-gray-700 pt-8 mb-8">

            {{-- KONDISI AWAL PARAMETER --}}
<div class="border-t border-gray-100 dark:border-gray-700 pt-8 mb-8">

    <div class="flex items-center justify-between mb-5">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                Kondisi Awal (Parameter)
            </h2>

            <p class="text-sm text-gray-500 mt-1">
                Masukkan parameter kondisi awal yang menjadi bagian dari kasus.
            </p>
        </div>

        <button
            type="button"
            onclick="addParameter()"
            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold"
        >
            + Tambah Parameter
        </button>
    </div>

    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">
                        Parameter
                    </th>

                    <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">
                        Operator
                    </th>

                    <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">
                        Nilai
                    </th>

                    <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-200">
                        Satuan
                    </th>

                    <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-200">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody id="parameterRows">

                <tr class="parameter-row border-t border-gray-200 dark:border-gray-700">

                    <td class="px-4 py-3">
                        <select
                            name="parameters[0][parameter]"
                            class="parameter-select w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                            required
                        >
                            <option value="">Pilih Parameter</option>
                            <option value="Moisture">Moisture</option>
                            <option value="pH Tanah">pH Tanah</option>
                            <option value="EC">EC</option>
                            <option value="Nitrogen (N)">Nitrogen (N)</option>
                            <option value="Phosphorus (P)">Phosphorus (P)</option>
                            <option value="Potassium (K)">Potassium (K)</option>
                            <option value="Suhu Tanah">Suhu Tanah</option>
                            <option value="Salinity">Salinity</option>
                            <option value="Suhu Udara">Suhu Udara</option>
                            <option value="Kelembapan Udara">Kelembapan Udara</option>
                            <option value="Cumulative Rainfall">Cumulative Rainfall</option>
                            <option value="Atmospheric Pressure">Atmospheric Pressure</option>
                            <option value="Illumination">Illumination</option>
                            <option value="Total Radiation">Total Radiation</option>
                            <option value="Wind Speed">Wind Speed</option>
                            <option value="Average Wind Speed">Average Wind Speed</option>
                        </select>
                    </td>

                    <td class="px-4 py-3">
                        <select
                            name="parameters[0][operator]"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                            required
                        >
                            <option value="">Pilih</option>
                            <option value="=">=</option>
                            <option value="<"><</option>
                            <option value=">">></option>
                            <option value="<="><=</option>
                            <option value=">=">>=</option>
                        </select>
                    </td>

                    <td class="px-4 py-3">
                        <input
                            type="number"
                            step="any"
                            name="parameters[0][threshold_value]"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                            placeholder="Nilai"
                            required
                        >
                    </td>

                    <td class="px-4 py-3">
                        <input
                            type="text"
                            name="parameters[0][unit]"
                            class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-600 px-3 py-2"
                            placeholder="Satuan"
                        >
                    </td>

                    <td class="px-4 py-3 text-center">
                        <button
                            type="button"
                            onclick="removeParameter(this)"
                            class="text-red-500 hover:text-red-700 font-semibold"
                        >
                            🗑
                        </button>
                    </td>

                </tr>

            </tbody>
        </table>
    </div>

</div>


            {{-- KONDISI KASUS --}}
            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-5">
                Kondisi Kasus
            </h2>

            <div class="space-y-5">

                {{-- Masalah --}}
                <div>

                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Masalah
                    </label>

                    <input
                        type="text"
                        name="problem"
                        value="{{ old('problem') }}"
                        placeholder="Contoh: Daun menguning"
                        required
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >

                </div>


                {{-- Deskripsi --}}
                <div>

                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Deskripsi Kondisi
                    </label>

                    <textarea
                        name="description"
                        rows="4"
                        placeholder="Jelaskan kondisi tanaman di lapangan..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >{{ old('description') }}</textarea>

                </div>

            </div>

        </div>


        {{-- TINDAKAN & HASIL --}}
        <div class="border-t border-gray-100 dark:border-gray-700 pt-8 mb-8">

            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-5">
                Tindakan & Hasil
            </h2>

            <div class="space-y-5">

                {{-- Tindakan --}}
                <div>

                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Tindakan yang Dilakukan
                    </label>

                    <textarea
                        name="action"
                        rows="3"
                        placeholder="Contoh: Irigasi selama 20 menit"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >{{ old('action') }}</textarea>

                </div>


                {{-- Hasil --}}
                <div>

                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Hasil
                    </label>

                    <textarea
                        name="result"
                        rows="3"
                        placeholder="Contoh: Kondisi tanaman membaik"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >{{ old('result') }}</textarea>

                </div>


                {{-- Status --}}
                <div>

                    <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Status
                    </label>

                    <select
                        name="status"
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-4 py-3 text-sm focus:ring-2 focus:ring-blue-500"
                    >

                        <option value="Berhasil">Berhasil</option>
                        <option value="Dalam Analisis">Dalam Analisis</option>
                        <option value="Gagal">Gagal</option>

                    </select>

                </div>

            </div>

        </div>


        {{-- FOTO --}}
<div class="border-t border-gray-100 dark:border-gray-700 pt-8 mb-8">

    <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-2">
        Foto Kondisi Tanaman
    </h2>

    <p class="text-sm text-gray-500 mb-4">
        Tambahkan foto kondisi tanaman dari galeri perangkat.
    </p>

    <label
        for="photo"
        class="flex flex-col items-center justify-center w-full min-h-36 border-2 border-dashed border-gray-300 rounded-2xl cursor-pointer hover:border-blue-400 hover:bg-blue-50/30 transition overflow-hidden"
    >

        {{-- Preview Foto --}}
        <img
            id="photoPreview"
            src=""
            alt="Preview foto"
            class="hidden w-full max-h-64 object-cover rounded-xl"
        >

        {{-- Tampilan sebelum memilih foto --}}
        <div id="photoPlaceholder" class="flex flex-col items-center justify-center py-8">
            <svg
                class="w-8 h-8 text-blue-500 mb-2"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14M14 8h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                />
            </svg>

            <span class="text-sm text-gray-500">
                Pilih foto dari galeri
            </span>
        </div>

        <input
            id="photo"
            type="file"
            name="photo"
            accept="image/jpeg,image/png,image/webp"
            class="hidden"
            onchange="previewPhoto(event)"
        >

    </label>

    @error('photo')
        <p class="mt-2 text-sm text-red-500">
            {{ $message }}
        </p>
    @enderror

</div>

<script>

let parameterIndex = 1;

function addParameter() {

    const tbody = document.getElementById('parameterRows');

    const row = document.createElement('tr');

    row.className =
        'parameter-row border-t border-gray-200 dark:border-gray-700';

    row.innerHTML = `
        <td class="px-4 py-3">
            <select
                name="parameters[${parameterIndex}][parameter]"
                class="parameter-select w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                required
            >
                <option value="">Pilih Parameter</option>
                <option value="Moisture">Moisture</option>
                <option value="pH Tanah">pH Tanah</option>
                <option value="EC">EC</option>
                <option value="Nitrogen (N)">Nitrogen (N)</option>
                <option value="Phosphorus (P)">Phosphorus (P)</option>
                <option value="Potassium (K)">Potassium (K)</option>
                <option value="Suhu Tanah">Suhu Tanah</option>
                <option value="Salinity">Salinity</option>
                <option value="Suhu Udara">Suhu Udara</option>
                <option value="Kelembapan Udara">Kelembapan Udara</option>
                <option value="Cumulative Rainfall">Cumulative Rainfall</option>
                <option value="Atmospheric Pressure">Atmospheric Pressure</option>
                <option value="Illumination">Illumination</option>
                <option value="Total Radiation">Total Radiation</option>
                <option value="Wind Speed">Wind Speed</option>
                <option value="Average Wind Speed">Average Wind Speed</option>
            </select>
        </td>

        <td class="px-4 py-3">
            <select
                name="parameters[${parameterIndex}][operator]"
                class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                required
            >
                <option value="">Pilih</option>
                <option value="=">=</option>
                <option value="<"><</option>
                <option value=">">></option>
                <option value="<="><=</option>
                <option value=">=">>=</option>
            </select>
        </td>

        <td class="px-4 py-3">
            <input
                type="number"
                step="any"
                name="parameters[${parameterIndex}][threshold_value]"
                class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 px-3 py-2"
                placeholder="Nilai"
                required
            >
        </td>

        <td class="px-4 py-3">
            <input
                type="text"
                name="parameters[${parameterIndex}][unit]"
                class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-600 px-3 py-2"
                placeholder="Satuan"
            >
        </td>

        <td class="px-4 py-3 text-center">
            <button
                type="button"
                onclick="removeParameter(this)"
                class="text-red-500 hover:text-red-700 font-semibold"
            >
                🗑
            </button>
        </td>
    `;

    tbody.appendChild(row);

    parameterIndex++;
}


function removeParameter(button) {

    const rows = document.querySelectorAll('.parameter-row');

    if (rows.length <= 1) {
        alert('Minimal harus ada satu parameter.');
        return;
    }

    button.closest('tr').remove();
}


function previewPhoto(event) {

    const file = event.target.files[0];

    const preview = document.getElementById('photoPreview');
    const placeholder = document.getElementById('photoPlaceholder');

    if (file) {

        preview.src = URL.createObjectURL(file);

        preview.classList.remove('hidden');

        placeholder.classList.add('hidden');

    } else {

        preview.src = '';

        preview.classList.add('hidden');

        placeholder.classList.remove('hidden');
    }
}

</script>


        {{-- BUTTON --}}
        <div class="flex justify-end gap-3 pt-5 border-t border-gray-100 dark:border-gray-700">

            <a
                href="{{ route('engineering-cases.index') }}"
                class="px-5 py-2.5 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50"
            >
                Batal
            </a>

            <button
                type="submit"
                class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold shadow-sm"
            >
                Simpan Case
            </button>

        </div>

    </form>

</div>

</x-app-layout>