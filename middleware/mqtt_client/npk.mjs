const sensorCodes = new Map([
    ["polsri/TA1", "Sensor Soil"],
    ["lora-swarm/soil/1", "Sensor Soil 1"],
    ["lora-swarm/soil/2", "Sensor Soil 2"],
    ["lora-swarm/soil/3", "Sensor Soil 3"]
]);

export function extractNpk(topic, payload) {
    const sensor_code = sensorCodes.get(topic);

    if (!sensor_code) return null;

    const raw = topic === "polsri/TA1"
        ? [
            payload?.smart_farm?.soil?.[4],
            payload?.smart_farm?.soil?.[5],
            payload?.smart_farm?.soil?.[6]
        ]
        : [
            payload?.nitrogen,
            payload?.phosphorus,
            payload?.potassium
        ];

    const values = raw.map(value =>
        typeof value === "number" ||
        (typeof value === "string" && value.trim() !== "")
            ? Number(value)
            : NaN
    );

    if (!values.every(v => Number.isFinite(v) && v >= 0)) {
        return null;
    }

    const [n, p, k] = values;

    return { sensor_code, n, p, k };
}