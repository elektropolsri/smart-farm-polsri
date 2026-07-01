# 🧪 Buku Panduan UAT (User Acceptance Testing) Manual - IoT Platform

Dokumen ini adalah panduan langkah demi langkah untuk melakukan pengujian manual pada fitur-fitur platform IoT Anda (tidak hanya Hak Akses/RBAC, tetapi pengujian Logika dan Fungsionalitas Inti).

Silakan buka Web Browser Anda (`http://localhost:8092`) dan ikuti skenario-skenario fungsional berikut:

---

## 🏗️ Modul 1: Manajemen Infrastruktur IoT (Fitur CRUD Penuh)

**Tujuan:** Menguji alur pembuatan struktur fisik IoT dari level tertinggi (Area) hingga ke sensor terkecil (Device).

1. **Membuat dan Mengedit Area** ✅
    - Login sebagai **Engineer** atau **Super Admin**. Masuk ke menu **Area**.
    - Klik **+ Add Area**. Isi nama "Gedung Pusat". Simpan.
    - Klik ikon **Edit (Pensil)** pada "Gedung Pusat", ubah namanya menjadi "Gedung Pusat Revisi".
    - _Ekspektasi Fitur:_ Nama area langsung berubah di tabel tanpa error, mengonfirmasi fitur _Update_ berfungsi.
2. **Pembuatan Konfigurasi Sensor Utama (Sensors & Infra)** ✅
    - Masuk ke menu **Sensors** -> **+ Add Sensor**.
    - Isi form pendaftaran Sensor:
        - Nama: `Gateway Lantai 1`
        - Protocol Type: Pilih `MQTT`.
        - MQTT Topic: Ketik `telemetry/gedung-pusat/lt1`.
    - _Ekspektasi Fitur:_ Form menyimpan pengaturan komunikasi (Topik MQTT) dengan sukses yang akan digunakan _backend_ untuk _subscribe_ ke broker.
3. **Pendaftaran Parameter Data (Parameters)** ✅
    - Masih di tabel Sensors, klik ikon **View (Mata)** pada `Gateway Lantai 1`.
    - Di tab **Parameters**, klik **+ Add Parameter**.
    - Isi Nama: `Suhu Ruang`, Unit: `Celsius`.
    - _Ekspektasi Fitur:_ Parameter langsung muncul. Tabel akan menunjukkan ID Parameter yang nantinya digunakan saat mengirim payload _hardware_.

---

## 📡 Modul 2: Uji Coba Telemetri & Real-Time Dashboard

**Tujuan:** Menguji apakah data sensor dari perangkat fisik/simulasi benar-benar masuk dan merender di layar tanpa perlu _refresh_ halaman (WebSockets).

1. **Simulasi Pengiriman Data (Hardware Mocking)**
    - Buka aplikasi **MQTT Explorer** (atau _Postman_ jika Anda punya rute API simulator).
    - Sambungkan ke broker MQTT Anda (biasanya `localhost:1883`).
    - Kirim _Publish_ ke topik: `telemetry/gedung-pusat/lt1` (Sesuai pengaturan Sensor di Modul 1).
    - Isi _Payload_ JSON (Sesuaikan _key_ dengan nama parameter di sistem):
        ```json
        { "Suhu Ruang": 28.5 }
        ```
2. **Validasi Dashboard Real-Time**
    - Di Web, masuk ke menu **Dashboard** (Gunakan _Role Viewer_ atau siapapun).
    - _Ekspektasi Fitur:_ Kartu (Card) untuk `Suhu Ruang` akan otomatis berkedip, dan angkanya berubah menjadi **28.5 Celsius** secara _real-time_ tanpa memuat ulang (refresh) halaman. Warna kartu mungkin juga berubah berdasarkan statusnya (Online).

---

## 📈 Modul 3: Analytics (Trending & Filter Grafik)

**Tujuan:** Menguji visualisasi data historis dan interaktivitas komponen Grafik.

1. **Render Kurva Data (Line Chart)**
    - Buka menu **Trending**.
    - Pada kolom pemilihan (_Dropdown_), pilih "Suhu Ruang".
    - Pada rentang waktu (_Period_), pilih "Today" atau rentang tanggal spesifik (_Custom Date_).
    - _Ekspektasi Fitur:_ Grafik Garis (_Line Chart_) muncul, menggambarkan pergerakan titik data dari waktu ke waktu.
2. **Fitur Tooltip & Zoom**
    - Arahkan kursor (_Hover_) ke titik-titik pada grafik.
    - _Ekspektasi Fitur:_ _Tooltip_ akan muncul menampilkan angka detail dan jam spesifik kejadian, membuktikan pustaka grafik (Chart.js / ApexCharts) berjalan lancar.

---

## 🚨 Modul 4: Engine Alarm Otomatis

**Tujuan:** Menguji kecerdasan sistem dalam menangkap data tidak normal (Anomali) berdasarkan aturan yang Anda buat.

1. **Pembuatan Parameter Bahaya (Threshold)**
    - Login sebagai **Engineer**. Buka menu **Alarm Rules**.
    - Klik **+ Add Rule**, pilih alat `Suhu Ruang`.
    - Buat Aturan: Operator `>`, Value `35`, Label `OVERHEAT`, Color `#ff0000`, Cooldown `60` detik. Simpan.
2. **Uji Coba Pemantik Alarm (Triggering)**
    - Buka kembali **MQTT Explorer**, kirim suhu `38.0` ke topik yang sama seperti di Modul 2.
3. **Validasi Alarm Log**
    - Buka menu **Alarm Logs**.
    - _Ekspektasi Fitur:_ Muncul satu baris log baru berwarna Merah (`OVERHEAT`) untuk `Suhu Ruang` dengan nilai `38.0`.
    - Kirim lagi suhu `39.0` secara instan (dalam waktu kurang dari 60 detik).
    - _Ekspektasi Fitur:_ Log baru **TIDAK** muncul, membuktikan fitur **Cooldown Engine** berfungsi dengan baik untuk mencegah spam log.

---

## 🗂️ Modul 5: Filter Riwayat & Export Data (Reporting)

**Tujuan:** Menguji fungsi mesin telusur, filter rentang waktu, dan fitur unduh berkas bagi Manajemen/Operator.

1. **Pencarian Data Spesifik**
    - Buka menu **Logs** (Device Readings Log).
    - Ketikkan "Suhu" pada kotak pencarian (_Search Bar_) dan atur kalender ke periode hari ini.
    - _Ekspektasi Fitur:_ Tabel difilter secara dinamis (_AJAX/Livewire/Inertia_) hanya memunculkan data yang relevan.
2. **Eksploitasi Fitur Export**
    - Di halaman Log tersebut, cari dan klik tombol **Export** (Misal: Export to CSV / Excel).
    - _Ekspektasi Fitur:_ File Excel/CSV berhasil diunduh. Jika Anda membukanya, data harus rapi dan sesuai dengan tabel yang difilter.

---

## ⚙️ Modul 6: Pengaturan Akun Pribadi (Profile & Keamanan)

**Tujuan:** Memastikan tiap pengguna dapat memanajemen profil mereka secara fungsional.

1. **Pembaruan Kolom Username & Email**
    - Masuk ke menu **Profile** (Klik foto Anda di sudut kanan atas).
    - Ubah isi kolom **Username** menjadi nama yang unik (misal: `operatorhebat`). Klik _Save_.
    - _Ekspektasi Fitur:_ Muncul ceklis "Saved". Data berhasil diperbarui.
2. **Tes Validasi Unik (Unique Check)**
    - Ubah kembali email atau _username_ Anda menjadi sama dengan milik pengguna lain (misal mencoba menggunakan email `admin@example.com`). Klik _Save_.
    - _Ekspektasi Fitur:_ Form memunculkan peringatan berwarna merah (_The username has already been taken_). Ini membuktikan validasi sistem keamanan form berfungsi ketat.
