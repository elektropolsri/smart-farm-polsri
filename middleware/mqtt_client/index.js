import mqtt from "mqtt";
import { io } from "socket.io-client";
import axios from "axios";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

let isShuttingDown = false;
let mqttClient = null;
let socketClient = null;
let lastMessageTime = null;

// Device mapping cache: topic -> [{ id, name, value_path, type, unit }]
let topicDeviceMap = new Map();
let subscribedTopics = new Set();

// ensuring that only authorized mqtt.js services can access specific API endpoints by including an API key with each request.
const API_KEY = process.env.MQTT_SERVICE_API_KEY;

const apiRequest = axios.create({
    baseURL: process.env.APP_URL + "/api",
    headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-API-Key": API_KEY,
    },
});

// MQTT Configuration
const config = {
    host: process.env.MQTT_HOST || "public.grootech.id",
    port: process.env.MQTT_PORT || "1883",
    clientId: `rainlytics_${Math.random().toString(16).slice(3)}`,
    options: {
        clean: true,
        connectTimeout: 10000,
        username: process.env.MQTT_USERNAME,
        password: process.env.MQTT_PASSWORD,
        reconnectPeriod: 1000,
        keepalive: 30,
    },
};

const wsConfig = {
    url: process.env.WEBSOCKET_SERVER_URL || "http://localhost:3000",
    options: {
        reconnection: true,
        reconnectionAttempts: 10,
        reconnectionDelay: 1000,
        reconnectionDelayMax: 10000,
        timeout: 20000,
    },
};

/**
 * Extract a value from a payload using a dot-notation path.
 * - If valuePath is null/empty, treat the entire payload as a raw number.
 * - If valuePath is "level_a", return payload.level_a
 * - If valuePath is "sensors.level_a", return payload.sensors.level_a
 */
function extractValue(payload, valuePath) {
    if (!valuePath) {
        // Raw value — payload might be a number, string-number, or the parsed JSON itself
        if (typeof payload === "number") return payload;
        if (typeof payload === "string") return parseFloat(payload);
        // If it's an object but no path, can't extract
        return null;
    }

    // Traverse nested path
    const value = valuePath.split(".").reduce((obj, key) => {
        if (obj === null || obj === undefined) return undefined;
        return obj[key];
    }, payload);

    if (value === undefined || value === null) return null;
    return typeof value === "number" ? value : parseFloat(value);
}

/**
 * Fetch device mappings from Laravel API and update subscriptions.
 */
async function loadSubscriptions() {
    try {
        console.log("📡 Fetching MQTT subscriptions from API...");
        const { data } = await apiRequest.get("/mqtt-subscriptions", {
            timeout: 10000,
        });

        const { topics, devices } = data;

        // Build topic -> devices map
        const newMap = new Map();
        for (const device of devices) {
            const topic = device.mqtt_topic;
            if (!topic) continue;

            if (!newMap.has(topic)) {
                newMap.set(topic, []);
            }
            newMap.get(topic).push({
                id: device.id,
                name: device.name,
                value_path: device.value_path,
                type: device.type,
                unit: device.unit,
            });
        }

        // Unsubscribe from old topics that are no longer needed
        const newTopics = new Set(topics);
        for (const oldTopic of subscribedTopics) {
            if (!newTopics.has(oldTopic) && mqttClient?.connected) {
                mqttClient.unsubscribe(oldTopic, () => {
                    console.log(`🔕 Unsubscribed from: ${oldTopic}`);
                });
            }
        }

        // Subscribe to new topics
        for (const topic of topics) {
            if (!subscribedTopics.has(topic) && mqttClient?.connected) {
                mqttClient.subscribe(topic, { qos: 1 }, (err) => {
                    if (err) {
                        console.error(`❌ Subscribe error for ${topic}:`, err.message);
                    } else {
                        console.log(`📨 Subscribed to: ${topic}`);
                    }
                });
            }
        }

        topicDeviceMap = newMap;
        subscribedTopics = newTopics;

        console.log(
            `✅ Loaded ${devices.length} devices across ${topics.length} topics`
        );
    } catch (error) {
        console.error("❌ Failed to load subscriptions:", error.message);
    }
}

async function handleMQTTMessage(topic, message) {
    if (isShuttingDown) return;

    const devices = topicDeviceMap.get(topic);
    if (!devices || devices.length === 0) {
        console.warn(`⚠️ No devices mapped to topic: ${topic}`);
        return;
    }

    // Try to parse as JSON first, fallback to raw string
    let payload;
    const raw = message.toString().trim();

    try {
        payload = JSON.parse(raw);
    } catch {
        // Not JSON — treat as raw value
        payload = raw;
    }

    const timestamp = new Date().toISOString();

    for (const device of devices) {
        const value = extractValue(payload, device.value_path);

        if (value === null || isNaN(value)) {
            // Kita hilangkan console.warn ini agar terminal tidak penuh (spam)
            // saat ada beberapa payload terpisah di dalam topic yang sama.
            continue;
        }

        // Build enriched payload for WebSocket and API
        const enrichedPayload = {
            deviceId: device.id,
            deviceName: device.name,
            value: value,
            unit: device.unit,
            type: device.type,
            receivedAt: timestamp,
        };

        // Send to API for logging
        sendDataToAPI({ device_id: device.id, value: value });

        // Forward to WebSocket
        if (socketClient?.connected) {
            socketClient.emit("mqtt_data", enrichedPayload);
            lastMessageTime = Date.now();
        } else {
            console.warn("⚠️ WebSocket not connected, message dropped for", device.name);
        }
    }
}

async function sendDataToAPI(dataBuffer) {
    try {
        const response = await apiRequest.post("/device-readings", dataBuffer);

        if (response.status === 200 || response.status === 201) {
            return true;
        } else {
            console.error(`❌ API returned status: ${response.status}`);
            return false;
        }
    } catch (error) {
        console.error("❌ Failed to send data to API:", error.message);

        // Log detail error untuk debugging
        if (error.response) {
            console.error(`API Error Status: ${error.response.status}`);
            console.error(`API Error Data:`, error.response.data);
        } else if (error.request) {
            console.error("No response received from API");
        }

        return false;
    }
}

// MQTT connection setup
function initMQTT() {
    const connectUrl = `mqtt://${config.host}:${config.port}`;

    mqttClient = mqtt.connect(connectUrl, {
        clientId: config.clientId,
        ...config.options,
    });

    mqttClient.on("connect", async () => {
        console.log(`✅ MQTT Connected to ${connectUrl}`);
        console.log(`📡 Client ID: ${config.clientId}`);

        // Load subscriptions dynamically from API
        await loadSubscriptions();
    });

    mqttClient.on("error", (error) => {
        console.error("❌ MQTT Error:", error.message);
    });

    mqttClient.on("reconnect", () => {
        console.log("🔄 MQTT Reconnecting...");
    });

    mqttClient.on("offline", () => {
        console.log("📴 MQTT Offline");
    });

    mqttClient.on("message", handleMQTTMessage);
}

// WebSocket connection setup
function initWebSocket() {
    socketClient = io(wsConfig.url, wsConfig.options);

    socketClient.on("connect", () => {
        console.log(`✅ WebSocket Connected to ${wsConfig.url}`);
        console.log(`🆔 Socket ID: ${socketClient.id}`);
    });

    socketClient.on("connect_error", (error) => {
        console.error("❌ WebSocket Error:", error.message);
    });

    socketClient.on("disconnect", (reason) => {
        console.log(`📴 WebSocket Disconnected: ${reason}`);
    });

    socketClient.on("reconnect", (attemptNumber) => {
        console.log(`🔄 WebSocket Reconnected after ${attemptNumber} attempts`);
    });

    // Hot reload: When admin adds/edits/deletes a device, reload subscriptions
    socketClient.on("reload_subscriptions", async () => {
        console.log("🔄 Received reload_subscriptions signal, refreshing...");
        await loadSubscriptions();
    });
}

// Health monitoring
function startHealthCheck() {
    setInterval(() => {
        const mqttStatus = mqttClient?.connected ? "✅" : "❌";
        const wsStatus = socketClient?.connected ? "✅" : "❌";
        const lastMsg = lastMessageTime
            ? `${Math.round((Date.now() - lastMessageTime) / 1000)}s ago`
            : "Never";
        const topicCount = subscribedTopics.size;
        const deviceCount = Array.from(topicDeviceMap.values()).reduce(
            (sum, devices) => sum + devices.length,
            0
        );

        console.log(
            `🏥 Status: MQTT ${mqttStatus} | WS ${wsStatus} | Topics: ${topicCount} | Devices: ${deviceCount} | Last: ${lastMsg}`
        );
    }, 30000);
}

// Graceful shutdown
async function shutdown() {
    console.log("🛑 Shutting down...");
    isShuttingDown = true;

    // Close MQTT
    if (mqttClient) {
        mqttClient.end(false, () => {
            console.log("✅ MQTT closed");
        });
    }

    // Close WebSocket
    if (socketClient) {
        socketClient.disconnect();
        console.log("✅ WebSocket closed");
    }

    setTimeout(() => {
        console.log("✅ Shutdown complete");
        process.exit(0);
    }, 1000);
}

// Error handlers
process.on("SIGINT", shutdown);
process.on("SIGTERM", shutdown);
process.on("uncaughtException", (error) => {
    console.error("💥 Uncaught Exception:", error.message);
    shutdown();
});
process.on("unhandledRejection", (reason) => {
    console.error("💥 Unhandled Rejection:", reason);
    shutdown();
});

// Start everything
console.log("🚀 Starting Rainlytics MQTT-WebSocket Bridge (Dynamic Mode)...");
initMQTT();
initWebSocket();
startHealthCheck();
