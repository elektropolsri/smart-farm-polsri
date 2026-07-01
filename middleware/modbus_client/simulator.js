import ModbusRTU from "modbus-serial";

// Array untuk menyimpan nilai Holding Registers (alamat 0-99)
// Modbus hanya mendukung integer 16-bit (0 - 65535).
// Untuk mensimulasikan nilai desimal (seperti 35.5), kita kalikan 10 (jadi 355)
// Nanti di client, kita bagi 10 lagi.
const holdingRegisters = new Array(100).fill(0);

// Simulator State
let isRunning = true;
let baseFlowRate = 35.0; // L/min
let totalizer = 1000.0; // L
let angle = 0;

// Fungsi untuk update data simulasi (mirip seperti mqtt simulator)
function updateSimulation() {
    // 1. Simulasikan Perubahan Status Mesin (Start/Stop)
    if (Math.random() > 0.98) isRunning = !isRunning;

    // 2. Simulasikan Nilai Flow Rate (CIP1)
    if (isRunning) {
        // Normal state dengan sine wave (Pulsation)
        baseFlowRate += (Math.random() - 0.5) * 1.5;
        if (baseFlowRate < 30) baseFlowRate = 30;
        if (baseFlowRate > 40) baseFlowRate = 40;

        angle += 0.5;
        let flowRate = baseFlowRate + (Math.sin(angle) * 2) + ((Math.random() - 0.5) * 0.5);

        // Simulasi Alarm (Abnormal state)
        if (Math.random() > 0.95) {
            flowRate = Math.random() > 0.5 ? Math.random() * 20 + 80 : Math.random() * 10 + 5; // Terlalu tinggi atau terlalu rendah
        }

        // Tulis ke register 0 (FlowRate CIP1) - kalikan 10 untuk menyimpan desimal
        holdingRegisters[0] = Math.round(flowRate * 10);

        // Update Totalizer
        totalizer += (flowRate / 60) * 1; // 1 detik interval
        
        // Tulis ke register 1 (Totalizer CIP1)
        holdingRegisters[1] = Math.round(totalizer);
    } else {
        // Turun perlahan jika mesin stop
        holdingRegisters[0] = Math.round((holdingRegisters[0] / 10) * 0.8 * 10); 
    }

    console.log(`[Simulator] CIP1 Flow: ${holdingRegisters[0] / 10} L/min | Tot: ${holdingRegisters[1]} L`);
}

// Handler untuk merespon permintaan dari Modbus Client
const vector = {
    getHoldingRegister: function(addr, unitID) {
        return holdingRegisters[addr] || 0;
    },
    getMultipleHoldingRegisters: function(startAddr, length, unitID) {
        let values = [];
        for (let i = 0; i < length; i++) {
            values.push(holdingRegisters[startAddr + i] || 0);
        }
        return values;
    },
    setHoldingRegister: function(addr, value, unitID) {
        holdingRegisters[addr] = value;
    },
    setRegister: function(addr, value, unitID) {
        holdingRegisters[addr] = value;
    }
};

// Menjalankan Modbus TCP Server di port 8502 (agar tidak perlu akses root/sudo)
const serverTCP = new ModbusRTU.ServerTCP(vector, { host: "0.0.0.0", port: 8502, debug: true, unitID: 1 });

serverTCP.on("socketError", function(err) {
    console.error("Socket Error:", err);
});

console.log("=================================");
console.log("MODBUS TCP SERVER RUNNING");
console.log("Port: 8502");
console.log("Unit ID: 1");
console.log("Register 0: CIP1 FlowRate (x10)");
console.log("Register 1: CIP1 Totalizer");
console.log("=================================");

// Jalankan simulasi update data setiap 1 detik
setInterval(updateSimulation, 1000);
