import { randomUUID } from "node:crypto";
import { extractNpk } from "./npk.mjs";

export function createFertilizerSender(apiRequest, logger, interval = 120000) {
    const states = new Map();

    return async function sendFertilizerNpk(
        nodeId, topic, payload, receivedAt, retained = false
    ) {
        if (retained) return;

        const npk = extractNpk(topic, payload);
        if (!npk) return;

        if (!states.has(nodeId)) {
            states.set(nodeId, {
                busy: false,
                nextAt: 0,
                pending: null,
                attempts: 0
            });
        }

        const state = states.get(nodeId);

        if (state.busy || Date.now() < state.nextAt) return;

        if (!state.pending) {
            state.pending = {
                sample_key: randomUUID(),
                node_id: nodeId,
                n: npk.n,
                p: npk.p,
                k: npk.k,
                received_at: receivedAt
            };

            state.attempts = 0;
        }

        state.busy = true;
        state.attempts++;

        try {
            const response = await apiRequest.post(
                "/fertilizer-measurements",
                state.pending,
                {
                    timeout: 150000,
                    maxRedirects: 0
                }
            );

            if (response.data?.success !== true) {
                throw new Error("Penyimpanan NPK gagal.");
            }

            logger.info(`[Fuzzy] ${npk.sensor_code}: Kelapa dan Karet tersimpan`);

            state.pending = null;
            state.nextAt = Date.now() + interval;

        } catch (error) {
            logger.warn(`[Fuzzy] ${npk.sensor_code}: ${error.message}`);

            const status = error.response?.status;

            if (
                state.attempts >= 3 ||
                (status >= 400 && status < 500 && status !== 408 && status !== 429)
            ) {
                state.pending = null;
                logger.warn("[Fuzzy] Pengukuran belum tersimpan.");
            }

            state.nextAt = Date.now() + 15000;

        } finally {
            state.busy = false;
        }
    };
}