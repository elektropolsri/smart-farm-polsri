# Rainlytics Mobile React Native - Integration Guide

Dokumen ini berisi panduan, struktur API, serta catatan penting (Do's and Don'ts) untuk mengintegrasikan Backend (Laravel + Node.js MQTT Bridge) dengan aplikasi Mobile (React Native).

## 1. Arsitektur Data (Node & Sensors)
Sistem sekarang menggunakan arsitektur **Area -> Node -> Sensor**. Data tidak lagi berupa list sensor yang flat. Setiap *Node* (Hardware fisik) bisa memiliki banyak *Sensors* (titik pembacaan data).

---

## 2. API Endpoints Utama

Semua request wajib menggunakan header `Authorization: Bearer <Sanctum_Token>`, kecuali endpoint auth/login.

### GET `/api/devices/latest`
**Tujuan:** Mendapatkan semua data sensor beserta nilai (value) terbaru yang ada di database. Gunakan ini saat *initial load* halaman Dashboard.
**Response Format:** Data sudah dikelompokkan berdasarkan Node The response is completely built for UI mapping.

```json
{
  "success": true,
  "data": [
    {
      "node_name": "Rain Station Node 1",
      "area_name": "Main Location",
      "devices": [
        {
          "id": 1,
          "name": "Rain Station 1 Rate",
          "type": "rainfall",
          "unit": "mm/min",
          "latest_reading": {
            "value": 2.02,
            "received_at": "2026-04-15T15:24:00.000000Z"
          }
        }
      ]
    }
  ]
}
```

### GET `/api/logs`
**Tujuan:** Mendapatkan histori data tabel.
**Params:** `device_id` (wajib), `start_date` (opsional), `end_date` (opsional)

### GET `/api/trending`
**Tujuan:** Mendapatkan data downsampled khusus untuk Charting. Backend sudah mengatur kepadatan data agar HP tidak lag.
**Params:** `device_id` (wajib), `period` (`today`, `week`, `month`)
**Visualisasi:** Data berbentuk array untuk label (sumbu x) dan line data (sumbu y). Siap disuapkan langsung ke `react-native-chart-kit` atau `react-native-gifted-charts`.

---

## 3. Real-Time Integration (WebSocket)

Untuk mendapatkan perubahan angka secara live tanpa refresh halaman, sambungkan aplikasi ke server Node.js Socket.IO.

- **Library:** Wajib gunakan `socket.io-client` versi 4.x.
- **Event Name:** `sensor_data`

**Payload dari Socket:**
```json
{
  "nodeId": 2,
  "nodeName": "Rain Station Node 1",
  "deviceId": 1,
  "deviceName": "Rain Station 1 Rate",
  "value": 3.45,
  "unit": "mm/min",
  "type": "rainfall",
  "receivedAt": "2026-04-15T15:28:00.231Z"
}
```

---

## 4. Do's and Don'ts di React Native

### ✅ DO's (Yang Harus Dilakukan)
1. **Map Sesuai Data Backend:** Map data dashboard berdasakan kelompok `node_name` yang dikirim dari API `/devices/latest`, buat UI dalam bentuk satu *Card* besar berisi list-list *row* sensor. Ini konsisten dengan Web dan menghemat space.
2. **Gunakan State Management untuk Realtime:** Simpan data initial load di React State (atau Zustand/Redux). Ketika mendapat data dari event `socket.on('sensor_data')`, cukup manipulasi array state tersebut berdasarkan `deviceId`. React akan re-render hanya untuk nilai yang berubah.
3. **Clean Up Sockets:** Wajib letakkan perintah `socket.disconnect()` pada *cleanup function* di dalam `useEffect()`. Jika tidak dilakukan, socket akan terus bertambah setiap kali user memindahkan screen, menyebabkan memory leak di HP user.
4. **Validasi Nullable:** Pada endpoint `/devices/latest`, pengecekan objek pembacaan data `latest_reading` wajib di-handle bilai *null* (contoh: device baru dibuat dan belum mengirim MQTT). Render fallback text *"Waiting for data..."*.
5. **Debounce Query Params:** Jika Anda menambahkan search box untuk Log, gunakan *debounce* (misal: lodash) untuk mengurangi bombardir request ke backend API.

### ❌ DON'Ts (Yang Jangan Dilakukan)
1. **Dilarang Long-Polling setInterval:** Anda **TIDAK PERLU** lagi menembak API secara berulang setiap beberapa detik untuk mendapat data realtime. Pengecekan data realtime murni diserahkan sepenuhnya ke instansi event Socket.IO.
2. **Dilarang Olah Data Chart Mentah:** Jangan pernah menarik data API Logs biasa dan merakit array Chart-nya sendiri di sisi React Native. Ribuan row data JSON akan menghancurkan Memory Usage App Anda. Selalu tembak API `/api/trending` karena datanya sudah di-*downsampled* cantik dari Backend.
3. **Mengabaikan UI Stale:** Hindari UI yang membingungkan sebutan apakah itu Offline, Waiting, Atau Live. Buat UI simple untuk menyatakan data itu *"Live"* jika gap waktu dengan `receivedAt` kurang dari 5 menit, dan ubah status jadi *"Stale"* bila lebih dari 5 menit.
