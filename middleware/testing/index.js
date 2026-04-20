import mqtt from "mqtt";

// === Konfigurasi MQTT Broker ===
const brokerUrl = "mqtt://public.grootech.id:1883";

// === Skenario Sensor & Payload Dinamis ===
// Ini akan mensimulasikan data sesuai dengan yang kita seed di database (DeviceSeeder)
const scenarios = [
    // {
    //     name: "Level Sensor A & B",
    //     topic: "AP2/T1/Data/Test",
    //     type: "json_nested",
    //     generate: () => {
    //         return JSON.stringify({
    //             level_a: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
    //             level_b: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
    //             data: {
    //                 level_c: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
    //                 level_d: parseFloat((Math.random() * 50 + 100).toFixed(2)), // 100.00 - 150.00 cm
    //             },
    //             rainfall_a: parseFloat((Math.random() * 15).toFixed(2)), // 0.00 - 15.00 mm
    //             rainfall_b: parseFloat((Math.random() * 15).toFixed(2)), // 0.00 - 15.00 mm
    //             battery: Math.floor(Math.random() * 100), // Data ekstra, akan diabaikan mapper
    //             timestamp: new Date().toISOString(),
    //         });
    //     },
    // },
    // {
    //     name: "Rainfall Sensor A",
    //     topic: "AP2/sensor/rainfall_a",
    //     type: "raw",
    //     generate: () => {
    //         // Simulasi payload raw angka mentah (bukan JSON)
    //         return (Math.random() * 15).toFixed(2).toString(); // 0.00 - 15.00 mm
    //     },
    // },
    // {
    //     name: "Rainfall Sensor B",
    //     topic: "AP2/sensor/rainfall_b",
    //     type: "json_flat",
    //     generate: () => {
    //         // JSON sederhana dengan key value_path: "value"
    //         return JSON.stringify({
    //             value: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm
    //             aselole: parseFloat((Math.random() * 10).toFixed(2)), // 0.00 - 10.00 mm
    //             status: "OK",
    //         });
    //     },
    // },
    {
        name: "Rain Station 1",
        topic: "Test/T3/rain/bucket/1",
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
        topic: "Test/T3/rain/bucket/2",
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
    // DISABLED: Use alarm_simulator.js instead for Level Sensor 1 testing
    // This conflicts with alarm_simulator when both scripts run simultaneously
    // {
    //     name: "Level Sensor 1",
    //     topic: "Test/T3/rain/level/1",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             name: "Level Sensor 1",
    //             val: parseFloat((Math.random() * 10).toFixed(2)),
    //             ts: new Date().toISOString(),
    //         });
    //     },
    // },
    {
        name: "Level Sensor 2",
        topic: "Test/T3/rain/level/2",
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
    // {
    //     name: "Temperature",
    //     topic: "coffee/storage",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             Temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //         });
    //     },
    // },
    // {
    //     name: "Humidity",
    //     topic: "coffee/storage",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             Humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //         });
    //     },
    // },
    // {
    //     name: "BoardingLounge-B2-T1B-AM102",
    //     topic: "sensor/ambiance",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             battery: parseFloat((Math.random() * 100).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //             devEUI: "71c8d219c4774",
    //             deviceName: "BoardingLounge-B2-T1B-AM102",
    //             humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //             temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //         });
    //     },
    // },
    // {
    //     name: "Lingkingbawah-B4-T1A-EM300-TH",
    //     topic: "sensor/ambiance",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             battery: parseFloat((Math.random() * 100).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //             devEUI: "71c8d219c47838",
    //             deviceName: "Lingkingbawah-B4-T1A-EM300-TH",
    //             humidity: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //             temperature: parseFloat((Math.random() * 10).toFixed(2)), // penting untuk ditampilkan dan di logging dan trend
    //         });
    //     },
    // },
    // {
    //     name: "Panel-All",
    //     topic: "panel/all",
    //     type: "json_flat",
    //     generate: () => {
    //         return JSON.stringify({
    //             P6: {
    //                 S6: Math.round(Math.random()),
    //                 R6: Math.round(Math.random()),
    //                 K6: Math.round(Math.random()),
    //                 VR6: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR6: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR6: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR6: parseFloat(Math.random().toFixed(2)),
    //                 VS6: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS6: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS6: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS6: parseFloat(Math.random().toFixed(2)),
    //             },
    //             P7: {
    //                 S7: Math.round(Math.random()),
    //                 R7: Math.round(Math.random()),
    //                 K7: Math.round(Math.random()),
    //                 VR7: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR7: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR7: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR7: parseFloat(Math.random().toFixed(2)),
    //                 VS7: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS7: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS7: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS7: parseFloat(Math.random().toFixed(2)),
    //             },
    //             P8: {
    //                 S8: Math.round(Math.random()),
    //                 R8: Math.round(Math.random()),
    //                 K8: Math.round(Math.random()),
    //                 VR8: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR8: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR8: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR8: parseFloat(Math.random().toFixed(2)),
    //                 VS8: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS8: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS8: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS8: parseFloat(Math.random().toFixed(2)),
    //             },
    //             P9: {
    //                 DO1: Math.round(Math.random()),
    //                 DO2: Math.round(Math.random()),
    //                 DI1: Math.round(Math.random()),
    //                 VR9: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR9: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR9: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR9: parseFloat(Math.random().toFixed(2)),
    //                 VS9: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS9: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS9: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS9: parseFloat(Math.random().toFixed(2)),
    //             },
    //             P10: {
    //                 S10: Math.round(Math.random()),
    //                 R10: Math.round(Math.random()),
    //                 K10: Math.round(Math.random()),
    //                 VR10: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR10: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR10: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR10: parseFloat(Math.random().toFixed(2)),
    //                 VS10: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS10: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS10: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS10: parseFloat(Math.random().toFixed(2)),
    //             },
    //             P11: {
    //                 S11: Math.round(Math.random()),
    //                 R11: Math.round(Math.random()),
    //                 K11: Math.round(Math.random()),
    //                 VR11: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IR11: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PR11: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KR11: parseFloat(Math.random().toFixed(2)),
    //                 VS11: parseFloat((Math.random() * 30 + 210).toFixed(2)),
    //                 IS11: parseFloat((Math.random() * 100).toFixed(2)),
    //                 PS11: parseFloat((Math.random() * 5000).toFixed(2)),
    //                 KS11: parseFloat(Math.random().toFixed(2)),
    //             },
    //         });
    //     },
    // },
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
