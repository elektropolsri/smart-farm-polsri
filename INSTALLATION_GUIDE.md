# Panduan Instalasi Menyeluruh (Web & Mobile IoT Platform)

Dokumen ini berisi panduan instalasi end-to-end untuk seluruh ekosistem IoT Anda, yang dipisahkan secara rapi antara **Platform Web** dan **Aplikasi Mobile**, namun tetap memiliki aturan sinkronisasi yang jelas.

---

## 🏗️ BAGIAN 1: INSTALASI WEB PLATFORM (`demo-template-iot`)

### Opsi A: Instalasi Lokal / Development (Laragon di Windows)
Cara ini paling cepat untuk _development_ lokal menggunakan OS Windows.

**1. Setup Database & Environment**
- Buat database baru di PostgreSQL (misal: `demo_iot`).
- Salin `cp .env.example .env` dan sesuaikan:
  ```env
  APP_URL=http://demo-iot.test   # URL Virtual Host Laragon Anda
  DB_CONNECTION=pgsql
  DB_HOST=127.0.0.1
  DB_PORT=5432
  DB_DATABASE=demo_iot
  DB_USERNAME=postgres
  DB_PASSWORD=password_anda
  
  WEBSOCKET_SERVER_URL=http://localhost:3003
  WEBSOCKET_INTERNAL_URL=http://localhost:3003
  ```

**2. Build Laravel & Frontend (Terminal 1)**
```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link

npm install
npm run build
```

**3. Jalankan Middleware Node.js (Wajib beroperasi di background)**
- **Terminal 2 (WebSocket):**
  ```bash
  cd middleware/websocket_server && npm install && node index.js
  ```
- **Terminal 3 (MQTT Client):**
  ```bash
  cd middleware/mqtt_client && npm install && node index.js
  ```

---

### Opsi B: Instalasi Cloud / VPS / Production (Docker Compose)
Sangat direkomendasikan untuk _Production_ di Server Cloud (Ubuntu/Debian) karena semua service (Postgres, PHP, Nginx, Node) diisolasi.

**1. Setup Environment**
- Salin `cp .env.example .env` dan sesuaikan `APP_URL` dengan IP Publik atau Domain Anda (misal: `APP_URL=https://iot.perusahaan.com`).
- Konfigurasi WebSockets:
  ```env
  WEBSOCKET_SERVER_URL=https://iot.perusahaan.com:3003
  WEBSOCKET_INTERNAL_URL=http://172.18.0.1:3003
  ```

**2. Build Kontainer**
```bash
docker compose -f docker-compose.dev.yml up -d
```

**3. Instalasi di dalam Kontainer**
Masuk ke dalam kontainer PHP:
```bash
docker compose -f docker-compose.dev.yml exec app bash
```
Lalu jalankan perintah instalasi standar:
```bash
composer install && php artisan key:generate && php artisan migrate --seed && php artisan storage:link
exit
```

---

## 📱 BAGIAN 2: INSTALASI MOBILE APP (`demo-template-iot-mobile`)

Aplikasi mobile dibangun menggunakan **React Native** (CLI). Pastikan mesin Anda (Windows/Mac) sudah terpasang instalasi standar React Native (Node.js, JDK, Android Studio, dan Xcode untuk Mac).

### 1. Persiapan Awal
Buka terminal dan masuk ke direktori proyek mobile Anda:
```bash
cd demo-template-iot-mobile
npm install
```

### 2. Konfigurasi Firebase (Syarat Wajib Push Notification)
Agar notifikasi darurat sirine bisa berbunyi di HP teknisi:
1. **Untuk Android:** Anda WAJIB meletakkan file konfigurasi `google-services.json` (dari Firebase Console) ke dalam folder `android/app/`.
2. **Untuk iOS (Hanya di Mac):** Letakkan file `GoogleService-Info.plist` ke dalam folder `ios/` melalui aplikasi Xcode.

### 3. Build & Jalankan Aplikasi
**Untuk Android (Emulator atau HP USB Debugging):**
```bash
npm run android
```

**Untuk iOS (Hanya bisa di MacOS):**
```bash
cd ios && pod install && cd ..
npm run ios
```

---

## 🔗 BAGIAN 3: ATURAN SINKRONISASI (WEB ↔ MOBILE)

Agar Mobile App bisa saling bertukar data secara *real-time* dengan Web Platform, Anda WAJIB memperhatikan 2 hal berikut:

1. **Satu Jaringan (Khusus Lingkungan Lokal/Laragon)**
   Jika Web Anda diinstal di Laptop (Laragon), pastikan HP yang Anda gunakan untuk mengetes Aplikasi Mobile terhubung ke Wi-Fi yang sama dengan Laptop Anda.
   
2. **Ubah `API_URL` di Proyek Mobile**
   Buka folder proyek Mobile Anda, cari file `src/config/env.ts`. Pastikan nilai `API_URL` mengarah tepat ke Server Web Backend Anda.
   - ❌ Salah (Jangan gunakan ini): `API_URL: 'http://localhost/api'` 
   - ✅ Benar untuk Emulator Android Lokal: `API_URL: 'http://10.0.2.2:8000/api'`
   - ✅ Benar untuk HP Asli via Wi-Fi: `API_URL: 'http://192.168.1.5:8000/api'` (Ganti dengan IP IPv4 laptop Anda)
   - ✅ Benar untuk Server Cloud/Production: `API_URL: 'https://iot.perusahaan.com/api'`

Selesai! Kedua sistem sekarang berjalan independen namun tersinkronisasi secara penuh. 🚀
