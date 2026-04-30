import fs from "fs";
import mqtt from "mqtt";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" }); // Memuat konfigurasi dari .env di root

// --- Konfigurasi MQTT ---
const mqttHost = process.env.MQTT_HOST || "public.grootech.id";
const mqttPort = process.env.MQTT_PORT || "1883";
const mqttOptions = {
    clientId: `simulator_${Math.random().toString(16).slice(3)}`,
    username: process.env.MQTT_USERNAME,
    password: process.env.MQTT_PASSWORD,
    clean: true,
};

const connectUrl = `mqtt://${mqttHost}:${mqttPort}`;
console.log(`Menghubungkan ke MQTT Broker di ${connectUrl}...`);
const mqttClient = mqtt.connect(connectUrl, mqttOptions);

mqttClient.on("connect", () => {
    console.log("✅ Terhubung ke MQTT Broker!");
});

mqttClient.on("error", (err) => {
    console.error("❌ Gagal terhubung ke MQTT Broker:", err.message);
});
// ------------------------

// State untuk menyimpan nilai simulasi agar lebih realistis dan tidak loncat-loncat
const state = {};

// Inisialisasi state awal
for (let i = 1; i <= 14; i++) {
    state[`CIP${i}`] = {
        totalizer: Math.random() * 4000 + 1000,
        isRunning: true, // Mayoritas menyala
        baseFlowRate: Math.random() * 10 + 30, // Target flow normal (30 - 40 L/min)
        currentFlowRate: 0,
        ticksSinceChange: 0,
        isAbnormal: false, // Untuk testing alarm
        phase: Math.random() * Math.PI * 2, // Posisi awal gelombang sinus (0 - 2 PI)
        pulseSpeed: Math.random() * 0.5 + 0.5, // Kecepatan denyut pompa (Sine frequency)
        pulseAmplitude: Math.random() * 1.5 + 1.0 // Kekuatan denyutan pompa (1.0 - 2.5 L/min)
    };
}

/**
 * Fungsi untuk mensimulasikan data secara realistis.
 * Ditambahkan efek denyutan pompa (Sine Wave) layaknya pompa sungguhan.
 */
function generateSimulatedData() {
    const data = {};

    for (let i = 1; i <= 14; i++) {
        let s = state[`CIP${i}`];
        s.ticksSinceChange++;
        let displayFlowRate = 0;

        // Peluang kecil untuk berganti status nyala/mati (sekitar tiap ~40-60 cycle)
        if (Math.random() < 0.02) {
            s.isRunning = !s.isRunning;
            s.ticksSinceChange = 0;
            s.isAbnormal = false;
        }

        // Peluang kecil untuk tiba-tiba abnormal (testing alarm over/under limit)
        if (s.isRunning && Math.random() < 0.05 && s.ticksSinceChange > 10) {
            s.isAbnormal = !s.isAbnormal;
            s.ticksSinceChange = 0;
        }

        if (s.isRunning) {
            // Tentukan target flow berdasarkan normal / abnormal
            if (s.isAbnormal) {
                // Sengaja dibuat over limit (> 80) atau under limit (< 15) untuk test alarm
                s.baseFlowRate = Math.random() > 0.5 ? Math.random() * 20 + 80 : Math.random() * 10 + 5;
            } else if (s.ticksSinceChange === 1) {
                // Kembali ke normal
                s.baseFlowRate = Math.random() * 10 + 30;
            }

            // 1. Smoothing pergerakan base flow rate (trend utama aliran)
            s.currentFlowRate += (s.baseFlowRate - s.currentFlowRate) * 0.15;
            
            // 2. Efek Denyut Pompa (Sine Wave Pulsation)
            s.phase += s.pulseSpeed;
            const pumpPulsation = Math.sin(s.phase) * s.pulseAmplitude;
            
            // 3. Efek getaran acak alami (White Noise yang sangat tipis)
            const naturalNoise = (Math.random() - 0.5) * 0.5;

            // Kalkulasi nilai akhir yang dibaca sensor
            displayFlowRate = s.currentFlowRate + pumpPulsation + naturalNoise;
            
            if (displayFlowRate < 0) displayFlowRate = 0;
        } else {
            // Jika mesin mati, flowrate turun drastis perlahan sampai 0
            s.currentFlowRate *= 0.6;
            if (s.currentFlowRate < 0.5) s.currentFlowRate = 0;
            displayFlowRate = s.currentFlowRate;
        }

        // Totalizer bertambah berdasarkan flow rate aktual per detik (interval 3 detik -> flowRate / 60 * 3)
        const increment = (displayFlowRate / 60) * 3; // L/menit dikonversi untuk per 3 detik
        s.totalizer += increment;

        // Memasukkan ke dalam array sesuai format yang diminta (dibulatkan)
        data[`FlowRate_CIP${i}`] = [parseFloat(displayFlowRate.toFixed(2))];
        data[`Totalizer_CIP${i}`] = [parseFloat(s.totalizer.toFixed(2))];
    }

    // Format timestamp (ISO 8601) - menyesuaikan format permintaan
    const now = new Date();
    data["ts"] = now.toISOString().replace("Z", "");

    return data;
}

// Menjalankan simulasi setiap 3 detik agar lebih santai dan log terminal mudah dibaca
console.log("Memulai simulasi data CIP secara realistis (Interval 3 Detik)...");
setInterval(() => {
    const payload = generateSimulatedData();
    const payloadString = JSON.stringify(payload);

    // Mengirim via MQTT
    const topic = "iot/mayora/testing"; // SILAKAN SESUAIKAN DENGAN TOPIK ANDA

    if (mqttClient.connected) {
        mqttClient.publish(topic, payloadString, (err) => {
            if (err) {
                console.error(`❌ Gagal publish data ke topik ${topic}:`, err);
            } else {
                // Tampilkan preview nilai salah satu sensor (CIP1) untuk memonitor alarm
                console.log(`📤 [${payload["ts"]}] CIP1 Flow: ${payload['FlowRate_CIP1'][0]} L/min | Tot: ${payload['Totalizer_CIP1'][0]}`);
            }
        });
    } else {
        console.log("⚠️ Menunggu koneksi MQTT...");
    }
}, 3000); // 3000 ms = 3 detik
