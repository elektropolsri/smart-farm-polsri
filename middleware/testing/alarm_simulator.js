/*
 * ALARM SIMULATOR
 * Script ini berfungsi mengirimkan data MQTT palsu (mock) secara bertahap,
 * nilainya akan naik perlahan melewati batas threshold, lalu turun lagi.
 * Tujuannya agar kita bisa melihat fungsi "State Change" pada alarm dengan jelas
 * tanpa perlu mengubah secara manual terus menerus.
 *
 * Jalankan dengan: node middleware/testing/alarm_simulator.js
 */

import mqtt from "mqtt";

const brokerUrl = "mqtt://public.grootech.id:1883" || "mqtt://localhost:1883";
const client = mqtt.connect(brokerUrl);

// Konfigurasi simulasi sensor
const sensors = [
    {
        name: "Level Sensor 1",
        // Sesuaikan topic ini dengan topic Device yang ada di settingan Web
        // Dan pastikan value_path di web diarahkan ke key yang benar (misal: "val")
        topic: "Test/T3/rain/level/1",

        // Simulasi berjalan dari nilai 50 -> 200 -> 50 dst.
        currentValue: 70,
        direction: 1, // 1 untuk naik, -1 untuk turun
        step: 5, // Kenaikan kecil agar perubahan lebih smooth
        maxValue: 160,
        minValue: 70,

        generate: function () {
            // Tambahkan efek riak air / noise (fluktuasi random -2 sampai +2)
            const noise = (Math.random() * 4) - 2;
            
            // Probabilitas 30% air sedang diam/stagnan, 70% air bergerak naik/turun
            if (Math.random() > 0.3) {
                this.currentValue += (this.step * this.direction) + noise;
            } else {
                this.currentValue += noise;
            }

            // Jika mentok di max, ubah arah jadi turun (banjir surut)
            if (this.currentValue >= this.maxValue) {
                this.currentValue = this.maxValue;
                this.direction = -1;
            }
            // Jika mentok di min, ubah arah jadi naik (hujan mulai deras)
            else if (this.currentValue <= this.minValue) {
                this.currentValue = this.minValue;
                this.direction = 1;
            }

            // Pembulatan 2 angka di belakang koma biar rapi
            this.currentValue = parseFloat(this.currentValue.toFixed(2));

            return JSON.stringify({
                name: this.name,
                val: this.currentValue, // Data ini yang akan dibaca oleh mqtt_client
                ts: new Date().toISOString(),
            });
        },
    },
];

client.on("connect", () => {
    console.log("🌊 ALARM SIMULATOR RUNNING (REALISTIC MODE) 🌊");
    console.log(`Connected to: ${brokerUrl}`);
    console.log("Nilai air akan naik perlahan dengan sedikit fluktuasi (noise).");
    console.log("---------------------------------------------------------");

    setInterval(() => {
        sensors.forEach((sensor) => {
            const payload = sensor.generate();
            client.publish(sensor.topic, payload);
            console.log(
                `📡 Publikasi [${sensor.name}] ${sensor.topic} -> Nilai: ${sensor.currentValue}`,
            );
        });
    }, 5000); // Publish setiap 5 detik agar pergerakan santai
});

client.on("error", (error) => {
    console.error("MQTT Error:", error);
});
