/**
 * Shared API Utilities for IoT Middleware Drivers.
 *
 * Provides a factory for creating an axios API client, a connection event
 * logger, and a throttled device-reading sender.
 *
 * Usage:
 *   import { createApiClient, createConnectionLogger, createDataSender } from '../shared/api.js';
 *   const apiRequest = createApiClient();
 *   const logConnectionEvent = createConnectionLogger(apiRequest, logger);
 *   const sendDataToAPI = createDataSender(apiRequest, logger);
 */

import axios from "axios";

/**
 * Create a configured axios instance for the Laravel API.
 * Reads APP_URL and MQTT_SERVICE_API_KEY from process.env.
 */
export function createApiClient() {
    const API_KEY = process.env.MQTT_SERVICE_API_KEY;

    return axios.create({
        baseURL: process.env.APP_URL + "/api",
        headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            "X-API-Key": API_KEY,
        },
    });
}

/**
 * Create a connection event logger function.
 * Fire-and-forget — failures are logged locally but never block the main flow.
 *
 * @param {import('axios').AxiosInstance} apiRequest
 * @param {import('winston').Logger} logger
 * @returns {(service: string, event: string, message: string, metadata?: object) => Promise<void>}
 */
export function createConnectionLogger(apiRequest, logger) {
    return async function logConnectionEvent(service, event, message, metadata = null) {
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
    };
}

/**
 * Create a device-reading sender function.
 * Sends sensor data to the Laravel API for persistence.
 *
 * @param {import('axios').AxiosInstance} apiRequest
 * @param {import('winston').Logger} logger
 * @returns {(dataBuffer: { device_id: number, value: number, raw_timestamp?: number }) => Promise<boolean>}
 */
export function createDataSender(apiRequest, logger) {
    return async function sendDataToAPI(dataBuffer) {
        try {
            const response = await apiRequest.post("/device-readings", dataBuffer);

            if (response.status === 200 || response.status === 201) {
                logger.info(
                    `💾 Reading saved to DB (Device: ${dataBuffer.device_id}, Value: ${dataBuffer.value})`,
                );
                return true;
            } else {
                logger.error(`❌ API returned status: ${response.status}`);
                return false;
            }
        } catch (error) {
            logger.error("❌ Failed to send data to API: " + error.message);

            if (error.response) {
                logger.error(`API Error Status: ${error.response.status}`);
                if (error.response.data) {
                    logger.error(`API Error Data: ${JSON.stringify(error.response.data)}`);
                }
            } else if (error.request) {
                logger.error("No response received from API");
            }

            return false;
        }
    };
}
