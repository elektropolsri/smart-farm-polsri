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
        currentValue: 50,
        direction: 1, // 1 untuk naik, -1 untuk turun
        step: 30, // Besar kenaikan nilai setiap publish
        maxValue: 180,
        minValue: 50,

        generate: function () {
            // Update value sesuai arah pergerakan
            this.currentValue += this.step * this.direction;

            // Jika mentok di max, ubah arah jadi turun
            if (this.currentValue >= this.maxValue) {
                this.currentValue = this.maxValue;
                this.direction = -1;
            }
            // Jika mentok di min, ubah arah jadi naik
            else if (this.currentValue <= this.minValue) {
                this.currentValue = this.minValue;
                this.direction = 1;
            }

            return JSON.stringify({
                name: this.name,
                val: this.currentValue, // Data ini yang akan dibaca oleh mqtt_client
                ts: new Date().toISOString(),
            });
        },
    },
];

client.on("connect", () => {
    console.log("🚨 ALARM SIMULATOR RUNNING 🚨");
    console.log(`Connected to: ${brokerUrl}`);
    console.log("Nilai akan bergerak naik dan turun secara otomatis.");
    console.log("Perhatikan terminal mqtt_client dan Web Dashboard Anda.");
    console.log("---------------------------------------------------------");

    setInterval(() => {
        sensors.forEach((sensor) => {
            const payload = sensor.generate();
            client.publish(sensor.topic, payload);
            console.log(
                `📡 Publikasi [${sensor.name}] ${sensor.topic} -> Nilai Saat Ini: ${sensor.currentValue}`,
            );
        });
    }, 4000); // Publish setiap 4 detik agar transisi alarm bisa dicerna dengan santai
});

client.on("error", (error) => {
    console.error("MQTT Error:", error);
});
