<?php

return [
    'title' => 'Rekomendasi Pemupukan',
    'subtitle' => 'Defuzzifikasi Centroid (0–1) & Pengetahuan Rekayasa — Parameter N, P, K (4 Sensor)',

    'crop' => 'Tanaman',
    'coconut' => 'Kelapa',
    'rubber' => 'Karet',

    'export_excel' => 'Ekspor Excel',
    'export_pdf' => 'Ekspor PDF',
    'search' => 'Cari perangkat...',

    'historical_info' => 'Data historis :crop: :count pencatatan. Bukan data real-time.',
    'historical_data' => 'Data historis',
    'updated' => 'Diperbarui',
    'no_sensor_data' => 'Belum ada data sensor.',
    'zero_warning' => 'Semua nilai NPK nol. Periksa validitas pengukuran sebelum pemupukan.',
        'quality_all_zero' => 'Perlu pemeriksaan',
        'quality_all_zero_desc' => 'Seluruh nilai NPK nol. Periksa kondisi sensor dan validitas pengukuran sebelum melakukan pemupukan.',

        'quality_partial_zero' => 'Perlu verifikasi',
        'quality_partial_zero_desc' => 'Sebagian nilai NPK nol. Verifikasi hasil pengukuran sebelum menggunakan rekomendasi pemupukan.',

        'quality_positive' => 'NPK positif',
        'quality_positive_desc' => 'Seluruh nilai NPK positif. Validitas agronomis pengukuran tetap perlu dipastikan.',

        'quality_invalid' => 'Data tidak valid',
        'quality_invalid_desc' => 'Terdapat nilai NPK kosong, negatif, atau tidak valid. Periksa kembali data pengukuran.',

        'quality_simulation' => 'Hasil perhitungan Fuzzy Mamdani perlu divalidasi sebelum pemupukan.',

    'soil_data' => 'Data Tanah (Sensor — N, P, K)',
    'fertilizer_result' => 'Hasil Rekomendasi Pemupukan (0–1)',

    'element' => 'Unsur',
    'score' => 'Skor',
    'category' => 'Kategori',
    'fertilizer' => 'Pupuk',

    'apply' => 'Berikan',
    'do_not_apply' => 'Jangan Ditambahkan',
    'not_needed' => 'Tidak Perlu Ditambahkan',
    'check_required' => 'Perlu Pemeriksaan',

    'recommendation' => 'Rekomendasi Pemupukan',
    'no_fertilizer' => 'Tidak ada pupuk yang perlu ditambahkan',

    'npk_chart' => 'Grafik Perbandingan Unsur Tanah (N, P, K)',
    'score_chart' => 'Grafik Skor Defuzzifikasi (0–1)',
    'hourly' => 'Interval Per 1 Jam',

    'nitrogen' => 'Nitrogen',
    'phosphorus' => 'Fosfor',
    'potassium' => 'Kalium',

    'urea_score' => 'Skor Urea',
    'sp36_score' => 'Skor SP-36',
    'kcl_score' => 'Skor KCl',

    'manual_test' => 'Pengujian Fuzzy Mamdani Manual',
    'calculate' => 'Hitung Rekomendasi',
    'calculating' => 'Sedang menghitung...',
    'calculation_result' => 'Hasil Perhitungan',
    'calculation_failed' => 'Perhitungan fuzzy gagal dijalankan.',

    'report_title' => 'LAPORAN REKOMENDASI PEMUPUKAN',
    'method' => 'Metode',
    'time' => 'Waktu',
    'sensor' => 'Sensor',
    'decision' => 'Keputusan',
    'total_data' => 'Jumlah data historis',
    'page' => 'Halaman',
    'of' => 'dari',

    'no_export_data' => 'Belum ada data untuk diekspor.',
    'no_chart_data' => 'Belum ada data historis untuk grafik.',
    'pdf_error' => 'Library PDF belum berhasil dimuat.',
    'chart_error' => 'Library Chart.js belum berhasil dimuat.',
    'manual_mode' => 'Mode pengujian: nilai NPK dimasukkan secara manual, bukan data sensor aktual.',
    'soil_plain' => 'Data Tanah',
    'crop_type' => 'Jenis Tanaman',
    'running' => 'Menjalankan algoritma Fuzzy Mamdani...',
    'expired' => 'Sesi kedaluwarsa. Silakan muat ulang halaman.',
    'login_expired' => 'Sesi login berakhir. Silakan login kembali.',
    'active_rules' => 'Aturan Aktif',
    'success' => 'Perhitungan Fuzzy Mamdani berhasil.',
    'pdf_note' => 'Data historis - NPK dalam mg/kg - Validasi pengukuran sebelum pemupukan.',
    'very_low' => 'Sangat Rendah',
    'low' => 'Rendah',
    'normal' => 'Normal',
    'high' => 'Tinggi',
    'very_high' => 'Sangat Tinggi',

    'mqtt_data' => 'Data MQTT',
    'no_data_status' => 'Belum Ada Data',
    'data_source_info' => ':crop: :count data (:historical historis, :mqtt MQTT).',
    'scenario_unknown_crop' => 'Jenis tanaman di lokasi sensor belum dikonfirmasi. Rekomendasi dihitung untuk tanaman yang dipilih.',
    'scenario_other_crop' => 'Jenis tanaman yang diukur berbeda. Rekomendasi dihitung untuk tanaman yang dipilih.',
    'calculation_note' => 'Rekomendasi pemupukan dihitung berdasarkan data NPK sensor menggunakan basis aturan Fuzzy Mamdani sesuai jenis tanaman yang dipilih.',
    ];