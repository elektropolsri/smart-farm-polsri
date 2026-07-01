# PRD Demo Template IoT

---

## 0. Document Info

```
Judul Produk/Fitur   : Demo Template IoT — Starter Kit Monitoring Sensor
Versi Dokumen        : v1.0
Status               : Approved (Post-Implementation)
Owner (PM/Lead)      : Khalil Annbiya
Last Updated         : 2026-06-28
Reviewer/Approver    : -
```

---

## 1. Background / Problem Statement

Saat ini setiap kali ada project baru (Web, Mobile, atau keduanya), tim
harus memulai setup dari nol — mulai dari struktur folder, konfigurasi
dependency, environment setup, hingga boilerplate dasar seperti routing dan
state management. Proses ini memakan waktu rata-rata 7 hari per project
dan berulang tanpa menghasilkan nilai tambah, serta rawan inkonsistensi
antar project karena tidak ada standar yang disepakati bersama.

Tim Web dan Mobile membutuhkan satu template project standar yang bisa
langsung digunakan sebagai titik awal, sehingga energi tim bisa difokuskan
pada fitur bisnis, bukan setup teknis berulang.

**Demo Template IoT** adalah starter kit full-stack (Web + Mobile) untuk
project monitoring sensor IoT. Template ini menyediakan:

- **Web Dashboard** (Laravel 12 + Blade + Tailwind CSS) untuk manajemen
  perangkat, visualisasi data real-time, dan administration.
- **Mobile App** (React Native 0.81 + TypeScript) sebagai companion app
  untuk monitoring sensor dari mana saja.
- **Middleware Layer** (Node.js) untuk integrasi protokol MQTT & Modbus
  serta WebSocket server untuk push data real-time.
- **Infrastructure** (Docker Compose) untuk development environment yang
  reproducible dan konsisten antar developer.

---

## 2. Goals & Non-Goals

```
Goals:
- G1: Menyediakan dashboard web real-time yang menampilkan data sensor
  secara card-by-card, dikelompokkan berdasarkan Area → Node → Device,
  dengan update otomatis via WebSocket tanpa reload halaman.
- G2: Menyediakan mobile app (Android) sebagai companion monitoring
  dengan fitur real-time identik dengan web dashboard.
- G3: Mendukung dua protokol akuisisi data: MQTT (subscribe topic) dan
  Modbus TCP (polling register), sehingga template siap digunakan untuk
  mayoritas project IoT.
- G4: Menyediakan sistem alarm (threshold-based) yang memicu notifikasi
  push ke mobile app via Firebase Cloud Messaging (FCM).
- G5: Menyediakan halaman trending/grafik historis untuk analisis data
  sensor dalam rentang waktu tertentu.
- G6: Seluruh tabel data menggunakan server-side DataTables (Yajra) dengan
  fitur export (Excel, PDF, Print, Copy) yang konsisten.
- G7: Infrastruktur development sepenuhnya containerized via Docker
  Compose sehingga onboarding developer baru < 15 menit.

Non-Goals (sengaja TIDAK dikerjakan di versi ini):
- Tidak mencakup multi-tenant / multi-organization — template ini
  single-tenant (satu instance = satu project).
- Tidak mencakup Area Isolation (membatasi akses user per wilayah)
  — dicatat sebagai future feature untuk versi berikutnya.
- Tidak mencakup iOS build — fokus Android untuk mobile.
- Tidak mencakup OTA firmware update ke perangkat sensor.
- Tidak mencakup data analytics / machine learning pipeline.
- Tidak membangun custom MQTT broker — menggunakan broker eksternal.
```

---

## 3. Target User & Use Cases

```
User Utama:
1. Developer Internal — menggunakan template sebagai starting point
   project IoT baru.
2. Operator Lapangan — memantau kondisi sensor secara real-time dari
   web dashboard atau mobile app.
3. Admin/Manager — mengelola konfigurasi perangkat, alarm rules, dan
   user access.

Use Case 1: Sebagai developer, saya ingin meng-clone repository ini dan
langsung menjalankan `docker compose up` tanpa konfigurasi manual
tambahan, supaya saya bisa mulai develop fitur bisnis dalam < 15 menit.

Use Case 2: Sebagai operator, saya ingin melihat nilai sensor terkini
di dashboard (web/mobile) secara real-time, supaya saya bisa mendeteksi
anomali sesegera mungkin tanpa harus mengecek perangkat secara fisik.

Use Case 3: Sebagai admin, saya ingin mendefinisikan alarm threshold
pada sensor tertentu, supaya sistem otomatis mengirim push notification
ke handphone operator ketika nilai sensor melebihi batas yang ditentukan.

Use Case 4: Sebagai manager, saya ingin melihat grafik tren data sensor
selama periode tertentu (hari ini, 7 hari, 30 hari), supaya saya bisa
menganalisis pola dan membuat keputusan berdasarkan data historis.

Use Case 5: Sebagai admin, saya ingin mengexport data log sensor ke
format Excel/PDF, supaya saya bisa membuat laporan bulanan atau
menyimpan arsip data.

Use Case 6: Sebagai developer, saya ingin menambahkan node sensor baru
(MQTT atau Modbus) hanya melalui halaman web admin tanpa mengubah kode,
supaya konfigurasi perangkat bisa dilakukan secara dinamis.
```

---

## 4. Functional Requirements

### Modul: Dashboard (Real-Time Monitoring)

```
FR-1 [P0] Dashboard menampilkan semua sensor yang terdaftar dalam bentuk
card, dikelompokkan berdasarkan Area → Node → Device (parameter).
  Acceptance Criteria:
  - Setiap card menampilkan nama node dan daftar parameter sensor
    di dalamnya.
  - Card dikelompokkan di bawah header area masing-masing.
  - Node tanpa area ditampilkan di bawah grup "Unassigned Area" di
    posisi paling bawah.

FR-2 [P0] Nilai sensor pada dashboard ter-update secara real-time via
WebSocket tanpa reload halaman.
  Acceptance Criteria:
  - Angka sensor berubah dalam < 2 detik setelah data diterima
    oleh WebSocket server.
  - Baris sensor menampilkan animasi flash hijau saat data baru masuk.
  - Indikator status global (Live/Stale/Disconnected/Waiting)
    menunjukkan kondisi koneksi WebSocket secara akurat.

FR-3 [P1] Dashboard menyediakan fitur pencarian sensor berdasarkan nama
node atau nama device.
  Acceptance Criteria:
  - Pencarian bersifat client-side dan instant (tanpa delay request).
  - Jika tidak ada hasil, ditampilkan pesan "No devices found".

FR-4 [P0] Standalone device (device tanpa node) tetap ditampilkan di
dashboard sebagai card tersendiri.
  Acceptance Criteria:
  - Card standalone diberi label "Standalone" di header.
  - Standalone device tidak bisa di-klik untuk navigasi ke halaman
    detail node.
```

### Modul: Sensor Device Management (Web)

```
FR-5 [P0] Admin dapat melakukan CRUD pada Area (lokasi/wilayah).
  Acceptance Criteria:
  - Create, Edit, Delete area tersedia melalui modal form.
  - Menghapus area otomatis soft-delete semua node dan device
    di dalamnya (cascade soft delete).

FR-6 [P0] Admin dapat melakukan CRUD pada Node (perangkat sensor fisik).
  Acceptance Criteria:
  - Form node mendukung dua tipe protokol: MQTT dan Modbus TCP.
  - Jika tipe MQTT: wajib mengisi topic, opsional filter_key dan
    filter_value.
  - Jika tipe Modbus: wajib mengisi modbus_ip, modbus_port,
    modbus_unit_id, dan modbus_polling_interval.
  - Node terhubung ke satu Area (opsional).

FR-7 [P0] Admin dapat melakukan CRUD pada Device (parameter sensor).
  Acceptance Criteria:
  - Device terhubung ke satu Node (wajib).
  - Form device menyediakan field: name, value_path (JSON path untuk
    extraksi data dari payload MQTT), unit, value_formula (opsional),
    display_decimals (opsional).
  - Untuk node Modbus: tersedia field modbus_register_address,
    modbus_register_type, modbus_data_type, modbus_scale.

FR-8 [P0] Admin dapat melihat detail node beserta semua parameter
sensor di dalamnya melalui halaman show.
  Acceptance Criteria:
  - Halaman show menampilkan informasi node (nama, area, protokol,
    konfigurasi koneksi) dan daftar device/parameter-nya.
```

### Modul: Alarm System

```
FR-9 [P0] Admin dapat mendefinisikan alarm rule untuk setiap device.
  Acceptance Criteria:
  - Alarm rule mendukung threshold bertingkat (multi-level) via
    field JSON "thresholds".
  - Setiap rule memiliki: name, thresholds (array), cooldown_seconds,
    message_template, dan is_enabled toggle.
  - Satu device hanya boleh memiliki satu alarm rule (hasOne relation).

FR-10 [P0] Sistem otomatis mengirim push notification (FCM) ke mobile
app ketika threshold alarm terpenuhi.
  Acceptance Criteria:
  - Notifikasi dikirim ke semua FCM token yang terdaftar.
  - Notifikasi berisi nama device, alarm level, nilai aktual, dan
    pesan dari message_template.
  - Cooldown mencegah spam notifikasi untuk alarm yang sama.

FR-11 [P0] Semua alarm event tercatat di tabel alarm_logs dan dapat
dilihat di halaman Alarm Logs (web) dan AlarmHistoryScreen (mobile).
  Acceptance Criteria:
  - Log mencatat: device_id, alarm_level, value, message, dan
    acknowledged_at.
  - Tabel alarm logs menggunakan server-side DataTables dengan filter.
```

### Modul: Data Logging & History

```
FR-12 [P0] Semua data sensor yang masuk tersimpan di tabel
device_readings sebagai log historis.
  Acceptance Criteria:
  - Setiap reading mencatat: device_id, value, received_at.
  - Data tidak pernah di-overwrite — setiap payload menghasilkan
    baris baru.

FR-13 [P0] Halaman Logs (web) menampilkan data sensor historis dengan
server-side DataTables.
  Acceptance Criteria:
  - Default menampilkan data hari ini jika tidak ada filter.
  - Filter tersedia: device (dropdown), start_date, end_date.
  - Tabel mendukung export ke Excel, PDF, Print, dan Copy.

FR-14 [P1] Halaman Trending (web) menampilkan grafik garis data sensor
berdasarkan waktu.
  Acceptance Criteria:
  - User bisa memilih device dan rentang tanggal.
  - Default menampilkan data hari ini jika tidak ada filter.
  - Grafik menampilkan nama device, unit, dan jumlah total record.
```

### Modul: Connection Monitoring

```
FR-15 [P1] Sistem mencatat event koneksi (connected/disconnected/error)
dari MQTT broker dan WebSocket server ke tabel connection_logs.
  Acceptance Criteria:
  - Log mencatat: service (mqtt/websocket), event, message, metadata
    (JSON).
  - Halaman Connection Logs (web) menggunakan server-side DataTables
    dengan filter service dan rentang tanggal.
```

### Modul: User Management

```
FR-16 [P0] Super Admin dapat mengelola user (CRUD) melalui halaman Users.
  Acceptance Criteria:
  - Form user: name, username, email, password, dan Role.
  - Pilihan Role berupa dropdown dinamis yang mengambil data dari tabel roles (Spatie), bukan hardcoded string.
  - Tabel users menggunakan server-side DataTables.
  - User dapat mengubah profile dan password sendiri (bisa dari web maupun mobile).

FR-16b [P0] Super Admin dapat mengelola Role dan Permission melalui halaman Role Management.
  Acceptance Criteria:
  - Halaman CRUD Role: Super Admin dapat membuat Custom Role dan menentukan kombinasi permission via checkbox.
  - Fitur anti-lockout: Role "Super Admin" bersifat absolut — tidak dapat di-edit permission-nya dan tidak dapat di-hapus dari UI.
  - Role selain Super Admin (termasuk default seperti Engineer, Operator, Viewer, maupun custom role) tetap dapat dikelola secara normal.
```

### Modul: Mobile App

> **Catatan Arsitektur Penting:**
> Aplikasi Mobile didesain **murni sebagai aplikasi Viewer / Monitoring**. Mobile app **tidak** menyediakan antarmuka untuk melakukan input, konfigurasi (Node, Device, Alarm, Area), maupun pengelolaan data master. Akses ubah data (write) pada Mobile hanya dibatasi pada modul **User Management dasar** (Login, Edit Profile, Ubah Password). Seluruh konfigurasi hardware dikelola eksklusif melalui Web Dashboard.

```
FR-17 [P0] Mobile app menampilkan dashboard real-time identik dengan web.
  Acceptance Criteria:
  - Data sensor diambil via API GET /api/devices/latest.
  - Real-time update via Socket.IO (WebSocket) menggunakan event
    "sensor_data".
  - Indikator status global (Live/Stale/Disconnected/Waiting) berfungsi
    sama seperti web.
  - Animasi flash pada baris sensor saat data baru masuk.

FR-18 [P0] Mobile app mendukung autentikasi via Laravel Sanctum.
  Acceptance Criteria:
  - Login, Register, dan Logout berfungsi dengan Sanctum token.
  - Token disimpan terenkripsi via react-native-keychain.
  - Auto-logout saat server mengembalikan 401.

FR-19 [P1] Mobile app menyediakan halaman Logs untuk melihat data
historis sensor.
  Acceptance Criteria:
  - Filter tersedia: device, start_date, end_date, period.
  - Pagination menggunakan server-side cursor/offset.
  - Mendukung export data.

FR-20 [P1] Mobile app menyediakan halaman Trending untuk melihat grafik
historis sensor.
  Acceptance Criteria:
  - User bisa memilih device dan rentang tanggal.
  - Grafik interaktif (zoom, pan).

FR-21 [P1] Mobile app menyediakan halaman Alarm History untuk melihat
riwayat alarm.
  Acceptance Criteria:
  - Menampilkan daftar alarm logs dari API.
  - Badge notifikasi di tombol bell jika ada alarm aktif.

FR-22 [P0] Mobile app mendukung push notification via FCM.
  Acceptance Criteria:
  - Token FCM didaftarkan ke server saat login.
  - Token FCM dihapus dari server saat logout.
  - Notifikasi alarm muncul di notification tray.
  - Mendukung alarm real-time toast via WebSocket (event: alarm_triggered).

FR-23 [P1] Mobile app memiliki sistem Feature Flags & Environment Config.
  Acceptance Criteria:
  - Mendukung environment config (dev/prod toggle) pada env.ts.
  - Menyediakan sistem utilitas responsif (scale, verticalScale, moderateScale).
  - Feature Flags (features.ts) untuk mengontrol: Registrasi, Onboarding Carousel, Forgot Password, Delete Account, dan Push Notifications.
  - Tab bar mendukung animasi interaktif (mis. icon refresh berputar saat loading).
  - Menggunakan reusable komponen PaginatedList dengan infinite scroll, skeleton loading, dan empty state.
  - Halaman Logs mendukung export data ke format CSV.
```

### Modul: Data Ingestion (Middleware)

```
FR-24 [P0] MQTT Client (Node.js) subscribe ke topic-topic yang
dikonfigurasi secara dinamis dari database.
  Acceptance Criteria:
  - Daftar topic diambil dari API GET /api/mqtt-subscriptions.
  - Mendukung komputasi matematika via `value_formula` (dengan library `mathjs`).
  - DB Log Throttling: log ke database hanya dilakukan setiap interval tertentu (config: DB_LOG_INTERVAL_SECONDS) untuk mencegah spam di device_readings.
  - Evaluasi Alarm Smart Cooldown: mendukung eskalasi bypass dan bypass safe-state.
  - Data sensor di-broadcast ke WebSocket server untuk real-time update.

FR-25 [P1] Modbus Client (Node.js) melakukan polling register dari
perangkat Modbus TCP yang dikonfigurasi di database.
  Acceptance Criteria:
  - Konfigurasi Modbus diambil dari API GET /api/modbus-subscriptions.
  - Polling interval sesuai konfigurasi per-node.
  - Tersedia Modbus Simulator (`simulator.js`) bawaan untuk keperluan testing tanpa hardware.

FR-26 [P0] WebSocket Server (Node.js) menyediakan koneksi Socket.IO
untuk push real-time ke web dashboard dan mobile app.
  Acceptance Criteria:
  - Event "sensor_data" di-broadcast ke semua connected clients.
  - Mendukung latest data cache: otomatis mengirim data sensor terakhir ke client yang baru terkoneksi.
  - Mendukung endpoint health check (`/health`) untuk monitoring server.
  - Mendukung Hot Reload mechanism (`trigger_reload` API -> broadcast `reload_subscriptions`).
```

---

## 5. Non-Functional Requirements

```
NFR-1 [P0]: Seluruh environment development berjalan di Docker Compose
dan bisa di-setup dalam < 15 menit oleh developer baru.

NFR-2 [P0]: Dashboard web tetap responsif (tidak lag) dengan hingga
50 sensor parameter terdaftar secara bersamaan.

NFR-3 [P0]: Data sensor yang masuk melalui MQTT/Modbus tidak boleh
hilang — setiap payload menghasilkan record baru di database.

NFR-4 [P1]: Seluruh tabel data menggunakan server-side processing
(Yajra DataTables) untuk menangani dataset besar tanpa loading
semua data ke browser.

NFR-5 [P1]: Layout web dashboard responsif — berfungsi baik di
desktop (1920px), tablet (768px), dan mobile browser (375px).

NFR-6 [P1]: Autentikasi web menggunakan session-based auth (Laravel
Breeze), sedangkan API mobile menggunakan token-based auth
(Laravel Sanctum).

NFR-7 [P2]: Soft delete diterapkan pada entity utama (Area, Node,
Device, AlarmRule) sehingga data historis tetap terjaga meskipun
entity dihapus.

NFR-8 [P0]: Web dashboard mendukung dark mode yang mengikuti
preferensi sistem.
```

---

## 6. Data / Payload Reference

### Entity Relationship

```
Area (1) ──→ (N) Node (1) ──→ (N) Device (1) ──→ (N) DeviceReading
                                      │
                                      ├──→ (1) AlarmRule
                                      └──→ (N) AlarmLog

User (1) ──→ (N) FcmToken

ConnectionLog (standalone — tidak berelasi)
```

### Database Schema Overview

```
areas
├── id, name, deleted_at, timestamps

nodes
├── id, area_id (FK nullable), name, protocol_type (mqtt/modbus),
│   mqtt_topic, filter_key, filter_value,
│   modbus_ip, modbus_port, modbus_unit_id, modbus_polling_interval,
│   is_active, deleted_at, timestamps

devices
├── id, node_id (FK nullable), name, value_path, unit,
│   value_formula, display_decimals,
│   modbus_register_address, modbus_register_type,
│   modbus_data_type, modbus_scale,
│   is_active, deleted_at, timestamps

device_readings
├── id, device_id (FK), value (decimal), received_at (datetime),
│   timestamps

alarm_rules
├── id, device_id (FK), name, thresholds (JSON array),
│   cooldown_seconds, message_template, is_enabled, deleted_at,
│   timestamps

alarm_logs
├── id, device_id (FK), alarm_level, value (decimal), message,
│   acknowledged_at, timestamps

connection_logs
├── id, service, event, message, metadata (JSON), timestamps

users
├── id, name, username, email, password, role, timestamps

fcm_tokens
├── id, user_id (FK), token, timestamps
```

### MQTT Payload (Input dari Sensor)

```
Sumber: MQTT broker, topic dikonfigurasi per-node di database

Contoh payload standar:
{
  "temperature": 28.5,
  "humidity": 65.2,
  "timestamp": "2026-06-28T10:15:00+07:00"
}

Catatan:
- Struktur payload bervariasi per perangkat. Field yang diambil
  ditentukan oleh "value_path" pada tabel devices.
- Contoh value_path: "temperature", "data.sensors[0].value"
- Jika node menggunakan filter_key/filter_value, hanya payload yang
  cocok dengan filter yang diproses.
```

### WebSocket Event: sensor_data

```
Event Name: "sensor_data"
Direction: Server → Client (broadcast)

{
  "nodeId": 1,
  "nodeName": "Level Sensor 1",
  "deviceId": 3,
  "deviceName": "water_level",
  "value": 45.2,
  "unit": "cm",
  "receivedAt": "2026-06-28T10:15:00.000Z",
  "alarmLevel": "WARNING",       // null jika tidak ada alarm
  "alarmColor": "#f59e0b",       // null jika tidak ada alarm
  "isFallback": false,           // true jika alarm rule sudah dihapus
  "displayDecimals": 2           // null jika tidak dikonfigurasi
}
```

### API Endpoints (Mobile & Middleware)

```
=== Auth (Public) ===
POST   /api/auth/register          Register user baru
POST   /api/auth/login             Login, return Sanctum token

=== Auth (Sanctum Protected) ===
GET    /api/auth/user              Get current authenticated user
POST   /api/auth/logout            Logout, revoke token

=== Member Profile (Sanctum Protected) ===
PUT    /api/member/profile         Update profile (JSON)
PUT    /api/member/password        Update password

=== Device Data (Sanctum Protected) ===
GET    /api/devices/latest         Semua device + latest reading,
                                   grouped by node

=== Logs (Sanctum Protected) ===
GET    /api/logs                   Data sensor historis (paginated)
GET    /api/logs/devices           Daftar device untuk filter
GET    /api/logs/export            Export data log

=== Trending (Sanctum Protected) ===
GET    /api/trending               Data trending untuk grafik

=== Alarm (Sanctum Protected) ===
GET    /api/alarm-rules            Daftar alarm rules
GET    /api/alarm-logs             Daftar alarm logs

=== FCM (Sanctum Protected) ===
POST   /api/fcm-token              Register FCM token
DELETE /api/fcm-token              Remove FCM token

=== Internal (API Key Protected) ===
GET    /api/mqtt-subscriptions     Daftar topic MQTT untuk subscribe
GET    /api/modbus-subscriptions   Daftar konfigurasi Modbus polling
POST   /api/device-readings        Simpan data sensor baru
GET    /api/alarm-rules-internal   Alarm rules untuk evaluasi
POST   /api/alarm-logs             Simpan alarm log baru
POST   /api/connection-logs        Simpan connection log
```

---

## 7. Assumptions & Constraints

```
Assumptions:
- MQTT broker sudah tersedia dan dapat diakses dari server (public
  atau private). Template tidak menyediakan MQTT broker sendiri.
- Perangkat sensor mengirim data dalam format JSON via MQTT atau
  bisa diakses via Modbus TCP.
- Firebase project sudah dikonfigurasi dan service-account.json
  tersedia untuk push notification.
- Developer sudah memiliki Docker dan Docker Compose terinstall
  di mesin development.
- Koneksi internet tersedia untuk akses MQTT broker eksternal dan
  Firebase.
- Kontrak API yang mengikat antara Web/Middleware dan Mobile terdokumentasi ketat di `INTEGRATION_SOP.md` dan aturan pengembangan ditaati sesuai `rules.md`.

Constraints:
- Database menggunakan PostgreSQL — tidak support database lain
  tanpa modifikasi migration.
- Mobile app saat ini hanya di-build untuk Android — iOS memerlukan
  konfigurasi tambahan.
- WebSocket server dan MQTT client berjalan sebagai proses Node.js
  terpisah (di luar Docker Compose default) — harus dijalankan
  manual atau ditambahkan ke docker-compose.
- Template menggunakan Laravel 12 yang memerlukan PHP >= 8.2.
- Tidak ada rate limiting khusus untuk API endpoint — perlu
  ditambahkan untuk deployment production.
```

---

## 8. Open Questions

```
- [ ] Apakah perlu mendukung protokol tambahan selain MQTT dan Modbus
      (misalnya LoRaWAN, HTTP webhook)?
- [ ] Apakah data retention policy diperlukan? (auto-delete
      device_readings yang lebih dari X hari)
- [ ] Apakah perlu multi-tenant support di versi berikutnya?
- [ ] Apakah iOS build perlu dimasukkan ke roadmap?
- [ ] Apakah perlu dashboard TV mode (fullscreen, auto-rotate antar
      area, tanpa interaksi)?
- [ ] Area Isolation — membatasi akses data sensor per Area/wilayah
      per user. Dibutuhkan jika ada klien yang ingin memisahkan
      akses antar lokasi (misal: Pabrik A vs Pabrik B).
      → Status: Dicatat sebagai future feature, belum diimplementasikan.
- [x] Apakah RBAC (Role-Based Access Control) diperlukan?
      → Resolved: Ya. Menggunakan spatie/laravel-permission.
      Permissions di-hardcode di seeder oleh developer.
      Roles bersifat dinamis — Super Admin bisa membuat custom role
      dan mengassign permissions dari UI web dashboard.
      Detail implementasi: lihat rbac_implementation_plan.md.
- [x] Apakah server-side DataTables diperlukan untuk semua tabel?
      → Resolved: Ya, semua 8 halaman tabel sudah menggunakan
      Yajra DataTables.
- [x] Apakah export data (Excel, PDF, Print, Copy) diperlukan?
      → Resolved: Ya, tersedia di semua halaman tabel.
```

---

## 9. Glossary

```
Area              : Wilayah geografis atau lokasi fisik tempat sensor
                    dikelompokkan (misal: Gedung A, Lantai 2).
Node              : Perangkat sensor fisik (hardware) yang terhubung
                    ke jaringan. Satu node bisa memiliki banyak
                    parameter (devices).
Device/Parameter  : Satu titik pengukuran spesifik pada sebuah node
                    (misal: suhu, kelembaban, ketinggian air).
DeviceReading     : Satu data point yang direkam dari sensor pada
                    waktu tertentu.
AlarmRule         : Konfigurasi threshold yang menentukan kapan
                    alarm dipicu untuk sebuah device.
AlarmLog          : Catatan historis setiap kali alarm terpicu.
ConnectionLog     : Catatan event koneksi (connect/disconnect/error)
                    dari service MQTT atau WebSocket.
MQTT              : Message Queuing Telemetry Transport — protokol
                    messaging ringan untuk komunikasi IoT.
Modbus TCP        : Protokol komunikasi industrial untuk membaca
                    register dari perangkat PLR/RTU.
WebSocket         : Protokol komunikasi full-duplex untuk push
                    data real-time dari server ke client.
FCM               : Firebase Cloud Messaging — layanan push
                    notification dari Google.
Sanctum           : Laravel package untuk token-based API
                    authentication.
Yajra DataTables  : Laravel package untuk server-side processing
                    jQuery DataTables.
value_path        : JSON path yang digunakan untuk mengekstrak nilai
                    sensor dari payload MQTT (misal: "temperature",
                    "data.sensors[0].value").
filter_key/value  : Mekanisme filtering payload MQTT — hanya
                    memproses payload yang mengandung key tertentu
                    dengan value tertentu.
Soft Delete       : Penghapusan logis — data ditandai "deleted" tapi
                    tidak benar-benar dihapus dari database.
Standalone Device : Device yang tidak terhubung ke node manapun
                    (node_id = null).
Middleware        : Layer Node.js yang menjembatani sensor/perangkat
                    dengan backend Laravel (mqtt_client,
                    modbus_client, websocket_server).
```

---

## 10. Tech Stack Summary

```
=== Backend (Web) ===
- PHP 8.2+ / Laravel 12
- PostgreSQL 15
- Laravel Breeze (session auth untuk web)
- Laravel Sanctum (token auth untuk API mobile)
- Yajra DataTables (server-side table processing)
- Maatwebsite Excel (export Excel)
- Firebase Admin SDK (push notification)
- Tailwind CSS + Alpine.js (frontend)

=== Mobile App ===
- React Native 0.81 (Android)
- TypeScript 5.x
- Zustand 5.x (state management)
- React Navigation 7.x
- TanStack React Query (server state)
- Socket.IO Client (real-time)
- react-native-keychain (secure token storage)

=== Middleware (Node.js) ===
- mqtt_client   — Subscribe MQTT, parse payload, store readings,
                   evaluate alarms, broadcast via WebSocket.
- modbus_client — Poll Modbus TCP registers, store readings,
                   broadcast via WebSocket.
- websocket_server — Socket.IO server untuk push real-time.

=== Infrastructure ===
- Docker Compose (App, Nginx, PostgreSQL, PgAdmin)
- Nginx 1.27 (reverse proxy)
- GitHub Actions (CI/CD untuk mobile APK build)
```
