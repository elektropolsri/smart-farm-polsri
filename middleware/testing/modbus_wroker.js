'use strict';

const Modbus = require('jsmodbus');
const net = require('net');
const { io } = require('socket.io-client');

// Konfigurasi
const SOCKET_SERVER_URL = 'http://localhost:3000'; // Sesuaikan dengan port server Anda
const DEVICE_NAME = 'Sparing_WWT_1';

// Inisialisasi Socket Client
const socketIo = io(SOCKET_SERVER_URL);
const socket = new net.Socket();
const client = new Modbus.client.TCP(socket);

const sensors = [
    { key: 'level_1', address: 2, min: 1.0, max: 8.0 },
    { key: 'level_2', address: 4, min: 1.0, max: 8.0 },
    { key: 'rainfall_1', address: 6, min: 0, max: 50.0 },
    { key: 'rainfall_2', address: 8, min: 0, max: 50.0 },
];

const genRand = (min, max) => parseFloat((Math.random() * (max - min) + min).toFixed(2));

async function runMonitoring() {
    let payload = {
        deviceName: DEVICE_NAME,
        timestamp: new Date().toISOString(),
        values: {},
    };

    for (const sensor of sensors) {
        try {
            const val = genRand(sensor.min, sensor.max);
            const buf = Buffer.alloc(4);
            buf.writeFloatBE(val);

            // Tulis ke Modbus Slave (Simulasi)
            await client.writeMultipleRegisters(sensor.address, buf);

            // Masukkan ke payload
            payload.values[sensor.key] = val;
        } catch (err) {
            console.error(`Gagal akses address ${sensor.address}:`, err.message);
        }
    }

    // Kirim data ke Socket Server untuk di-broadcast ke web
    socketIo.emit('driver_data', payload);
    console.log(`[${new Date().toLocaleTimeString()}] Data terkirim ke server.`);
}

socket.on('connect', () => {
    console.log('✅ Terhubung ke Modbus Slave');
    setInterval(runMonitoring, 2000); // Update setiap 2 detik
});

socket.on('error', (err) => console.error('❌ Modbus Error:', err.message));

// Mulai koneksi ke Modbus Slave
socket.connect({ host: '127.0.0.1', port: 502 });
