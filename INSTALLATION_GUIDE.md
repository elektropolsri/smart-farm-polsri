# Panduan Instalasi Lokal (Demo Template IoT)

Proyek ini membutuhkan ekosistem campuran antara **PHP (Laravel)** sebagai _core backend_ dan **Node.js** sebagai jembatan _middleware_ (WebSocket & MQTT). Berikut adalah panduan instalasi di lokal menggunakan **Docker Compose** (Rekomendasi) maupun **Laragon/XAMPP**.

---

## 📑 Daftar Isi
- [Opsi 1: Menggunakan Docker Compose (Rekomendasi)](#-opsi-1-menggunakan-docker-compose-sangat-direkomendasikan)
- [Opsi 2: Menggunakan Laragon/XAMPP (Windows)](#-opsi-2-menggunakan-laragon-windows)
- [Panduan Troubleshooting (Penting!)](#%EF%B8%8F-panduan-troubleshooting)

---

## 🐋 Opsi 1: Menggunakan Docker Compose (Sangat Direkomendasikan)

Cara ini paling aman karena versi PHP, ekstensi, dan PostgreSQL sudah diisolasi di dalam kontainer.

### 1. Persiapan Awal

1. Pastikan **Docker** dan **Docker Compose** sudah terinstal.
2. Salin file konfigurasi _environment_:
    ```bash
    cp .env.example .env
    ```
3. Buka file `.env` dan pastikan konfigurasi berikut sesuai:
    - `APP_URL=http://localhost:8092` (Sesuai konfigurasi port web docker)
    - `DB_HOST=postgres`
    - `DB_PORT=5432`
    - `REDIS_HOST=redis` (Jika pakai redis)

    **[Penting] Konfigurasi URL WebSocket:**
    - `WEBSOCKET_SERVER_URL=http://localhost:3002` _(URL untuk browser/frontend menghubungi WebSocket)_
    - `WEBSOCKET_INTERNAL_URL=http://172.18.0.1:3002` _(URL untuk backend Laravel di dalam Docker menghubungi WebSocket di komputer Host/Lokal Anda. Jika gagal, coba `http://host.docker.internal:3002`)_

### 2. Membangun & Menjalankan Kontainer

Jalankan perintah berikut di terminal (berada di root proyek) untuk mem-build dan menyalakan kontainer:

```bash
docker compose -f docker-compose.dev.yml up -d --build
```

Tunggu hingga kontainer `app` (PHP-FPM), `nginx`, dan `postgres` berstatus "healthy".

### 3. Setup Backend Laravel & Frontend Vite

**⚠️ PENTING (Jebakan Volume Mount):**
Karena `docker-compose.dev.yml` me-_mount_ folder laptop Anda ke dalam kontainer (`.:/var/www`), maka hasil `composer install` saat proses build akan tertimpa oleh folder lokal Anda yang masih kosong. Oleh karena itu, instalasi harus dilakukan **setelah** kontainer menyala.

Jalankan perintah berikut untuk mengeksekusi instalasi di dalam kontainer `app`. Kita bisa menggunakan *helper script* `./dev` yang sudah disediakan agar perintahnya lebih pendek (dan otomatis menggunakan user `www-data` agar file tidak menjadi milik `root`):

```bash
# 1. Install dependensi PHP
./dev composer install

# 2. Setup Laravel Key & Database
./dev php artisan key:generate
./dev php artisan migrate --seed
./dev php artisan storage:link

# 3. Install dependensi Frontend 
./dev npm install

# 4. Jalankan Vite Server (Biarkan terminal ini terbuka)
./dev npm run dev -- --host
```

### 4. Menjalankan Middleware Node.js (Host Mesin)

Untuk _middleware_ (Node.js), sebaiknya dijalankan di _host_ komputer Anda. Pastikan Node.js v18/v20+ terinstal. Buka terminal baru:

- **Terminal 1 (WebSocket):**
    ```bash
    cd middleware/websocket_server
    npm install
    node index.js
    ```
- **Terminal 2 (MQTT Client):**
    ```bash
    cd middleware/mqtt_client
    npm install
    node index.js
    ```

Aplikasi sekarang bisa diakses di **http://localhost:8092**! 🎉

---

## 🐘 Opsi 2: Menggunakan Laragon (Windows)

Jika Anda lebih terbiasa dengan Laragon, pastikan Anda telah menginstal **PostgreSQL** di Laragon dan menggunakan **PHP 8.2/8.3**.

### 1. Persiapan Environment

1. Buat database baru di PostgreSQL (misal: `demo_iot`).
2. Duplikat `.env.example` menjadi `.env`.
3. Buka `.env` dan sesuaikan koneksi ke _localhost_:

    ```env
    APP_URL=http://demo-iot.test   # Sesuaikan dengan virtual host Laragon Anda
    DB_CONNECTION=pgsql
    DB_HOST=127.0.0.1
    DB_PORT=5432
    DB_DATABASE=demo_iot
    DB_USERNAME=postgres
    DB_PASSWORD=password_anda

    # Konfigurasi Middleware
    WEBSOCKET_SERVER_URL=http://localhost:3002
    WEBSOCKET_INTERNAL_URL=http://localhost:3002
    ```

### 2. Setup Backend Laravel

Buka terminal Laragon, arahkan ke folder proyek, dan jalankan:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

### 3. Setup Frontend (Vite)

Di terminal Laragon yang sama:

```bash
npm install
npm run dev
```

### 4. Menjalankan Middleware Node.js

Proyek ini membutuhkan 2 jembatan (bridge) Node.js yang harus terus berjalan di _background_. Anda bisa membuka tab terminal Laragon baru untuk masing-masing.

- **Tab 1: Menjalankan WebSocket Server**
    ```bash
    cd middleware/websocket_server
    npm install
    node index.js
    ```
- **Tab 2: Menjalankan MQTT Driver**
    ```bash
    cd middleware/mqtt_client
    npm install
    node index.js
    ```

**Penting:** Jika Anda menutup terminal, WebSocket dan MQTT juga akan mati. Untuk lingkungan _Production_, sebaiknya gunakan **PM2** (`npm install -g pm2`) untuk menjalankan Node.js di _background_ (`pm2 start index.js --name mqtt-driver`).

### Selesai! 🎉

Buka aplikasi di browser menggunakan URL Laragon Anda (misal: `http://demo-iot.test`).
Login menggunakan akun yang otomatis dibuat dari `--seed` (contoh: `superadmin@example.com` / `password`).

---

## 🛠️ Panduan Troubleshooting

Jika Anda mengalami masalah (layar putih, data tidak masuk, atau error 500), berikut adalah cara mendiagnosisnya:

### 1. Troubleshooting Backend / Web (Laravel & Docker)

- **Melihat Error Log Laravel:**
  Jika terjadi Error 500, cek file log Laravel untuk mengetahui penyebab utamanya:
  ```bash
  # Pantau log secara realtime (jalankan di host linux Anda):
  tail -f storage/logs/laravel.log
  ```
- **Melihat Status Container Docker:**
  Pastikan semua container berstatus `Up` (terutama `postgres` dan `app`):
  ```bash
  docker compose -f docker-compose.dev.yml ps
  ```
- **Melihat Log dari Container (Nginx / PHP-FPM):**
  Jika web tidak bisa diakses sama sekali (contoh: *502 Bad Gateway*):
  ```bash
  docker compose -f docker-compose.dev.yml logs -f app
  docker compose -f docker-compose.dev.yml logs -f nginx
  ```
- **Masalah Cache / Konfigurasi Tidak Berubah:**
  Jika Anda mengubah file `.env` namun aplikasi seolah tidak merespon perubahan tersebut, bersihkan cache:
  ```bash
  ./dev php artisan optimize:clear
  ```

### 2. Troubleshooting Middleware (WebSocket, MQTT, Modbus)

Middleware Node.js adalah jantung aliran data *real-time* di aplikasi IoT ini. Jika data sensor tidak muncul di Dashboard, cek hal-hal berikut:

- **Apakah WebSocket Berjalan?**
  Pastikan terminal yang menjalankan `node index.js` di folder `websocket_server` tidak _crash_ atau error. Perhatikan log yang muncul. Jika error `Connection Refused` muncul di aplikasi web, periksa pengaturan port dan URL `WEBSOCKET_SERVER_URL` di file `.env`.
- **Apakah Driver (MQTT/Modbus) Menerima Data?**
  Cek terminal yang menjalankan `mqtt_client` atau `modbus_client`. Anda seharusnya melihat log (teks) setiap kali ada data masuk dari alat fisik.
  - Jika **tidak ada log sama sekali**, berarti alat fisik/sensor belum terhubung dengan baik atau konfigurasi IP/Topik salah.
  - Jika **ada log data masuk, tapi tidak muncul di web**, periksa komunikasi antara Driver dengan WebSocket (pastikan `WEBSOCKET_INTERNAL_URL` di `.env` bisa diakses oleh Driver).
- **Wajib Restart Saat Edit Kode JS:**
  Tidak seperti PHP, jika Anda mengubah kode pada file `.js` di dalam folder middleware, Anda wajib **mematikan (Ctrl+C)** lalu **menyalakan ulang** (`node index.js`) agar modifikasi kode tersebut terbaca oleh sistem.
