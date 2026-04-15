import { Server } from 'socket.io';
import { createServer } from 'http';
import express from 'express';
import dotenv from 'dotenv';
dotenv.config();

const app = express();
const server = createServer(app);
const io = new Server(server, {
    cors: { origin: '*', methods: ['GET', 'POST'] },
});

const latestData = new Map();

io.on('connection', (socket) => {
    console.log(`🔌 Client connected: ${socket.id}`);

    // Kirim data terakhir saat user baru buka web
    if (latestData.size > 0) {
        latestData.forEach((data) => socket.emit('sensor_data', data));
    }

    // Menerima data dari Worker Modbus
    socket.on('mqtt_data', (data) => {
        if (!data || !data.deviceName) return;

        console.log(`📡 Data masuk dari ${data.deviceName}:`, data.values);

        // Simpan data terbaru
        latestData.set(data.deviceName, data);

        // Broadcast ke semua browser/frontend yang terkoneksi
        io.emit('sensor_data', data);
    });

    socket.on('disconnect', () => console.log(`🔌 Client disconnected: ${socket.id}`));
});

const PORT = process.env.WEBSOCKET_PORT || 3000;
server.listen(PORT, () => {
    console.log(`🚀 WebSocket Server running on port ${PORT}`);
});
