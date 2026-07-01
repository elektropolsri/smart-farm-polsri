import winston from 'winston';
import DailyRotateFile from 'winston-daily-rotate-file';

const { combine, timestamp, printf, colorize } = winston.format;

// Format Timestamp WIB (Waktu Indonesia Barat)
const wibTimestamp = timestamp({
    format: () => {
        return new Date().toLocaleString("id-ID", { timeZone: "Asia/Jakarta", hour12: false }) + " WIB";
    }
});

// Log string format
const customFormat = printf(({ level, message, timestamp }) => {
    return `[${timestamp}] ${level}: ${message}`;
});

export const logger = winston.createLogger({
    level: 'info',
    format: combine(wibTimestamp, customFormat),
    transports: [
        // 1. Terminal / Console (with colors)
        new winston.transports.Console({
            format: combine(colorize(), customFormat)
        }),
        // 2. File: All Logs
        new DailyRotateFile({
            filename: 'logs/modbus-combined-%DATE%.log',
            datePattern: 'YYYY-MM-DD',
            zippedArchive: true,
            maxSize: '20m',
            maxFiles: '14d' // Keep for 14 days
        }),
        // 3. File: Errors Only
        new DailyRotateFile({
            level: 'error',
            filename: 'logs/modbus-error-%DATE%.log',
            datePattern: 'YYYY-MM-DD',
            zippedArchive: true,
            maxSize: '20m',
            maxFiles: '30d' // Keep for 30 days
        })
    ]
});
