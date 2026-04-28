import { Server } from "socket.io";
import { createServer } from "http";
import express from "express";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

import { logger } from './utils/logger.js';


const app = express();
const server = createServer(app);
const io = new Server(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"],
    },
});

// Store latest data per device (keyed by deviceId)
const latestData = new Map();

let messageStats = {
    total: 0,
    lastReceived: null,
};

io.on("connection", (socket) => {
    logger.info(`🔌 Client connected: ${socket.id}`);

    // Send latest data to newly connected clients
    if (latestData.size > 0) {
        latestData.forEach((data) => {
            socket.emit("sensor_data", data);
        });
    }

    // Handle MQTT data from bridge
    socket.on("mqtt_data", (data) => {
        messageStats.total++;
        messageStats.lastReceived = new Date().toISOString();

        if (!data || typeof data !== "object" || !data.deviceId) {
            logger.warn(`⚠️ [Trace: WebSocket] Dropped invalid mqtt_data payload`);
            return;
        }

        // Store latest data keyed by deviceId
        latestData.set(data.deviceId, {
            ...data,
        });

        // Broadcast to all frontend clients
        socket.broadcast.emit("sensor_data", data);
    });

    // Handle alarm data from mqtt_client bridge
    socket.on("alarm_data", (data) => {
        if (!data || typeof data !== "object" || !data.deviceId) {
            logger.warn(`⚠️ [Trace: WebSocket] Dropped invalid alarm_data payload`);
            return;
        }

        logger.info(`🔔 Alarm broadcast: [${data.alarmLevel}] ${data.deviceName}: ${data.value} ${data.unit}`);

        // Broadcast to ALL clients (including sender, so mqtt_client's own socket sees it too)
        socket.broadcast.emit("alarm_triggered", data);
    });

    // Handle reload_subscriptions signal from Laravel (via API call)
    socket.on("trigger_reload", () => {
        logger.info("🔄 Broadcasting reload_subscriptions to all clients...");
        io.emit("reload_subscriptions");
    });

    // Handle frontend client room joining
    socket.on("join_device_room", (deviceId) => {
        const roomName = `device_${deviceId}`;
        socket.join(roomName);
        logger.info(`👥 Client ${socket.id} joined room: ${roomName}`);
    });

    // Health check endpoint
    socket.on("get_stats", () => {
        socket.emit("stats", {
            totalMessages: messageStats.total,
            lastReceived: messageStats.lastReceived,
            connectedClients: io.engine.clientsCount,
            cachedDevices: latestData.size,
        });
    });

    socket.on("disconnect", (reason) => {
        logger.info(`🔌 Client disconnected: ${socket.id} (${reason})`);
    });
});

// Simple health endpoint
app.get("/health", (req, res) => {
    res.json({
        status: "ok",
        uptime: process.uptime(),
        clients: io.engine.clientsCount,
        messages: messageStats,
        cachedDevices: latestData.size,
    });
});

// Trigger reload endpoint for Laravel backend
app.post("/api/trigger-reload", (req, res) => {
    logger.info("🔄 Triggering reload from internal application...");
    io.emit("reload_subscriptions");
    res.json({ success: true, message: "Reload signal broadcasted" });
});

const PORT = process.env.WEBSOCKET_PORT || 3000;
server.listen(PORT, () => {
    logger.info(`🚀 Rainlytics WebSocket Server running on port ${PORT}`);
});
