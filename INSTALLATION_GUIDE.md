# Panduan Instalasi Lokal (Demo Template IoT)

Proyek ini membutuhkan ekosistem campuran antara **PHP (Laravel)** sebagai _core backend_ dan **Node.js** sebagai jembatan _middleware_ (WebSocket & MQTT). Berikut adalah panduan instalasi di lokal menggunakan **Docker Compose** (Rekomendasi) maupun **Laragon/XAMPP**.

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

Jalankan perintah berikut di terminal (berada di root proyek):

```bash
docker compose -f docker-compose.dev.yml up -d
```

Tunggu hingga kontainer `app` (PHP-FPM), `nginx`, `postgres`, dsb. berjalan sukses.

### 3. Setup Backend Laravel

Masuk ke dalam kontainer `app`:

```bash
docker compose -f docker-compose.dev.yml exec app bash
```

Di dalam kontainer, jalankan:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

_(Ketik `exit` untuk keluar dari kontainer jika sudah selesai)_

### 4. Setup Node.js (Frontend & Middleware)

Buka terminal baru di _host_ mesin Anda (Pastikan Node.js v18/v20+ terinstal).
**A. Frontend (Vite):**

```bash
npm install
npm run build   # atau npm run dev untuk live reload
```

**B. Middleware (WebSocket & MQTT):**
Buka 2 tab terminal baru untuk masing-masing _service_:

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
