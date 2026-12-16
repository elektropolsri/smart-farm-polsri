<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>Aktivitas Petani</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f8fc;
            color: #17365d;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }

        .header h1 {
            margin: 0;
            font-size: 28px;
        }

        .header p {
            color: #6b7280;
            margin-top: 8px;
        }

        /* STEP */

        .steps {
            display: flex;
            justify-content: space-between;
            margin: 35px 0;
        }

        .step {
            text-align: center;
            flex: 1;
            position: relative;
        }

        .step-number {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: auto;
            font-weight: bold;
        }

        .step.active .step-number {
            background: #1683e8;
            color: white;
        }

        .step.active .step-title {
            color: #1683e8;
            font-weight: bold;
        }

        .step-title {
            margin-top: 8px;
            font-size: 14px;
        }

        /* FORM */

        .form-header {
            background: #e5f3ff;
            padding: 22px;
            border-radius: 10px 10px 0 0;
        }

        .form-header h2 {
            margin: 0;
        }

        .form-header p {
            margin-bottom: 0;
            color: #60748a;
        }

        .form-body {
            padding: 25px;
            border: 1px solid #e3eaf2;
            border-top: none;
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .required {
            color: red;
        }

        input,
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd6e0;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .checkbox-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: normal;
        }

        .checkbox-item input {
            width: auto;
        }

        .upload {
            border: 2px dashed #cbd5e1;
            padding: 35px;
            text-align: center;
            border-radius: 8px;
            color: #64748b;
        }

        .buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 25px;
        }

        .btn {
            padding: 13px 25px;
            border-radius: 7px;
            border: none;
            cursor: pointer;
            font-size: 15px;
        }

        .btn-back {
            background: #e5e7eb;
        }

        .btn-next {
            background: #1683e8;
            color: white;
        }

        .alert {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error {
            color: red;
            font-size: 13px;
            margin-top: 5px;
        }

        @media(max-width: 700px) {
            .grid {
                grid-template-columns: 1fr;
            }

            .steps {
                overflow-x: auto;
            }

            .step-title {
                font-size: 11px;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="card">

        <div class="header">
            <h1>🌱 Input Data Petani</h1>
            <p>
                Lengkapi informasi aktivitas yang dilakukan pada lahan
            </p>
        </div>

        <!-- STEP -->

        <div class="steps">

            <div class="step">
                <div class="step-number">✓</div>
                <div class="step-title">Tanaman</div>
            </div>

            <div class="step">
                <div class="step-number">✓</div>
                <div class="step-title">Budidaya</div>
            </div>

            <div class="step">
                <div class="step-number">✓</div>
                <div class="step-title">Kondisi Tanaman</div>
            </div>

            <div class="step active">
                <div class="step-number">4</div>
                <div class="step-title">Aktivitas</div>
            </div>

            <div class="step">
                <div class="step-number">5</div>
                <div class="step-title">Panen</div>
            </div>

            <div class="step">
                <div class="step-number">6</div>
                <div class="step-title">Gudang</div>
            </div>

        </div>

        @if(session('success'))
            <div class="alert">
                {{ session('success') }}
            </div>
        @endif

        <form
            action="{{ route('farmer.activity.store') }}"
            method="POST"
            enctype="multipart/form-data">

            @csrf

            <div class="form-header">

                <h2>4. Aktivitas Petani</h2>

                <p>
                    Catat pekerjaan harian yang dilakukan pada lahan Anda
                </p>

            </div>

            <div class="form-body">

                <div class="grid">

                    <!-- KIRI -->

                    <div>

                        <div class="form-group">

                            <label>
                                Tanggal aktivitas
                                <span class="required">*</span>
                            </label>

                            <input
                                type="date"
                                name="tanggal_aktivitas"
                                value="{{ old('tanggal_aktivitas') }}">

                            @error('tanggal_aktivitas')
                                <div class="error">{{ $message }}</div>
                            @enderror

                        </div>


                        <div class="form-group">

                            <label>
                                Jenis aktivitas yang dilakukan
                                <span class="required">*</span>
                            </label>

                            <div class="checkbox-list">

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Penyiraman">
                                    Penyiraman
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Pemupukan">
                                    Pemupukan
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Penyemprotan">
                                    Penyemprotan
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Pemangkasan">
                                    Pemangkasan
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Pembersihan lahan">
                                    Pembersihan lahan
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Pemeriksaan tanaman">
                                    Pemeriksaan tanaman
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Panen">
                                    Panen
                                </label>

                                <label class="checkbox-item">
                                    <input
                                        type="checkbox"
                                        name="jenis_aktivitas[]"
                                        value="Lainnya">
                                    Lainnya
                                </label>

                            </div>

                        </div>


                        <div class="form-group">

                            <label>
                                Jika lainnya, sebutkan
                            </label>

                            <input
                                type="text"
                                name="aktivitas_lainnya"
                                placeholder="Contoh: pengendalian gulma">

                        </div>


                        <div class="form-group">

                            <label>
                                Catatan aktivitas
                            </label>

                            <textarea
                                name="catatan"
                                placeholder="Tuliskan catatan tambahan mengenai aktivitas yang dilakukan..."></textarea>

                        </div>

                    </div>


                    <!-- KANAN -->

                    <div>

                        <div class="form-group">

                            <label>
                                Durasi pekerjaan
                                <span class="required">*</span>
                            </label>

                            <input
                                type="number"
                                step="0.5"
                                name="durasi_pekerjaan"
                                placeholder="Contoh: 3">

                            <small>Jam</small>

                        </div>


                        <div class="form-group">

                            <label>
                                Jumlah pekerja
                                <span class="required">*</span>
                            </label>

                            <input
                                type="number"
                                name="jumlah_pekerja"
                                placeholder="Contoh: 2">

                            <small>Orang</small>

                        </div>


                        <div class="form-group">

                            <label>
                                Alat yang digunakan
                            </label>

                            <select name="alat">

                                <option value="">
                                    -- Pilih alat --
                                </option>

                                <option value="Cangkul">
                                    Cangkul
                                </option>

                                <option value="Sprayer">
                                    Sprayer
                                </option>

                                <option value="Mesin potong">
                                    Mesin potong
                                </option>

                                <option value="Traktor">
                                    Traktor
                                </option>

                                <option value="Manual">
                                    Manual
                                </option>

                                <option value="Lainnya">
                                    Lainnya
                                </option>

                            </select>

                        </div>


                        <div class="form-group">

                            <label>
                                Pupuk yang digunakan
                            </label>

                            <select name="pupuk">

                                <option value="">
                                    -- Tidak menggunakan pupuk --
                                </option>

                                <option value="NPK 16-16-16">
                                    NPK 16-16-16
                                </option>

                                <option value="Urea">
                                    Urea
                                </option>

                                <option value="Organik">
                                    Organik
                                </option>

                                <option value="ZA">
                                    ZA
                                </option>

                                <option value="Lainnya">
                                    Lainnya
                                </option>

                            </select>

                        </div>


                        <div class="form-group">

                            <label>
                                Jumlah pupuk
                            </label>

                            <input
                                type="number"
                                step="0.1"
                                name="jumlah_pupuk"
                                placeholder="Contoh: 5">

                            <small>Kg</small>

                        </div>


                        <div class="form-group">

                            <label>
                                Dokumentasi aktivitas
                            </label>

                            <div class="upload">

                                📷

                                <br><br>

                                <label>
                                    Klik untuk mengunggah foto
                                </label>

                                <input
                                    type="file"
                                    name="foto"
                                    accept=".jpg,.jpeg,.png">

                                <small>
                                    JPG / PNG, maksimal 5 MB
                                </small>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- BUTTON -->

                <div class="buttons">

                    <button
                        type="button"
                        class="btn btn-back"
                        onclick="history.back()">

                        ← Kembali

                    </button>

                    <button
                        type="submit"
                        class="btn btn-next">

                        Lanjut →

                    </button>

                </div>

            </div>

        </form>

    </div>

</div>

</body>
</html>