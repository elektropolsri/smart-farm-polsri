# Hybrid IoT Architecture Plan: MQTT & Modbus TCP Integration

## 1. Latar Belakang & Tujuan
Sistem saat ini didesain secara monolitik untuk protokol **MQTT**, menggunakan mekanisme _publish/subscribe_ dengan pemetaan berbasis _JSON Path_ dan _Topic_. 
Tujuan dari rancangan ini adalah mengevolusi platform menjadi **Multi-Protocol IoT Gateway** yang mendukung perangkat industri standar berbasis **Modbus TCP** secara dinamis melalui satu kesatuan Web Dashboard.

---

## 2. Perubahan Skema Database (Laravel)

Sistem database perlu direstrukturisasi untuk menyimpan parameter spesifik milik Modbus TCP tanpa merusak fitur MQTT yang sudah ada.

### A. Tabel `nodes` (Sensor Device / Mesin)
Tabel ini bertindak sebagai representasi koneksi ke sumber data (Broker MQTT atau Server PLC).

**Kolom Baru yang Ditambahkan:**
- `protocol_type` (Enum/String) -> Default: `'MQTT'`. Pilihan: `'MQTT'`, `'MODBUS_TCP'`.
- `modbus_ip` (String, nullable) -> Contoh: `'192.168.1.100'`.
- `modbus_port` (Integer, nullable) -> Contoh: `502`.
- `modbus_unit_id` (Integer, nullable) -> Contoh: `1` (Slave ID).
- `modbus_polling_interval` (Integer, nullable) -> Contoh: `3000` (dalam milidetik).

**Kolom Eksisting yang Terdampak:**
- `mqtt_topic`, `filter_key`, `filter_value` -> Diubah menjadi `nullable` (karena jika node menggunakan Modbus, field ini akan kosong).

### B. Tabel `devices` (Sensor Parameters / Register)
Tabel ini merepresentasikan titik ukur (contoh: FlowRate, Temperature).

**Kolom Baru yang Ditambahkan:**
- `modbus_register_address` (Integer, nullable) -> Contoh: `0` atau `40001`.
- `modbus_register_type` (Enum/String, nullable) -> Pilihan: `'HOLDING_REGISTER'`, `'INPUT_REGISTER'`.
- `modbus_data_type` (Enum/String, nullable) -> Pilihan: `'INT16'`, `'FLOAT32'`, dll.
- `modbus_scale` (Float, nullable) -> Contoh: `0.1` (Multiplier untuk mengubah raw integer menjadi desimal).

**Kolom Eksisting yang Terdampak:**
- `value_path` -> Diubah menjadi `nullable`.

---

## 3. Perubahan UI/UX Web Dashboard (Sensor Inventory)

Halaman **Create/Edit Sensor** di Laravel harus beradaptasi berdasarkan protokol yang dipilih pengguna.

### Form Node (Sensor Device)
1. **Protocol Dropdown:** Tambahkan pilihan "MQTT" atau "Modbus TCP".
2. **Conditional Logic (JavaScript/Alpine.js):**
   - **Jika MQTT dipilih:** Tampilkan input `Topic`, `Filter Key`, `Filter Value`. Sembunyikan form Modbus.
   - **Jika Modbus TCP dipilih:** Tampilkan input `IP Address`, `Port`, `Unit ID`, dan `Polling Interval`. Sembunyikan form MQTT.

### Form Device (Parameter)
1. **Conditional Logic (berdasarkan Node yang dipilih):**
   - **Jika Node MQTT:** Tampilkan input `JSON Value Path` (misal: `payload.temperature`).
   - **Jika Node Modbus:** Tampilkan input `Register Address` (misal: `0`), `Register Type`, dan `Scale/Multiplier` (misal: `0.1`).

---

## 4. Evolusi Middleware Node.js (Universal IoT Gateway)

Alih-alih menjalankan dua script terpisah (`mqtt_client` dan `modbus_client`), keduanya akan dilebur menjadi satu **Universal Gateway** (misal: `middleware/iot_gateway/index.js`).

### Alur Kerja Universal Gateway:
1. **Fetch Configuration:** Saat *startup*, Gateway akan memanggil API Laravel (misal: `/api/gateway/config`) untuk mengambil SEMUA konfigurasi Node dan Device (baik MQTT maupun Modbus).
2. **Setup MQTT Clients:** Gateway akan membuka koneksi ke Broker MQTT dan melakukan `subscribe` ke semua topic dari Node bertipe `MQTT`.
3. **Setup Modbus Clients:** Gateway akan membuat `setInterval` loop untuk setiap Node bertipe `MODBUS_TCP`. Gateway akan melakukan koneksi TCP ke IP masing-masing dan melakukan *polling* register sesuai interval.
4. **Data Normalization:** Data dari MQTT (setelah di-parse dari JSON Path) dan dari Modbus (setelah dikali `scale`) akan masuk ke fungsi parser yang sama.
5. **Alarm & Routing:** Data yang sudah dinormalisasi akan dievaluasi alarmnya, dikirim ke WebSocket (untuk real-time dashboard), dan disimpan ke Database (Throttled).

---

## 5. Flow Diagram Komunikasi Data

```mermaid
graph TD
    subgraph Mesin Pabrik
    A[Mesin A] -- MQTT --> B((MQTT Broker))
    C[Mesin B / PLC] -- Modbus TCP --> D(Modbus Server/Slave)
    end

    subgraph Node.js Universal Gateway
    B -- Subscribe --> E[MQTT Adapter]
    D -- Polling 3s --> F[Modbus Adapter]
    E --> G{Data Normalizer}
    F --> G
    G --> H[Alarm Evaluator]
    end

    subgraph Laravel Backend
    H -- Throttled API --> I[(Database PostgreSQL/MySQL)]
    end

    subgraph Clients
    H -- Socket.IO --> J[Web Dashboard]
    H -- Socket.IO --> K[Mobile App React Native]
    end
```

## 6. Tahapan Eksekusi (Roadmap)

- [x] **Fase 1: Database Migration.** Buat file migrasi Laravel untuk menambahkan kolom-kolom Modbus pada tabel `nodes` dan `devices`.
- [x] **Fase 2: Backend API.** Modifikasi `DeviceController` & `NodeController` untuk memvalidasi dan menyimpan struktur data Modbus.
- [x] **Fase 3: Dashboard UI.** Tulis ulang form Inventory menggunakan Alpine.js / Blade untuk mengakomodasi tampilan dinamis (Conditional Forms).
- [ ] **Fase 4: Universal Gateway.** Gabungkan script MQTT dan Modbus menjadi satu middleware terpadu.
- [ ] **Fase 5: End-to-End Testing.** Lakukan uji coba koneksi menggunakan MQTT Box dan Modbus Simulator (`simulator.js`).

---

## 7. Panduan Simulasi & Testing (Tanpa Hardware)

Untuk melakukan testing tanpa ketersediaan sensor asli (dan di environment lokal seperti Linux), Anda bisa memanfaatkan **Virtual Modbus Server** yang sudah disediakan di dalam *codebase*.

### Langkah 1: Jalankan Modbus Server Simulator
Simulator ini akan menjalankan *Virtual PLC* di port lokal `8502` dengan `Unit ID: 1`. Buka terminal baru dan eksekusi:
```bash
cd middleware/modbus_client
npm install
node simulator.js
```
*Data yang di-*generate* secara dinamis:*
- **Register 0**: Flow Rate (Data type `INT16`, disimpan dengan dikali 10, sehingga nantinya butuh scale factor `0.1`).
- **Register 1**: Totalizer (Data type `INT16`, membutuhkan scale factor `1`).

### Langkah 2: Jalankan Modbus Client (Gateway)
Karena Fase 4 belum diselesaikan (belum di-*merge*), jalankan *client* Modbus secara *standalone* di terminal yang baru:
```bash
cd middleware/modbus_client
node index.js
```

### Langkah 3: Setup Konfigurasi di Web Dashboard
Masuk ke Web Dashboard Laravel dan tambahkan konfigurasi ini agar Gateway tahu kemana harus membaca data:

**1. Create Node (Sensor Device):**
- **Name:** Mesin Simulasi
- **Protocol:** `Modbus TCP`
- **IP Address:** `127.0.0.1`
- **Port:** `8502`
- **Unit ID:** `1`
- **Polling Interval:** `1000` (ms)

**2. Create Devices (Sensor Parameters):**
- **Sensor Flow Rate:**
  - **Register Address:** `0`
  - **Register Type:** `Holding Register`
  - **Data Type:** `INT16`
  - **Scale Factor:** `0.1`
- **Sensor Totalizer:**
  - **Register Address:** `1`
  - **Register Type:** `Holding Register`
  - **Data Type:** `INT16`
  - **Scale Factor:** `1`

Begitu disimpan, Modbus Client akan langsung melakukan *polling* ke Simulator dan meneruskan datanya via WebSocket agar tampil secara *real-time* di Dashboard.
