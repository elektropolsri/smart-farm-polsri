import mqtt from "mqtt";

// === Konfigurasi MQTT Broker ===
const brokerUrl = "mqtt://public.grootech.id:1883";

// === Skenario Sensor & Payload Dinamis ===
// Ini akan mensimulasikan data sesuai dengan yang kita seed di database (DeviceSeeder)
const scenarios = [
    {
        name: "Level Sensor A & B",
        topic: "AP2/T1/Data/Test",
        type: "json_nested",
        generate: () => {
            return JSON.stringify({
                level_a: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
                level_b: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
                data: {
                    level_c: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
                    level_d: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
                },
                rainfall_a: parseFloat((Math.random() * 15).toFixed(2)), // 0.00 - 15.00 mm
                rainfall_b: parseFloat((Math.random() * 15).toFixed(2)), // 0.00 - 15.00 mm
                battery: Math.floor(Math.random() * 100), // Data ekstra, akan diabaikan mapper
                timestamp: new Date().toISOString(),
            });
        },
    },
    {
        name: "Rainfall Sensor A",
        topic: "AP2/sensor/rainfall_a",
        type: "raw",
        generate: () => {
            // Simulasi payload raw angka mentah (bukan JSON)
            return (Math.random() * 15).toFixed(2).toString(); // 0.00 - 15.00 mm
        },
    },
    {
        name: "Rainfall Sensor B",
        topic: "AP2/sensor/rainfall_b",
        type: "json_flat",
        generate: () => {
            // JSON sederhana dengan key value_path: "value"
            return JSON.stringify({
                value: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm
                aselole: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm
                status: "OK",
            });
        },
    },

    {
        name: "Rain Station 1",
        topic: "T3/rain/bucket/1",
        type: "json_flat",
        generate: () => {
            // JSON sederhana dengan key value_path: "value"
            return JSON.stringify({
                name: "rain_station_1",
                mm_per_menit: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
                total_mm_hari_ini: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
            });
        },
    },
    {
        name: "Rain Station 2",
        topic: "T3/rain/bucket/2",
        type: "json_flat",
        generate: () => {
            // JSON sederhana dengan key value_path: "value"
            return JSON.stringify({
                name: "rain_station_2",
                mm_per_menit: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
                total_mm_hari_ini: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
            });
        },
    },
    {
        name: "Level Sensor 1",
        topic: "T3/rain/level/1",
        type: "json_flat",
        generate: () => {
            // JSON sederhana dengan key value_path: "value"
            return JSON.stringify({
                name: "Level Sensor 1",
                val: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
                ts: new Date().toISOString(),
            });
        },
    },
    {
        name: "Level Sensor 2",
        topic: "T3/rain/level/2",
        type: "json_flat",
        generate: () => {
            // JSON sederhana dengan key value_path: "value"
            return JSON.stringify({
                name: "Level Sensor 2",
                val: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm, penting untuk ditampilkan dan di logging dan trend
                ts: new Date().toISOString(),
            });
        },
    },

    {
        name: "Temperature",
        topic: "coffee/storage",
        type: "json_flat",
        generate: () => {
            return JSON.stringify({
                Temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
            });
        },
    },
    {
        name: "Humidity",
        topic: "coffee/storage",
        type: "json_flat",
        generate: () => {
            return JSON.stringify({
                Humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
            });
        },
    },

    {
        name: "BoardingLounge-B2-T1B-AM102",
        topic: "sensor/ambiance",
        type: "json_flat",
        generate: () => {
            return JSON.stringify({
                battery: parseFloat((Math.random() * 100).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
                devEUI: "71c8d219c4774",
                deviceName: "BoardingLounge-B2-T1B-AM102",
                humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
                temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
            });
        },
    },
    {
        name: "Lingkingbawah-B4-T1A-EM300-TH",
        topic: "sensor/ambiance",
        type: "json_flat",
        generate: () => {
            return JSON.stringify({
                battery: parseFloat((Math.random() * 100).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
                devEUI: "71c8d219c47838",
                deviceName: "Lingkingbawah-B4-T1A-EM300-TH",
                humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
                temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
            });
        },
    },
];

const client = mqtt.connect(brokerUrl);

client.on("connect", () => {
    console.log(`✅ Connected to MQTT Broker at ${brokerUrl}`);
    console.log(`🚀 Memulai simulasi publish payload MOCK MULTI-SENSOR...`);

    setInterval(() => {
        scenarios.forEach((scenario) => {
            const payload = scenario.generate();
            client.publish(scenario.topic, payload);
            console.log(
                `📤 [${scenario.name}] published to ${scenario.topic} →`,
                payload,
            );
        });
    }, 5000); // Publish setiap 5 detik
});

client.on("error", (err) => {
    console.error("❌ MQTT Error:", err.message);
});
