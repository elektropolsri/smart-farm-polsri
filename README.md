# 🌐 Panduan Instalasi Backend & Web Dashboard (Demo Template IoT)

Proyek ini adalah sistem **Inti (Core/Backend)** dari platform IoT Anda. Sistem ini dibangun menggunakan ekosistem campuran antara **PHP (Laravel 11)** sebagai _backend API / dashboard admin_ dan **Node.js** sebagai _middleware_ untuk melayani WebSocket dan protokol MQTT.

> **⚠️ PENTING:** Dokumen ini HANYA untuk instalasi Web/Backend. Untuk instalasi Aplikasi Mobile, silakan merujuk pada file `README.md` yang berada di dalam folder proyek `demo-template-iot-mobile`.

---

## 📋 Persyaratan Sistem
Pastikan *software* berikut terinstal di mesin Anda (Server Cloud atau PC Lokal):
- **PHP** (Versi 8.2 atau 8.3)
- **Node.js** (Versi 18+ terbaru)
- **Composer** (Package Manager PHP)
- **PostgreSQL** (Versi 15+, disarankan lengkap dengan pgAdmin)
- **Eclipse Mosquitto** (Atau MQTT Broker alternatif)
- *Tools Tambahan:* Git, PM2 (Node.js Process Manager), MQTTBox/MQTTX (Untuk testing)

---

## 🐘 Opsi 1: Instalasi Lokal (Laragon di Windows)
Sangat cocok untuk tim *developer* yang menggunakan OS Windows.

### 1. Setup Database & Konfigurasi Lingkungan
1. Buka PostgreSQL (via pgAdmin/DBeaver) dan buat database kosong bernama `demo_iot`.
2. Buka terminal di folder proyek ini (`demo-template-iot`), lalu salin konfigurasi env:
   ```bash
   cp .env.example .env
   ```
3. Buka file `.env` dan atur koneksi:
   ```env
   APP_URL=http://demo-iot.test   # Sesuaikan dengan domain lokal Laragon Anda
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=demo_iot
   DB_USERNAME=postgres
   DB_PASSWORD=password_anda
   
   WEBSOCKET_SERVER_URL=http://localhost:3003
   WEBSOCKET_INTERNAL_URL=http://localhost:3003
   ```

### 2. Membangun Aplikasi Web
Jalankan perintah ini di Terminal Laragon secara berurutan:
```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

npm install
npm run build
```

### 3. Mengaktifkan Middleware Node.js (Wajib)
Tanpa middleware ini, data sensor tidak akan masuk dan grafik *real-time* akan mati. Anda harus membuka 2 tab terminal baru:
- **Terminal 1 (Menjalankan WebSocket Server):**
  ```bash
  cd middleware/websocket_server
  npm install
  node index.js
  ```
- **Terminal 2 (Menjalankan MQTT Client):**
  ```bash
  cd middleware/mqtt_client
  npm install
  node index.js
  ```
*(Tips: Gunakan `pm2 start index.js --name mqtt-client` agar Node.js tetap menyala meski terminal ditutup).*

---

## 🐋 Opsi 2: Instalasi Cloud / VPS (Docker Compose)
Cocok untuk lingkungan *Production*. Semua *service* dijamin aman dan terisolasi.

1. Buka file `.env` dan atur koneksi ke database internal Docker:
   ```env
   APP_URL=https://iot.perusahaan.com  # Ganti dengan domain rilis Anda
   DB_HOST=postgres
   DB_PORT=5432
   
   WEBSOCKET_SERVER_URL=https://iot.perusahaan.com:3003
   WEBSOCKET_INTERNAL_URL=http://172.18.0.1:3003
   ```
2. Jalankan perintah dewa Docker:
   ```bash
   docker compose -f docker-compose.dev.yml up -d
   ```
3. Masuk ke dalam kontainer aplikasi untuk menginstal *vendor* PHP:
   ```bash
   docker compose -f docker-compose.dev.yml exec app bash
   composer install && php artisan key:generate && php artisan migrate --seed && php artisan storage:link
   exit
   ```

---

## 🔗 ATURAN SINKRONISASI DENGAN APLIKASI MOBILE

Agar **Web (Backend)** dan **Mobile App (`demo-template-iot-mobile`)** dapat terhubung dan bersinkronisasi secara sempurna, Anda WAJIB memperhatikan 3 aturan berikut:

1. **Jaringan Satu Arah (Satu Wi-Fi)**
   Jika Anda menjalankan Web ini di Localhost Laragon, pastikan HP atau Emulator Mobile App Anda berada di jaringan Wi-Fi yang sama dengan PC Anda.
2. **Ubah `API_URL` di Proyek Mobile**
   Buka folder proyek Mobile Anda, cari file `src/config/env.ts`. Pastikan nilai `API_URL` mengarah tepat ke IP Komputer Anda (Web Backend ini).
   - ❌ Salah: `API_URL: 'http://localhost/api'` (HP akan menembak ke dirinya sendiri)
   - ✅ Benar untuk Emulator Android: `API_URL: 'http://10.0.2.2:8000/api'`
   - ✅ Benar untuk Fisik/WIFI: `API_URL: 'http://192.168.1.5:8000/api'`
   - ✅ Benar untuk Cloud/VPS: `API_URL: 'https://iot.perusahaan.com/api'`
3. **Kredensial Push Notification**
   Jika backend web ini sudah menembakkan status ALARM namun aplikasi mobile tidak berbunyi, masalah utamanya ada di Firebase. Pastikan file `google-services.json` sudah diletakkan dengan benar di proyek Mobile, dan API Endpoint FCM (`/api/fcm-token`) sudah terisi dengan benar.

Selesai! Web Dashboard Anda sekarang siap melayani ribuan data sensor per detik dan merutekannya ke Aplikasi Mobile secara serempak. 🚀
