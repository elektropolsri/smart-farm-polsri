import { Server } from "socket.io";
import { createServer } from "http";
import express from "express";
import axios from "axios";
import dotenv from "dotenv";
dotenv.config({ path: "../../.env" });

import { logger } from "./utils/logger.js";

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
async function logConnectionEvent(event, message, metadata = null) {
    try {
        await apiRequest.post("/connection-logs", {
            service: "websocket",
            event,
            message,
            metadata,
        });
    } catch (err) {
        logger.warn(`⚠️ Failed to log connection event: ${err.message}`);
    }
}

const app = express();
const server = createServer(app);
const io = new Server(server, {
    cors: {
        origin: true,
        methods: ["GET", "POST"],
        credentials: true
    },
});

// Store latest data per device (keyed by deviceId)
const latestData = new Map();

let messageStats = {
    total: 0,
    lastReceived: null,
};

// WebSocket Authentication Middleware
io.use(async (socket, next) => {
    try {
        const token = socket.handshake.auth?.token;
        const apiKey = socket.handshake.auth?.apiKey;
        const cookie = socket.handshake.headers?.cookie;

        // 1. Internal Services Authentication (Drivers)
        if (apiKey && apiKey === API_KEY) {
            socket.data.isInternal = true;
            return next();
        }

        // 2. Client Authentication (Mobile via JWT, Web via Session Cookie)
        if (token || cookie) {
            const headers = { 
                Accept: "application/json",
                Referer: process.env.APP_URL,
                Origin: process.env.APP_URL
            };
            if (token) headers.Authorization = `Bearer ${token}`;
            if (cookie) {
                headers.Cookie = cookie;
                logger.debug(`[Auth] Proxying cookie: ${cookie.substring(0, 50)}...`);
            }

            const response = await axios.get(process.env.APP_URL + "/api/auth/user", {
                headers,
                timeout: 5000
            });
            
            if (response.data && response.data.user) {
                socket.data.user = response.data.user;
                return next();
            }
        }
        
        return next(new Error("Authentication error: Invalid or missing token/cookie"));
    } catch (err) {
        logger.warn(`⚠️ Authentication failed for socket ${socket.id}: ${err.message}`);
        return next(new Error("Authentication error"));
    }
});

io.on("connection", (socket) => {
    logger.info(`🔌 Client connected: ${socket.id}`);
    logConnectionEvent("connected", `Client connected: ${socket.id}`, {
        socketId: socket.id,
        totalClients: io.engine.clientsCount,
    });

    // Send latest data to newly connected clients
    if (latestData.size > 0) {
        latestData.forEach((data) => {
            socket.emit("sensor_data", data);
        });
    }

    // Handle sensor data from driver bridges (MQTT, Modbus, etc.)
    socket.on("driver_data", (data) => {
        messageStats.total++;
        messageStats.lastReceived = new Date().toISOString();

        if (!data || typeof data !== "object" || !data.deviceId) {
            logger.warn(
                `⚠️ [Trace: WebSocket] Dropped invalid driver_data payload`,
            );
            return;
        }

        // Store latest data keyed by deviceId
        latestData.set(data.deviceId, {
            ...data,
        });

        // Broadcast to all frontend clients
        socket.broadcast.emit("sensor_data", data);
    });

    // Handle alarm data from driver bridges (MQTT, Modbus, etc.)
    socket.on("alarm_data", (data) => {
        if (!data || typeof data !== "object" || !data.deviceId) {
            logger.warn(
                `⚠️ [Trace: WebSocket] Dropped invalid alarm_data payload`,
            );
            return;
        }

        logger.info(
            `🔔 Alarm broadcast: [${data.alarmLevel}] ${data.deviceName}: ${data.value} ${data.unit}`,
        );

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
        logConnectionEvent(
            "disconnected",
            `Client disconnected: ${socket.id} (${reason})`,
            { socketId: socket.id, reason },
        );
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
    logger.info(`🚀 WebSocket Server running on port ${PORT}`);
    logConnectionEvent("started", `WebSocket Server started on port ${PORT}`, {
        port: PORT,
    });
});

server.on("error", (error) => {
    logger.error(`❌ WebSocket Server Error: ${error.message}`);
    logConnectionEvent("error", `Server error: ${error.message}`);
});

// Graceful shutdown
async function shutdown() {
    logger.info("🛑 Shutting down WebSocket Server...");
    await logConnectionEvent("shutdown", "Service shutting down gracefully");

    io.close(() => {
        logger.info("✅ WebSocket connections closed");
        server.close(() => {
            logger.info("✅ HTTP Server closed");
            process.exit(0);
        });
    });
}

process.on("SIGINT", shutdown);
process.on("SIGTERM", shutdown);
process.on("uncaughtException", (error) => {
    logger.error("💥 Uncaught Exception:", error.message);
    logConnectionEvent("error", `Uncaught Exception: ${error.message}`).then(
        () => shutdown(),
    );
});
process.on("unhandledRejection", (reason) => {
    logger.error("💥 Unhandled Rejection:", reason);
    logConnectionEvent("error", `Unhandled Rejection: ${reason}`).then(() =>
        shutdown(),
    );
});
