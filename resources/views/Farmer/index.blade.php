<x-app-layout>

    <div class="p-6">

        {{-- JUDUL --}}
        <div class="mb-6">

            <h1 class="text-3xl font-bold text-gray-800">
                Data Petani
            </h1>

            <p class="mt-1 text-gray-500">
                Kelola data tanaman dan aktivitas petani.
            </p>

        </div>


        {{-- PESAN BERHASIL --}}
        @if(session('success'))

            <div class="mb-6 rounded-lg bg-green-100 px-5 py-4 text-green-700">
                {{ session('success') }}
            </div>

        @endif


        {{-- ERROR --}}
        @if($errors->any())

            <div class="mb-6 rounded-lg bg-red-100 px-5 py-4 text-red-700">

                <ul class="list-disc pl-5">

                    @foreach($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        {{-- ========================== --}}
        {{-- FORM INPUT --}}
        {{-- ========================== --}}

        <div class="rounded-xl bg-white p-8 shadow-sm">

            <h2 class="text-2xl font-bold text-gray-800">
                Input Data Petani
            </h2>

            <p class="mt-1 mb-6 text-gray-500">
                Isi informasi sesuai kondisi lahan dan aktivitas Anda.
            </p>


            <form
                method="POST"
                action="{{ route('farmer.store') }}">

                @csrf


                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">


                    {{-- TANGGAL --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Tanggal pengisian
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="date"
                            name="tanggal_pengisian"
                            required
                            value="{{ old('tanggal_pengisian') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- JUMLAH POHON --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Jumlah pohon
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="number"
                            name="jumlah_pohon"
                            required
                            placeholder="Masukkan jumlah pohon"
                            value="{{ old('jumlah_pohon') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- JENIS TANAMAN --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Jenis tanaman
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            name="jenis_tanaman"
                            required
                            placeholder="Masukkan jenis tanaman"
                            value="{{ old('jenis_tanaman') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- LOKASI --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Lokasi lahan
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            name="lokasi_lahan"
                            required
                            placeholder="Masukkan lokasi lahan"
                            value="{{ old('lokasi_lahan') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- VARIETAS --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Varietas tanaman
                        </label>

                        <input
                            type="text"
                            name="varietas"
                            placeholder="Masukkan varietas tanaman"
                            value="{{ old('varietas') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- AKTIVITAS --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Aktivitas terakhir
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            name="jenis_aktivitas"
                            required
                            placeholder="Contoh: Pemupukan, Penyiraman"
                            value="{{ old('jenis_aktivitas') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                    </div>


                    {{-- LUAS --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Luas lahan
                            <span class="text-red-500">*</span>
                        </label>

                        <div class="flex">

                            <input
                                type="number"
                                name="luas_lahan"
                                required
                                step="0.01"
                                placeholder="Masukkan luas lahan"
                                value="{{ old('luas_lahan') }}"
                                class="w-full rounded-l-lg border border-gray-300 px-4 py-3">

                            <span class="flex items-center rounded-r-lg border border-l-0 bg-gray-100 px-5">
                                hektar
                            </span>

                        </div>

                    </div>


                    {{-- CATATAN --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Catatan
                        </label>

                        <textarea
                            name="catatan_aktivitas"
                            rows="3"
                            placeholder="Tulis catatan tambahan (opsional)"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">{{ old('catatan_aktivitas') }}</textarea>

                    </div>


                    {{-- UMUR --}}
                    <div>

                        <label class="mb-2 block font-semibold text-gray-700">
                            Umur tanaman
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="number"
                            name="umur_tanaman"
                            required
                            min="0"
                            placeholder="Masukkan umur tanaman"
                            value="{{ old('umur_tanaman') }}"
                            class="w-full rounded-lg border border-gray-300 px-4 py-3">

                        <p class="mt-1 text-sm text-gray-400">
                            Masukkan umur dalam tahun.
                        </p>

                    </div>

                </div>


                {{-- TOMBOL --}}
                <div class="mt-8 flex justify-end gap-3 border-t pt-6">

                    <button
                        type="reset"
                        class="rounded-lg bg-gray-100 px-6 py-3 font-semibold text-gray-600">

                        Reset

                    </button>


                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-7 py-3 font-semibold text-white">

                        Simpan Data

                    </button>

                </div>

            </form>

        </div>


        {{-- ========================== --}}
        {{-- RIWAYAT --}}
        {{-- ========================== --}}

        <div class="mt-6 rounded-xl bg-white p-8 shadow-sm">

            <h2 class="text-2xl font-bold text-gray-800">
                🌱 Riwayat Data Petani
            </h2>

            <p class="mt-1 mb-6 text-gray-500">
                Data yang telah Anda input sebelumnya.
            </p>


            <div class="overflow-x-auto">

                <table class="w-full text-left text-sm">

                    <thead class="bg-blue-50">

                        <tr>

                            <th class="px-4 py-3">No</th>

                            <th class="px-4 py-3">Tanggal</th>

                            <th class="px-4 py-3">Tanaman</th>

                            <th class="px-4 py-3">Varietas</th>

                            <th class="px-4 py-3">Luas</th>

                            <th class="px-4 py-3">Umur</th>

                            <th class="px-4 py-3">Jumlah Pohon</th>

                            <th class="px-4 py-3">Lokasi</th>

                            <th class="px-4 py-3">Aktivitas</th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse($farmerData as $index => $data)

                            <tr class="border-b">

                                <td class="px-4 py-4">
                                    {{ $index + 1 }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ \Carbon\Carbon::parse($data->tanggal_pengisian)->format('d-m-Y') }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->jenis_tanaman }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->varietas ?: '-' }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->luas_lahan }} ha
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->umur_tanaman }} tahun
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->jumlah_pohon }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->lokasi_lahan }}
                                </td>

                                <td class="px-4 py-4">
                                    {{ $data->jenis_aktivitas }}
                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td
                                    colspan="9"
                                    class="px-4 py-10 text-center text-gray-500">

                                    Belum ada data petani.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</x-app-layout>