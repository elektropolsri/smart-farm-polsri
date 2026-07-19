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

Firebase menghasilkan **2 file kunci** yang masing-masing digunakan di tempat yang berbeda:

| File                     | Untuk Siapa                 | Fungsi                                                    |
| ------------------------ | --------------------------- | --------------------------------------------------------- |
| `service-account.json`   | **Laravel Backend (VPS)**   | Agar server bisa **mengirim** push notification ke HP     |
| `google-services.json`   | **Mobile App (Android)**    | Agar aplikasi HP bisa **menerima** push notification      |

#### Langkah A: Membuat Proyek Firebase dan Mendapatkan Kedua File

1. Buka [Firebase Console](https://console.firebase.google.com/) dan login menggunakan akun Google.
2. Klik **"Create a project"** → Beri nama (misal: `IoT Dashboard`) → Ikuti wizard sampai selesai.
3. Di dashboard proyek, klik ikon **Android** (⊕ Add app) untuk mendaftarkan aplikasi Android Anda.
    - **Android package name:** Isi sesuai `applicationId` di `android/app/build.gradle` (misal: `com.demo_template_iot_mobile`).
    - Klik **Register app**.
    - **Download `google-services.json`** yang muncul, lalu klik **Continue** hingga selesai.
4. Masih di Firebase Console, navigasi ke **Project Settings** (ikon roda gigi di kiri atas) → Tab **"Service accounts"**.
    - Klik tombol **"Generate new private key"** → **"Generate key"**.
    - File `service-account.json` (atau nama serupa) akan otomatis ter-download.

#### Langkah B: Menaruh `service-account.json` di Server Laravel (VPS)

File ini adalah "Kartu Izin Resmi" agar server Laravel Anda diizinkan oleh Google untuk mengirim notifikasi ke perangkat HP manapun yang terdaftar.

1. Upload file tersebut ke VPS Anda dan letakkan di lokasi berikut:
    ```
    /var/www/demo-template-iot/storage/app/firebase/service-account.json
    ```
2. Pastikan file `.env` di VPS Anda sudah berisi path yang benar:
    ```env
    FIREBASE_CREDENTIALS=storage/app/firebase/service-account.json
    ```
3. ⚠️ **PENTING:** Jangan pernah meng-commit file ini ke Git! Pastikan path `storage/app/firebase/` sudah masuk ke `.gitignore`.

#### Langkah C: Menaruh `google-services.json` untuk Mobile App

File ini adalah "Kartu Identitas Aplikasi" agar Google mengenali aplikasi HP Anda sebagai penerima notifikasi yang sah.

**Untuk Development Lokal (Build di komputer sendiri):**

- Letakkan file `google-services.json` ke dalam folder:
    ```
    demo-template-iot-mobile/android/app/google-services.json
    ```

**Untuk Build via GitHub Actions (CI/CD):**
Karena file `google-services.json` tidak boleh di-commit ke Git (mengandung API Key), maka di GitHub Workflow Anda menggunakan **GitHub Secrets**:

1. Buka repositori **`demo-template-iot-mobile`** di GitHub.
2. Navigasi ke **Settings** → **Secrets and variables** → **Actions** → **New repository secret**.
3. Buat secret baru:
    - **Name:** `GOOGLE_SERVICES_JSON`
    - **Value:** Salin-tempel **SELURUH ISI** file `google-services.json` (bukan path-nya, melainkan isi JSON-nya).
4. Workflow `build-android.yml` akan otomatis membaca secret ini dan meng-inject-nya ke `android/app/google-services.json` saat proses build berjalan.

**Untuk iOS (Hanya di Mac):**

- Letakkan file `GoogleService-Info.plist` (download terpisah dari Firebase Console untuk iOS app) ke dalam folder `ios/` melalui aplikasi Xcode.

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

Agar Mobile App bisa saling bertukar data secara _real-time_ dengan Web Platform, Anda WAJIB memperhatikan 2 hal berikut:

1. **Satu Jaringan (Khusus Lingkungan Lokal/Laragon)**
   Jika Web Anda diinstal di Laptop (Laragon), pastikan HP yang Anda gunakan untuk mengetes Aplikasi Mobile terhubung ke Wi-Fi yang sama dengan Laptop Anda.

2. **Ubah `API_URL` di Proyek Mobile**
   Buka folder proyek Mobile Anda, cari file `src/config/env.ts`. Pastikan nilai `API_URL` mengarah tepat ke Server Web Backend Anda.
    - ❌ Salah (Jangan gunakan ini): `API_URL: 'http://localhost/api'`
    - ✅ Benar untuk Emulator Android Lokal: `API_URL: 'http://10.0.2.2:8000/api'`
    - ✅ Benar untuk HP Asli via Wi-Fi: `API_URL: 'http://192.168.1.5:8000/api'` (Ganti dengan IP IPv4 laptop Anda)
    - ✅ Benar untuk Server Cloud/Production: `API_URL: 'https://iot.perusahaan.com/api'`

Selesai! Kedua sistem sekarang berjalan independen namun tersinkronisasi secara penuh. 🚀
