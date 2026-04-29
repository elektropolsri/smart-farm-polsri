import mqtt from "mqtt";
import { io } from "socket.io-client";
import axios from "axios";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

import { logger } from "./utils/logger.js";

let isShuttingDown = false;
let mqttClient = null;
let socketClient = null;
let lastMessageTime = null;

// Device mapping cache: topic -> [{ id, name, value_path, unit }]
let topicDeviceMap = new Map();
let subscribedTopics = new Set();
let lastDbLogMap = new Map(); // Track last DB log per sensor to throttle logging

// Alarm system caches
let alarmRulesMap = new Map(); // deviceId -> { thresholds: [...] }
let deviceAlarmState = new Map(); // deviceId -> lastAlarmLabel (for state-change detection)
let deviceCooldowns = new Map(); // deviceId -> earliestNextAllowedTimeMs

// Configuration Constants
const DB_LOG_INTERVAL =
    (parseInt(process.env.DB_LOG_INTERVAL_SECONDS) || 120) * 1000; // Default 2 minutes
const HEALTH_CHECK_INTERVAL = 30000;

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

/**
 * Log a connection event to the database via the Laravel API.
 * Fire-and-forget — failures are logged locally but never block the main flow.
 */
async function logConnectionEvent(service, event, message, metadata = null) {
    try {
        await apiRequest.post("/connection-logs", {
            service,
            event,
            message,
            metadata,
        });
    } catch (err) {
        logger.warn(`⚠️ Failed to log connection event: ${err.message}`);
    }
}

// MQTT Configuration
const config = {
    host: process.env.MQTT_HOST || "public.grootech.id",
    port: process.env.MQTT_PORT || "1883",
    clientId: `demo_template_${Math.random().toString(16).slice(3)}`,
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
    },
};

/**
 * Extract a value from a payload using a dot-notation path.
 * - If valuePath is null/empty, treat the entire payload as a raw number.
 * - If valuePath is "level_a", return payload.level_a
 * - If valuePath is "sensors.level_a", return payload.sensors.level_a
 */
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
 * Fetch Nodes mappings from Laravel API and update subscriptions.
 */
async function loadSubscriptions() {
    try {
        logger.info("📡 Fetching MQTT subscriptions from API...");
        const { data } = await apiRequest.get("/mqtt-subscriptions", {
            timeout: 10000,
        });

        const { topics, nodes } = data;

        // Build topic -> nodes map
        const newMap = new Map();
        let totalDevicesLoaded = 0;

        for (const node of nodes) {
            const topic = node.mqtt_topic;
            if (!topic) continue;

            if (!newMap.has(topic)) {
                newMap.set(topic, []);
            }

            newMap.get(topic).push({
                nodeId: node.id,
                nodeName: node.name,
                filterKey: node.filter_key,
                filterValue: node.filter_value,
                devices: node.devices.map((device) => ({
                    id: device.id,
                    name: device.name,
                    value_path: device.value_path,

                    unit: device.unit,
                })),
            });

            totalDevicesLoaded += node.devices.length;
        }

        // Unsubscribe from old topics that are no longer needed
        const newTopics = new Set(topics);
        for (const oldTopic of subscribedTopics) {
            if (!newTopics.has(oldTopic) && mqttClient?.connected) {
                mqttClient.unsubscribe(oldTopic, () => {
                    logger.info(`🔕 Unsubscribed from: ${oldTopic}`);
                });
            }
        }

        // Subscribe to new topics
        for (const topic of topics) {
            if (!subscribedTopics.has(topic) && mqttClient?.connected) {
                mqttClient.subscribe(topic, { qos: 1 }, (err) => {
                    if (err) {
                        logger.error(
                            `❌ Subscribe error for ${topic}:`,
                            err.message,
                        );
                    } else {
                        logger.info(`📨 Subscribed to: ${topic}`);
                    }
                });
            }
        }

        topicDeviceMap = newMap; // It's actually a 'topicNodeMap' now, but keeping variable name for simplicity
        subscribedTopics = newTopics;

        logger.info(
            `✅ Loaded ${nodes.length} nodes with ${totalDevicesLoaded} sensors across ${topics.length} topics.`,
        );
    } catch (error) {
        logger.error("❌ Failed to load subscriptions:", error.message);
    }
}

/**
 * Fetch alarm rules from Laravel API and cache them.
 */
async function loadAlarmRules() {
    try {
        logger.info("🔔 Fetching alarm rules from API...");
        const { data } = await apiRequest.get("/alarm-rules-internal", {
            timeout: 10000,
        });

        const newMap = new Map();
        for (const rule of data) {
            if (
                rule.device_id &&
                rule.thresholds &&
                rule.thresholds.length > 0
            ) {
                newMap.set(rule.device_id, {
                    thresholds: rule.thresholds,
                    deviceName:
                        rule.device?.name || `Device #${rule.device_id}`,
                    deviceUnit: rule.device?.unit || "",
                    cooldown_seconds: rule.cooldown_seconds || 0,
                    message_template: rule.message_template || null,
                });
            }
        }

        alarmRulesMap = newMap;
        logger.info(`✅ Loaded ${alarmRulesMap.size} alarm rules.`);
    } catch (error) {
        logger.error("❌ Failed to load alarm rules:", error.message);
    }
}

/**
 * Evaluate alarm level for a device based on its dynamic thresholds.
 * Thresholds are evaluated from highest value to lowest (most dangerous first).
 * Returns the matching threshold object or null.
 */
function evaluateAlarm(deviceId, value) {
    const rule = alarmRulesMap.get(deviceId);
    if (!rule) return null;

    // Sort thresholds by value descending to match highest level first
    const sorted = [...rule.thresholds].sort(
        (a, b) => parseFloat(b.value) - parseFloat(a.value),
    );

    for (const threshold of sorted) {
        const thresholdValue = parseFloat(threshold.value);
        let matched = false;

        switch (threshold.operator) {
            case ">=":
                matched = value >= thresholdValue;
                break;
            case ">":
                matched = value > thresholdValue;
                break;
            case "<=":
                matched = value <= thresholdValue;
                break;
            case "<":
                matched = value < thresholdValue;
                break;
            case "==":
                matched = value === thresholdValue;
                break;
        }

        if (matched) return threshold;
    }

    // If nothing matched any defined rules (e.g. value drops below all thresholds),
    // it means it's in a safe state. We return a fallback entry.
    // Note: This label is internal only — the UI uses `isFallback` flag, not the label name.
    return {
        label: "Safe",
        value: value,
        operator: "fallback",
        color: "#22c55e",
    };
}

/**
 * Check alarm state change and emit/log if changed.
 * Uses SMART COOLDOWN: escalations (higher threshold value) always fire immediately,
 * de-escalations (lower threshold value or safe fallback) are suppressed during cooldown.
 * Severity is based purely on the numeric threshold value, so label names are irrelevant.
 */
async function checkAlarm(deviceId, deviceName, value, unit) {
    const result = evaluateAlarm(deviceId, value);
    if (!result) return;

    const previousLevel = deviceAlarmState.get(deviceId);
    const currentLevel = result.label;

    // Only fire on state change
    if (currentLevel === previousLevel) {
        logger.info(
            `ℹ️ [Trace: Alarm] State unchanged for ${deviceName}: remains at '${currentLevel}'`,
        );
        return;
    }

    const rule = alarmRulesMap.get(deviceId);

    // SMART COOLDOWN LOGIC (label-agnostic, purely numeric):
    // Fallback (safe state) has thresholdValue = 0, defined thresholds use their actual value.
    const currentThresholdValue =
        result.operator === "fallback" ? 0 : parseFloat(result.value);
    const prevState = deviceAlarmState.get(`${deviceId}_thresholdValue`) || 0;
    const isEscalation = currentThresholdValue > prevState;

    const isSafeState = result.operator === "fallback";
    const now = Date.now();
    const cooldownUntil = deviceCooldowns.get(deviceId) || 0;

    // ALARM TRIGGER CONDITIONS:
    // 1. If it's an escalation (higher threshold) → FIRE (Bypass cooldown)
    // 2. If it's returning to 'Safe' state → FIRE (Bypass cooldown)
    // 3. If cooldown has expired → FIRE
    // Otherwise → SUPPRESS (Still in danger zone but didn't get worse, or just jitter)
    if (!isEscalation && !isSafeState && now < cooldownUntil) {
        logger.warn(
            `⚠️ [Trace: Alarm] Suppressed for ${deviceName}: Cooldown active (wait ${Math.round((cooldownUntil - now) / 1000)}s)`,
        );
        return;
    }

    // Apply / reset cooldown window
    if (rule && rule.cooldown_seconds > 0) {
        deviceCooldowns.set(deviceId, now + rule.cooldown_seconds * 1000);
    }

    deviceAlarmState.set(deviceId, currentLevel);
    deviceAlarmState.set(`${deviceId}_thresholdValue`, currentThresholdValue);

    // Build dynamic message from user template or use default
    let message = `${deviceName}: ${value} ${unit} → ${currentLevel}`;
    if (rule && rule.message_template) {
        message = rule.message_template
            .replace(/:device/g, deviceName)
            .replace(/:value/g, value)
            .replace(/:unit/g, unit)
            .replace(/:level/g, currentLevel);
    }

    if (isSafeState) {
        logger.info(
            `✅ SAFE [${deviceName}] value=${value} ${unit} — returned below all thresholds`,
        );
    } else {
        logger.info(`🔔 ALARM [${currentLevel}] ${message}`);
    }

    // Emit to WebSocket for real-time toast
    // SOP Requires: 'Return to Safe' MUST be fired immediately so mobile app can clear/update UI.
    if (socketClient?.connected) {
        socketClient.emit("alarm_data", {
            deviceId,
            deviceName,
            value,
            unit,
            alarmLevel: currentLevel,
            color: result.color,
            message,
            isFallback: isSafeState,
            timestamp: new Date().toISOString(),
        });
    }

    // Safe state: DO NOT log to database (prevent DB spam)
    // Only actual threshold violations should be recorded.
    if (isSafeState) {
        return;
    }

    // Log to database via API (this triggers the Laravel Observer -> FCM Push)
    try {
        await apiRequest.post("/alarm-logs", {
            device_id: deviceId,
            alarm_level: currentLevel,
            value: value,
            message: message,
        });
        logger.info(`💾 Alarm successfully saved to DB for device ${deviceId}`);
    } catch (error) {
        logger.error("❌ Failed to log alarm:", error.message);
    }
}

async function handleMQTTMessage(topic, message) {
    if (isShuttingDown) return;

    const nodes = topicDeviceMap.get(topic);
    if (!nodes || nodes.length === 0) {
        logger.warn(`⚠️ No nodes mapped to topic: ${topic}`);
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

    for (const node of nodes) {
        // Validation 1: Check Filter Key/Value
        if (node.filterKey && node.filterValue) {
            // Only object payloads can be filtered
            if (typeof payload !== "object" || payload === null) {
                logger.warn(
                    `⚠️ [Trace: Filter] Payload not an object, skipping Node ${node.nodeName}`,
                );
                continue; // Skip node since payload cannot satisfy filter
            }

            // Extract the value at the filterKey path explicitly without Float parsing
            const extractedFilterValue = node.filterKey
                .split(".")
                .reduce((obj, key) => {
                    if (obj === null || obj === undefined) return undefined;
                    return obj[key];
                }, payload);

            // Validate value using loose equal string casting
            if (
                extractedFilterValue === undefined ||
                extractedFilterValue === null
            ) {
                logger.warn(
                    `⚠️ [Trace: Filter] Key '${node.filterKey}' not found in payload, skipping Node ${node.nodeName}`,
                );
                continue; // Skip node since filter key is missing in payload
            }

            if (String(extractedFilterValue) !== String(node.filterValue)) {
                logger.warn(
                    `⚠️ [Trace: Filter] Mismatch for Node ${node.nodeName}: ${extractedFilterValue} != ${node.filterValue}`,
                );
                continue; // Skip node, filter didn't match
            }
        }

        // Feature 1: Process Sensors belonging to the filtered Node
        for (const device of node.devices) {
            const value = extractValue(payload, device.value_path);

            if (value === null || isNaN(value)) {
                logger.warn(
                    `⚠️ [Trace: Parse] Failed to extract numeric value for ${device.name} using path '${device.value_path}'`,
                );
                continue;
            }

            // Evaluate current alarm state for this value (for real-time badge display)
            const alarmResult = evaluateAlarm(device.id, value);

            // Build enriched payload for WebSocket and API
            const enrichedPayload = {
                nodeId: node.nodeId,
                nodeName: node.nodeName,
                deviceId: device.id,
                deviceName: device.name,
                value: value,
                unit: device.unit,

                receivedAt: timestamp,
                // Real-time alarm info for badge (always present, not gated by cooldown)
                alarmLevel: alarmResult ? alarmResult.label : null,
                alarmColor: alarmResult ? alarmResult.color : null,
                isFallback: alarmResult
                    ? alarmResult.operator === "fallback"
                    : true,
            };

            // Send to API for logging (Throttled per 2 minutes)
            const now = Date.now();
            const lastLog = lastDbLogMap.get(device.id) || 0;

            if (now - lastLog >= DB_LOG_INTERVAL) {
                sendDataToAPI({ device_id: device.id, value: value });
                lastDbLogMap.set(device.id, now);
            }

            // Forward to WebSocket
            if (socketClient?.connected) {
                // Tampilkan log ke terminal agar transparan bahwa data ini berhasil diolah
                logger.info(
                    `📡 [${node.nodeName}] ${device.name}: ${value} ${device.unit}`,
                );
                socketClient.emit("mqtt_data", enrichedPayload);
                lastMessageTime = Date.now();
            } else {
                logger.warn(
                    `⚠️ WebSocket disconnected, dropped message for sensor ${device.name}`,
                );
            }

            // Feature 2: Alarm Evaluation (state-change only)
            checkAlarm(device.id, device.name, value, device.unit);
        }
    }
}

async function sendDataToAPI(dataBuffer) {
    try {
        const response = await apiRequest.post("/device-readings", dataBuffer);

        if (response.status === 200 || response.status === 201) {
            logger.info(
                `💾 Reading successfully saved to DB (Device: ${dataBuffer.device_id}, Value: ${dataBuffer.value})`,
            );
            return true;
        } else {
            logger.error(`❌ API returned status: ${response.status}`);
            return false;
        }
    } catch (error) {
        logger.error("❌ Failed to send data to API:", error.message);

        // Log detail error untuk debugging
        if (error.response) {
            logger.error(`API Error Status: ${error.response.status}`);
            logger.error(`API Error Data:`, error.response.data);
        } else if (error.request) {
            logger.error("No response received from API");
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
        logger.info(`✅ MQTT Connected to ${connectUrl}`);
        logger.info(`📡 Client ID: ${config.clientId}`);
        await logConnectionEvent(
            "mqtt",
            "connected",
            `Connected to ${connectUrl}`,
            { clientId: config.clientId },
        );

        // Load subscriptions dynamically from API
        await loadSubscriptions();
    });

    mqttClient.on("error", (error) => {
        logger.error("❌ MQTT Error:", error.message);
        logConnectionEvent("mqtt", "error", error.message);
    });

    mqttClient.on("reconnect", () => {
        logger.info("🔄 MQTT Reconnecting...");
        logConnectionEvent(
            "mqtt",
            "reconnecting",
            "Attempting to reconnect to MQTT broker",
        );
    });

    mqttClient.on("offline", () => {
        logger.info("📴 MQTT Offline");
        logConnectionEvent("mqtt", "offline", "MQTT client went offline");
    });

    mqttClient.on("message", handleMQTTMessage);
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
        logConnectionEvent(
            "mqtt",
            "error",
            `WebSocket connection error: ${error.message}`,
        );
    });

    socketClient.on("disconnect", (reason) => {
        logger.info(`📴 WebSocket Disconnected: ${reason}`);
        logConnectionEvent(
            "mqtt",
            "disconnected",
            `WebSocket disconnected: ${reason}`,
        );
    });

    socketClient.on("reconnect", (attemptNumber) => {
        logger.info(`🔄 WebSocket Reconnected after ${attemptNumber} attempts`);
        logConnectionEvent(
            "mqtt",
            "connected",
            `WebSocket reconnected after ${attemptNumber} attempts`,
        );
    });

    // Hot reload: When admin adds/edits/deletes a device, reload subscriptions + alarm rules
    socketClient.on("reload_subscriptions", async () => {
        logger.info("🔄 Received reload_subscriptions signal, refreshing...");
        await loadSubscriptions();
        await loadAlarmRules();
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
            0,
        );

        logger.info(
            `🏥 Status: MQTT ${mqttStatus} | WS ${wsStatus} | Topics: ${topicCount} | Devices: ${deviceCount} | Last: ${lastMsg}`,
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

    // Close MQTT
    if (mqttClient) {
        mqttClient.end(false, () => {
            logger.info("✅ MQTT closed");
        });
    }

    // Close WebSocket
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
logger.info("🚀 Starting MQTT-WebSocket Bridge (Dynamic Mode)...");
logConnectionEvent("mqtt", "started", "MQTT-WebSocket Bridge service starting");
initMQTT();
initWebSocket();
startHealthCheck();

// Load alarm rules after a short delay to ensure connections are ready
setTimeout(() => loadAlarmRules(), 3000);
