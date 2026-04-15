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
                status: "OK",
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
