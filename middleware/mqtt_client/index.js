import mqtt from "mqtt";
import { io } from "socket.io-client";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

import { logger } from "./utils/logger.js";
import {
    createApiClient,
    createConnectionLogger,
    createDataSender,
} from "../shared/api.js";
import { createAlarmEngine } from "../shared/alarm.js";
import { applyFormula } from "../shared/formula.js";
import { createFertilizerSender } from "./fertilizer-sender.mjs";

let isShuttingDown = false;
let mqttClients = new Map(); // brokerId -> mqttClient
let socketClient = null;
let lastMessageTime = null;

// Device mapping cache: brokerId_topic -> [{ id, name, value_path, unit }]
let topicNodeMap = new Map();
let subscribedTopics = new Set();
let lastDbLogMap = new Map(); // Track last DB log per sensor to throttle logging

// Configuration Constants
const DB_LOG_INTERVAL =
    (parseInt(process.env.DB_LOG_INTERVAL_SECONDS) || 120) * 1000; // Default 2 minutes

// ─── Shared Module Initialization ────────────────────────────────────

const apiRequest = createApiClient();
const logConnectionEvent = createConnectionLogger(apiRequest, logger);
const sendDataToAPI = createDataSender(apiRequest, logger);
const sendFertilizerNpk = createFertilizerSender(
    apiRequest,
    logger,
    DB_LOG_INTERVAL
);
const alarm = createAlarmEngine(apiRequest, logger);

const wsConfig = {
    url:
        process.env.WEBSOCKET_INTERNAL_URL ||
        process.env.WEBSOCKET_SERVER_URL ||
        "http://localhost:3000",
    options: {
        reconnection: true,
        reconnectionAttempts: 10,
        reconnectionDelay: 1000,
        reconnectionDelayMax: 10000,
        timeout: 20000,
        auth: {
            apiKey: process.env.MQTT_SERVICE_API_KEY,
        },
    },
};

/**
 * Extract a value from a payload using a dot-notation path.
 */
function extractValue(payload, valuePath) {
    if (!valuePath) {
        if (typeof payload === "number") return payload;
        if (typeof payload === "string") return parseFloat(payload);
        return null;
    }

    // Split path into parts, e.g. "array.[name=temp].data" -> ["array", "[name=temp]", "data"]
    const parts = valuePath.match(/([^[.\]]+|\[[^\]]+\])/g);
    if (!parts) return null;

    let value = payload;
    for (const part of parts) {
        if (value === null || value === undefined) return null;

        if (part.startsWith('[') && part.includes('=')) {
            // Array filter syntax: [name=temperature]
            const filterStr = part.slice(1, -1);
            const [fKey, fVal] = filterStr.split('=');
            if (!Array.isArray(value)) return null;
            value = value.find(item => String(item[fKey]) === String(fVal));
        } else if (part.startsWith('[')) {
            // Normal array index: [0]
            const idx = part.slice(1, -1);
            value = value[idx];
        } else {
            // Normal object key
            value = value[part];
        }
    }

    if (value === undefined || value === null) return null;

    if (Array.isArray(value)) {
        return typeof value[0] === "number" ? value[0] : parseFloat(value[0]);
    }

    if (typeof value === "string") {
        const cleanStr = value.replace(/[\[\]"]/g, "");
        return parseFloat(cleanStr);
    }

    return typeof value === "number" ? value : parseFloat(value);
}

/**
 * Extract numeric timestamp_ms from MQTT payload (root or nested object).
 */
function extractTimestampMs(obj, depth = 0) {
    if (!obj || typeof obj !== "object" || depth > 4) return null;

    if (Object.prototype.hasOwnProperty.call(obj, "timestamp_ms")) {
        const val = obj.timestamp_ms;
        if (val !== undefined && val !== null && val !== "") {
            const num = Number(val);
            if (Number.isFinite(num) && num > 0) {
                return Math.round(num);
            }
        }
    }

    for (const key of Object.keys(obj)) {
        const child = obj[key];
        if (child && typeof child === "object" && !Array.isArray(child)) {
            const found = extractTimestampMs(child, depth + 1);
            if (found !== null) return found;
        }
    }

    return null;
}

/**
 * Setup MQTT Client Events for a specific broker
 */
function setupClientEvents(client, broker) {
    client.on("connect", async () => {
        logger.info(
            `✅ MQTT Connected to ${broker.name} (${broker.host}:${broker.port})`,
        );

        // Resubscribe to all topics for this broker
        for (const key of subscribedTopics) {
            const [bIdStr, ...topicParts] = key.split("_");
            if (parseInt(bIdStr) === broker.id) {
                const topic = topicParts.join("_");
                client.subscribe(topic, { qos: 1 });
            }
        }
    });

    client.on("error", (error) => {
        logger.error(`❌ MQTT Error (${broker.name}):`, error.message);
    });

    client.on("reconnect", () => {
        logger.info(`🔄 MQTT Reconnecting (${broker.name})...`);
    });

    client.on("offline", () => {
        logger.info(`📴 MQTT Offline (${broker.name})`);
    });

    client.on("message", (topic, message, packet) =>
        handleMQTTMessage(broker.id, topic, message, packet),
    );
}

/**
 * Fetch Nodes mappings from Laravel API and update subscriptions.
 */
async function loadSubscriptions() {
    try {
        logger.info("📡 Fetching MQTT subscriptions from API...");
        const { data } = await apiRequest.get("/mqtt-subscriptions", {
            timeout: 10000,
        });

        const { brokers } = data;

        const newTopicNodeMap = new Map();
        const newSubscribedTopics = new Set();
        const activeBrokerIds = new Set();
        let totalDevicesLoaded = 0;

        for (const broker of brokers) {
            activeBrokerIds.add(broker.id);

            // 1. Connect new brokers if not already connected
            let client = mqttClients.get(broker.id);
            if (!client) {
                logger.info(
                    `🔌 Initializing new broker connection: ${broker.name}`,
                );
                const connectUrl = `mqtt://${broker.host}:${broker.port}`;
                client = mqtt.connect(connectUrl, {
                    clientId: `demo_template_b${broker.id}_${Math.random().toString(16).slice(3)}`,
                    clean: true,
                    connectTimeout: 10000,
                    username: broker.username || undefined,
                    password: broker.password || undefined,
                    reconnectPeriod: 1000,
                    keepalive: 30,
                });

                setupClientEvents(client, broker);
                mqttClients.set(broker.id, client);
            }

            // 2. Build topic-to-node maps for this broker
            for (const node of broker.nodes) {
                const topic = node.mqtt_topic;
                if (!topic) continue;

                const key = `${broker.id}_${topic}`;
                if (!newTopicNodeMap.has(key)) {
                    newTopicNodeMap.set(key, []);
                }

                newTopicNodeMap.get(key).push({
                    nodeId: node.id,
                    nodeName: node.name,
                    filterKey: node.filter_key,
                    filterValue: node.filter_value,
                    devices: node.devices,
                });

                totalDevicesLoaded += node.devices.length;
                newSubscribedTopics.add(key);

                // Subscribe immediately if client is already connected
                if (!subscribedTopics.has(key) && client.connected) {
                    client.subscribe(topic, { qos: 1 }, (err) => {
                        if (err) {
                            logger.error(
                                `❌ Subscribe error on ${broker.name} for ${topic}:`,
                                err.message,
                            );
                        } else {
                            logger.info(
                                `📨 Subscribed to: ${topic} on ${broker.name}`,
                            );
                        }
                    });
                }
            }
        }

        // 3. Unsubscribe from old topics no longer mapped to a broker
        for (const oldKey of subscribedTopics) {
            if (!newSubscribedTopics.has(oldKey)) {
                const [brokerIdStr, ...topicParts] = oldKey.split("_");
                const brokerId = parseInt(brokerIdStr);
                const topic = topicParts.join("_");
                const client = mqttClients.get(brokerId);

                if (client && client.connected) {
                    client.unsubscribe(topic, () => {
                        logger.info(
                            `🔕 Unsubscribed from: ${topic} on broker ${brokerId}`,
                        );
                    });
                }
            }
        }

        // 4. Disconnect and cleanup brokers that were deleted or deactivated
        for (const [brokerId, client] of mqttClients.entries()) {
            if (!activeBrokerIds.has(brokerId)) {
                logger.info(`🛑 Disconnecting removed broker ID: ${brokerId}`);
                client.end(false);
                mqttClients.delete(brokerId);
            }
        }

        topicNodeMap = newTopicNodeMap;
        subscribedTopics = newSubscribedTopics;

        logger.info(
            `✅ Loaded ${brokers.length} brokers with ${totalDevicesLoaded} sensors across ${subscribedTopics.size} topics.`,
        );
    } catch (error) {
        logger.error("❌ Failed to load subscriptions:", error.message);
    }
}

async function handleMQTTMessage(brokerId, topic, message, packet) {
    if (isShuttingDown) return;

    const key = `${brokerId}_${topic}`;
    const nodes = topicNodeMap.get(key);

    if (!nodes || nodes.length === 0) {
        logger.warn(
            `⚠️ No nodes mapped to topic: ${topic} on Broker ${brokerId}`,
        );
        return;
    }

    let payload;
    const raw = message.toString().trim();

    try {
        payload = JSON.parse(raw);
    } catch {
        payload = raw;
    }

    const timestamp = new Date().toISOString();
    let packetRawTimestamp = extractTimestampMs(payload);

    for (const node of nodes) {
        if (!packetRawTimestamp) {
            for (const d of node.devices) {
                if (d.value_path === "timestamp_ms" || d.name === "Raw Timestamp") {
                    const extracted = extractValue(payload, d.value_path);
                    if (extracted !== null && Number.isFinite(Number(extracted)) && Number(extracted) > 0) {
                        packetRawTimestamp = Math.round(Number(extracted));
                        break;
                    }
                }
            }
        }

        if (node.filterKey && node.filterValue) {
            if (typeof payload !== "object" || payload === null) {
                continue;
            }

            const extractedFilterValue = node.filterKey
                .split(".")
                .reduce((obj, key) => {
                    if (obj === null || obj === undefined) return undefined;
                    return obj[key];
                }, payload);

            if (
                extractedFilterValue === undefined ||
                extractedFilterValue === null
            ) {
                continue;
            }

            if (String(extractedFilterValue) !== String(node.filterValue)) {
                continue;
            }
        }

        void sendFertilizerNpk(
            node.nodeId,
            topic,
            payload,
            timestamp,
            packet?.retain === true
        );

        for (const device of node.devices) {
            const rawValue = extractValue(payload, device.value_path);
            const value = applyFormula(rawValue, device.value_formula);

            if (value === null || isNaN(value)) {
                continue;
            }

            const alarmResult = alarm.evaluate(device.id, value);

            const enrichedPayload = {
                nodeId: node.nodeId,
                nodeName: node.nodeName,
                deviceId: device.id,
                deviceName: device.name,
                value: value,
                unit: device.unit,
                receivedAt: timestamp,
                alarmLevel: alarmResult ? alarmResult.label : null,
                alarmColor: alarmResult ? alarmResult.color : null,
                isFallback: alarmResult
                    ? alarmResult.operator === "fallback"
                    : true,
                displayDecimals: device.display_decimals,
            };

            const now = Date.now();
            const lastLog = lastDbLogMap.get(device.id) || 0;

            const isRawTsDevice = (device.name === 'Raw Timestamp' || device.value_path === 'timestamp_ms');
            const rawTsToSend = isRawTsDevice
                ? (Math.round(Number(rawValue)) || packetRawTimestamp)
                : packetRawTimestamp;

            if (now - lastLog >= DB_LOG_INTERVAL) {
                const apiData = {
                    device_id: device.id,
                    value: isRawTsDevice ? null : value,
                };
                if (rawTsToSend) {
                    apiData.raw_timestamp = rawTsToSend;
                }
                sendDataToAPI(apiData);
                lastDbLogMap.set(device.id, now);
            }

            if (socketClient?.connected) {
                logger.info(
                    `📡 [${node.nodeName}] ${device.name}: ${value} ${device.unit}`,
                );
                socketClient.emit("driver_data", enrichedPayload);
                lastMessageTime = Date.now();
            }

            alarm.check(
                device.id,
                device.name,
                value,
                device.unit,
                socketClient,
                device.display_decimals,
            );
        }
    }
}

// WebSocket connection setup
function initWebSocket() {
    socketClient = io(wsConfig.url, wsConfig.options);

    socketClient.on("connect", () => {
        logger.info(`✅ WebSocket Connected to ${wsConfig.url}`);
        logger.info(`🆔 Socket ID: ${socketClient.id}`);
        logConnectionEvent(
            "mqtt",
            "connected",
            `WebSocket bridge connected to ${wsConfig.url}`,
            { socketId: socketClient.id },
        );
    });

    socketClient.on("connect_error", (error) => {
        logger.error("❌ WebSocket Error:", error.message);
    });

    socketClient.on("disconnect", (reason) => {
        logger.info(`📴 WebSocket Disconnected: ${reason}`);
    });

    socketClient.on("reconnect", (attemptNumber) => {
        logger.info(`🔄 WebSocket Reconnected after ${attemptNumber} attempts`);
    });

    socketClient.on("reload_subscriptions", async () => {
        logger.info("🔄 Received reload_subscriptions signal, refreshing...");
        await loadSubscriptions();
        await alarm.loadRules();
    });
}

// Health monitoring
function startHealthCheck() {
    setInterval(() => {
        const wsStatus = socketClient?.connected ? "✅" : "❌";
        const lastMsg = lastMessageTime
            ? `${Math.round((Date.now() - lastMessageTime) / 1000)}s ago`
            : "Never";
        const topicCount = subscribedTopics.size;
        const deviceCount = Array.from(topicNodeMap.values()).reduce(
            (sum, devices) => sum + devices.length,
            0,
        );
        const activeBrokersCount = mqttClients.size;

        logger.info(
            `🏥 Status: Brokers [${activeBrokersCount}] | WS ${wsStatus} | Topics: ${topicCount} | Devices: ${deviceCount} | Last Data: ${lastMsg}`,
        );
    }, 30000);
}

// Graceful shutdown
async function shutdown() {
    logger.info("🛑 Shutting down...");
    isShuttingDown = true;

    await logConnectionEvent(
        "mqtt",
        "shutdown",
        "Service shutting down gracefully",
    );

    for (const [brokerId, client] of mqttClients.entries()) {
        client.end(false, () => {
            logger.info(`✅ MQTT broker ${brokerId} closed`);
        });
    }

    if (socketClient) {
        socketClient.disconnect();
        logger.info("✅ WebSocket closed");
    }

    setTimeout(() => {
        logger.info("✅ Shutdown complete");
        process.exit(0);
    }, 1000);
}

// Error handlers
process.on("SIGINT", shutdown);
process.on("SIGTERM", shutdown);
process.on("uncaughtException", (error) => {
    logger.error("💥 Uncaught Exception:", error.message);
    shutdown();
});
process.on("unhandledRejection", (reason) => {
    logger.error("💥 Unhandled Rejection:", reason);
    shutdown();
});

// Start everything
logger.info("🚀 Starting MQTT-WebSocket Multi-Broker Bridge...");
logConnectionEvent("mqtt", "started", "MQTT-WebSocket Bridge service starting");
initWebSocket();
loadSubscriptions();
startHealthCheck();

setTimeout(() => alarm.loadRules(), 3000);
