import ModbusRTU from "modbus-serial";
import { io } from "socket.io-client";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

import { logger } from "./utils/logger.js";
import { createApiClient, createConnectionLogger, createDataSender } from "../shared/api.js";
import { createAlarmEngine } from "../shared/alarm.js";
import { applyFormula } from "../shared/formula.js";

let isShuttingDown = false;
let socketClient = null;
let lastMessageTime = null;

// Modbus connection pool: nodeId -> { client, intervalId, config }
let modbusConnections = new Map();

// Device mapping cache: nodeId -> { node config + devices[] }
let nodeConfigMap = new Map();
let lastDbLogMap = new Map(); // Track last DB log per sensor to throttle logging

// Configuration Constants
const DB_LOG_INTERVAL =
    (parseInt(process.env.DB_LOG_INTERVAL_SECONDS) || 120) * 1000;
const HEALTH_CHECK_INTERVAL = 30000;

// ─── Shared Module Initialization ────────────────────────────────────

const apiRequest = createApiClient();
const logConnectionEvent = createConnectionLogger(apiRequest, logger);
const sendDataToAPI = createDataSender(apiRequest, logger);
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
            apiKey: process.env.MQTT_SERVICE_API_KEY
        }
    },
};

// ─── Modbus Utilities ────────────────────────────────────────────────

/**
 * Apply scale/data-type conversion to raw Modbus register value.
 * Supports INT16, UINT16 (single register) and FLOAT32 (two registers, configurable byte order).
 *
 * Byte Order Options for FLOAT32:
 *   ABCD = Big-Endian (default, most common)
 *   DCBA = Little-Endian
 *   CDAB = Mid-Big / Word Swap
 *   BADC = Mid-Little / Byte Swap
 */
function convertRegisterValue(rawRegisters, startIndex, dataType, scale, byteOrder) {
    let rawValue;

    switch (dataType) {
        case "FLOAT32": {
            const regHi = rawRegisters[startIndex];
            const regLo = rawRegisters[startIndex + 1];
            const buf = Buffer.alloc(4);

            switch (byteOrder || "ABCD") {
                case "ABCD": // Big-Endian (default)
                    buf.writeUInt16BE(regHi, 0);
                    buf.writeUInt16BE(regLo, 2);
                    rawValue = buf.readFloatBE(0);
                    break;
                case "DCBA": // Little-Endian
                    buf.writeUInt16BE(regHi, 0);
                    buf.writeUInt16BE(regLo, 2);
                    rawValue = buf.readFloatLE(0);
                    break;
                case "CDAB": // Mid-Big / Word Swap
                    buf.writeUInt16BE(regLo, 0);
                    buf.writeUInt16BE(regHi, 2);
                    rawValue = buf.readFloatBE(0);
                    break;
                case "BADC": // Mid-Little / Byte Swap
                    buf.writeUInt16BE(regLo, 0);
                    buf.writeUInt16BE(regHi, 2);
                    rawValue = buf.readFloatLE(0);
                    break;
                default:
                    buf.writeUInt16BE(regHi, 0);
                    buf.writeUInt16BE(regLo, 2);
                    rawValue = buf.readFloatBE(0);
            }
            break;
        }
        case "UINT16":
            // Unsigned 16-bit: range 0 – 65535
            rawValue = rawRegisters[startIndex] & 0xFFFF;
            break;
        case "INT16":
        default:
            // Signed 16-bit: range -32768 – 32767
            rawValue = rawRegisters[startIndex] > 32767
                ? rawRegisters[startIndex] - 65536
                : rawRegisters[startIndex];
            break;
    }

    const scaledValue = rawValue * (scale || 1);
    // Hapus sisa pecahan aneh Javascript (contoh: 11.7000000001 menjadi 11.7)
    return parseFloat(scaledValue.toFixed(4));
}

// ─── Modbus Polling Core ─────────────────────────────────────────────

/**
 * Fetch Modbus node configurations from Laravel API.
 * Expected endpoint: GET /api/modbus-subscriptions
 * Returns nodes with protocol_type='MODBUS_TCP' and their devices.
 */
async function loadModbusConfig() {
    try {
        logger.info("📡 Fetching Modbus configurations from API...");
        const { data } = await apiRequest.get("/modbus-subscriptions", {
            timeout: 10000,
        });

        const { nodes } = data;
        const newMap = new Map();
        let totalDevicesLoaded = 0;

        for (const node of nodes) {
            if (!node.modbus_ip || !node.modbus_port) {
                logger.warn(`⚠️ Skipping node ${node.name}: missing IP/Port config`);
                continue;
            }

            newMap.set(node.id, {
                nodeId: node.id,
                nodeName: node.name,
                modbusIp: node.modbus_ip,
                modbusPort: node.modbus_port,
                modbusUnitId: node.modbus_unit_id || 1,
                pollingInterval: node.modbus_polling_interval || 3000,
                devices: node.devices.map((device) => ({
                    id: device.id,
                    name: device.name,
                    unit: device.unit,
                    registerAddress: device.modbus_register_address ?? 0,
                    registerType: device.modbus_register_type || "HOLDING_REGISTER",
                    dataType: device.modbus_data_type || "INT16",
                    byteOrder: device.modbus_byte_order || "ABCD",
                    scale: device.modbus_scale ?? 1,
                    value_formula: device.value_formula,
                    display_decimals: device.display_decimals,
                })),
            });

            totalDevicesLoaded += node.devices.length;
        }

        nodeConfigMap = newMap;
        logger.info(
            `✅ Loaded ${nodes.length} Modbus nodes with ${totalDevicesLoaded} sensors.`,
        );

        // Reconcile connections: tear down removed nodes, start new ones
        await reconcileConnections();
    } catch (error) {
        logger.error("❌ Failed to load Modbus config: " + error.message);
    }
}

/**
 * Reconcile active Modbus connections with latest config.
 * - Stop polling for nodes that were removed.
 * - Start polling for newly added nodes.
 * - Restart polling for nodes whose connection params changed.
 */
async function reconcileConnections() {
    // 1. Remove connections for nodes no longer in config
    for (const [nodeId, conn] of modbusConnections) {
        if (!nodeConfigMap.has(nodeId)) {
            logger.info(`🔕 Tearing down Modbus connection for removed node #${nodeId}`);
            clearInterval(conn.intervalId);
            try { conn.client.close(() => {}); } catch {}
            modbusConnections.delete(nodeId);
        }
    }

    // 2. Start or restart connections for current config
    for (const [nodeId, config] of nodeConfigMap) {
        const existing = modbusConnections.get(nodeId);

        // Check if connection params changed
        const needsRestart = existing && (
            existing.config.modbusIp !== config.modbusIp ||
            existing.config.modbusPort !== config.modbusPort ||
            existing.config.modbusUnitId !== config.modbusUnitId ||
            existing.config.pollingInterval !== config.pollingInterval
        );

        if (existing && !needsRestart) {
            // Connection exists and params unchanged — just update device mappings
            existing.config = config;
            continue;
        }

        // Tear down old connection if restarting
        if (existing) {
            clearInterval(existing.intervalId);
            try { existing.client.close(() => {}); } catch {}
            modbusConnections.delete(nodeId);
        }

        // Start new connection
        await startModbusConnection(nodeId, config);
    }
}

/**
 * Establish a Modbus TCP connection and start polling for a single node.
 */
async function startModbusConnection(nodeId, config) {
    const client = new ModbusRTU();

    try {
        await client.connectTCP(config.modbusIp, { port: config.modbusPort });
        client.setID(config.modbusUnitId);
        client.setTimeout(5000);

        logger.info(
            `✅ Modbus connected: ${config.nodeName} @ ${config.modbusIp}:${config.modbusPort} (Unit ${config.modbusUnitId})`,
        );

        await logConnectionEvent(
            "modbus",
            "connected",
            `Connected to ${config.nodeName} at ${config.modbusIp}:${config.modbusPort}`,
            { nodeId, unitId: config.modbusUnitId },
        );

        // Start polling loop
        const intervalId = setInterval(() => {
            if (!isShuttingDown) {
                pollNode(nodeId);
            }
        }, config.pollingInterval);

        modbusConnections.set(nodeId, { client, intervalId, config });

        // First immediate poll
        pollNode(nodeId);
    } catch (err) {
        logger.error(
            `❌ Failed to connect Modbus node ${config.nodeName} @ ${config.modbusIp}:${config.modbusPort}: ${err.message}`,
        );
        await logConnectionEvent(
            "modbus",
            "error",
            `Failed to connect to ${config.nodeName}: ${err.message}`,
            { nodeId, ip: config.modbusIp, port: config.modbusPort },
        );
    }
}

/**
 * Poll all registers for a given node and process the data.
 */
async function pollNode(nodeId) {
    const conn = modbusConnections.get(nodeId);
    if (!conn) return;

    const config = conn.config;
    const client = conn.client;

    if (!client.isOpen) {
        logger.warn(`⚠️ Modbus connection closed for ${config.nodeName}, attempting reconnect...`);
        // Remove stale connection and try to re-establish
        clearInterval(conn.intervalId);
        modbusConnections.delete(nodeId);
        await startModbusConnection(nodeId, config);
        return;
    }

    const timestamp = new Date().toISOString();

    for (const device of config.devices) {
        try {
            const registerCount = device.dataType === "FLOAT32" ? 2 : 1;
            let data;

            if (device.registerType === "INPUT_REGISTER") {
                data = await client.readInputRegisters(device.registerAddress, registerCount);
            } else {
                data = await client.readHoldingRegisters(device.registerAddress, registerCount);
            }

            const rawValue = convertRegisterValue(data.data, 0, device.dataType, device.scale, device.byteOrder);
            const value = applyFormula(rawValue, device.value_formula);

            if (value === null || isNaN(value)) {
                logger.warn(`⚠️ [Trace: Parse] Invalid or uncomputable value for ${device.name} at register ${device.registerAddress}`);
                continue;
            }

            // Evaluate current alarm state for real-time badge display
            const alarmResult = alarm.evaluate(device.id, value);

            const enrichedPayload = {
                nodeId: config.nodeId,
                nodeName: config.nodeName,
                deviceId: device.id,
                deviceName: device.name,
                value: value,
                unit: device.unit,
                receivedAt: timestamp,
                alarmLevel: alarmResult ? alarmResult.label : null,
                alarmColor: alarmResult ? alarmResult.color : null,
                isFallback: alarmResult ? alarmResult.operator === "fallback" : true,
                displayDecimals: device.display_decimals,
            };

            // Throttled DB logging
            const now = Date.now();
            const lastLog = lastDbLogMap.get(device.id) || 0;
            if (now - lastLog >= DB_LOG_INTERVAL) {
                sendDataToAPI({ device_id: device.id, value: value });
                lastDbLogMap.set(device.id, now);
            }

            // Forward to WebSocket
            if (socketClient?.connected) {
                logger.info(`📡 [${config.nodeName}] ${device.name}: ${value} ${device.unit}`);
                socketClient.emit("driver_data", enrichedPayload);
                lastMessageTime = Date.now();
            } else {
                logger.warn(`⚠️ WebSocket disconnected, dropped message for sensor ${device.name}`);
            }

            // Alarm Evaluation (state-change only)
            alarm.check(device.id, device.name, value, device.unit, socketClient, device.display_decimals);
        } catch (err) {
            logger.error(
                `❌ Poll error [${config.nodeName}/${device.name}] register ${device.registerAddress}: ${err.message}`,
            );
        }
    }
}

// ─── WebSocket Connection ────────────────────────────────────────────

function initWebSocket() {
    socketClient = io(wsConfig.url, wsConfig.options);

    socketClient.on("connect", () => {
        logger.info(`✅ WebSocket Connected to ${wsConfig.url}`);
        logger.info(`🆔 Socket ID: ${socketClient.id}`);
        logConnectionEvent(
            "modbus",
            "connected",
            `WebSocket bridge connected to ${wsConfig.url}`,
            { socketId: socketClient.id },
        );
    });

    socketClient.on("connect_error", (error) => {
        logger.error("❌ WebSocket Error: " + error.message);
        logConnectionEvent(
            "modbus",
            "error",
            `WebSocket connection error: ${error.message}`,
        );
    });

    socketClient.on("disconnect", (reason) => {
        logger.info(`📴 WebSocket Disconnected: ${reason}`);
        logConnectionEvent("modbus", "disconnected", `WebSocket disconnected: ${reason}`);
    });

    socketClient.on("reconnect", (attemptNumber) => {
        logger.info(`🔄 WebSocket Reconnected after ${attemptNumber} attempts`);
        logConnectionEvent(
            "modbus",
            "connected",
            `WebSocket reconnected after ${attemptNumber} attempts`,
        );
    });

    // Hot reload: When admin adds/edits/deletes a device, reload config + alarm rules
    socketClient.on("reload_subscriptions", async () => {
        logger.info("🔄 Received reload_subscriptions signal, refreshing...");
        await loadModbusConfig();
        await alarm.loadRules();
    });
}

// ─── Health Monitoring ───────────────────────────────────────────────

function startHealthCheck() {
    setInterval(() => {
        const wsStatus = socketClient?.connected ? "✅" : "❌";
        const lastMsg = lastMessageTime
            ? `${Math.round((Date.now() - lastMessageTime) / 1000)}s ago`
            : "Never";
        const nodeCount = modbusConnections.size;
        const deviceCount = Array.from(nodeConfigMap.values()).reduce(
            (sum, node) => sum + node.devices.length,
            0,
        );

        const connectedNodes = Array.from(modbusConnections.values())
            .filter((c) => c.client.isOpen).length;

        logger.info(
            `🏥 Status: WS ${wsStatus} | Nodes: ${connectedNodes}/${nodeCount} | Devices: ${deviceCount} | Last: ${lastMsg}`,
        );
    }, HEALTH_CHECK_INTERVAL);
}

// ─── Graceful Shutdown ───────────────────────────────────────────────

async function shutdown() {
    logger.info("🛑 Shutting down...");
    isShuttingDown = true;

    await logConnectionEvent("modbus", "shutdown", "Service shutting down gracefully");

    // Close all Modbus connections
    for (const [nodeId, conn] of modbusConnections) {
        clearInterval(conn.intervalId);
        try {
            conn.client.close(() => {
                logger.info(`✅ Modbus connection closed for node #${nodeId}`);
            });
        } catch {}
    }
    modbusConnections.clear();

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
    logger.error("💥 Uncaught Exception: " + error.message);
    shutdown();
});
process.on("unhandledRejection", (reason) => {
    logger.error("💥 Unhandled Rejection: " + reason);
    shutdown();
});

// ─── Bootstrap ───────────────────────────────────────────────────────

logger.info("🚀 Starting Modbus TCP Client (Dynamic Mode)...");
logConnectionEvent("modbus", "started", "Modbus TCP Client service starting");
initWebSocket();
startHealthCheck();

// Load config after a short delay to ensure WebSocket is ready
setTimeout(async () => {
    await loadModbusConfig();
    await alarm.loadRules();
}, 2000);
