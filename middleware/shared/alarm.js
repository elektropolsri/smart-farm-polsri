/**
 * Shared Alarm Engine for IoT Middleware Drivers.
 *
 * Single source of truth for:
 * - Loading alarm rules from the Laravel API
 * - Evaluating threshold conditions
 * - Smart cooldown logic (escalation bypass, safe-state bypass)
 * - WebSocket alarm broadcasting
 * - Database alarm logging
 *
 * This module is STATEFUL (it holds Maps for rules, state, and cooldowns).
 * Create one instance per driver process using createAlarmEngine().
 *
 * Usage:
 *   import { createAlarmEngine } from '../shared/alarm.js';
 *   const alarm = createAlarmEngine(apiRequest, logger);
 *
 *   await alarm.loadRules();
 *   const result = alarm.evaluate(deviceId, value);
 *   await alarm.check(deviceId, deviceName, value, unit, socketClient);
 */

/**
 * Create a new Alarm Engine instance.
 * Each driver (MQTT, Modbus) creates its own instance with its own state.
 *
 * @param {import('axios').AxiosInstance} apiRequest - Configured axios instance
 * @param {import('winston').Logger} logger - Winston logger instance
 * @returns {AlarmEngine}
 */
export function createAlarmEngine(apiRequest, logger) {
    // ─── Internal State ──────────────────────────────────────────────
    let alarmRulesMap = new Map();    // deviceId -> { thresholds, deviceName, ... }
    let deviceAlarmState = new Map(); // deviceId -> lastAlarmLabel
    let deviceCooldowns = new Map();  // deviceId -> earliestNextAllowedTimeMs

    // ─── Load Rules ──────────────────────────────────────────────────

    /**
     * Fetch alarm rules from Laravel API and cache them.
     */
    async function loadRules() {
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
            logger.error("❌ Failed to load alarm rules: " + error.message);
        }
    }

    // ─── Evaluate ────────────────────────────────────────────────────

    /**
     * Evaluate alarm level for a device based on its dynamic thresholds.
     * Thresholds are evaluated from highest value to lowest (most dangerous first).
     * Returns the matching threshold object or a "Safe" fallback, or null if no rules exist.
     *
     * @param {number} deviceId
     * @param {number} value
     * @returns {object|null}
     */
    function evaluate(deviceId, value) {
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

    // ─── Check (State-Change Detection + Cooldown) ───────────────────

    /**
     * Check alarm state change and emit/log if changed.
     * Uses SMART COOLDOWN: escalations (higher threshold value) always fire immediately,
     * de-escalations (lower threshold value or safe fallback) are suppressed during cooldown.
     * Severity is based purely on the numeric threshold value, so label names are irrelevant.
     *
     * @param {number} deviceId
     * @param {string} deviceName
     * @param {number} value
     * @param {string} unit
     * @param {import('socket.io-client').Socket|null} socketClient - WebSocket client for real-time broadcast
     * @param {number|null} displayDecimals - Optional decimal places for display formatting
     */
    async function check(deviceId, deviceName, value, unit, socketClient, displayDecimals = null) {
        const result = evaluate(deviceId, value);
        if (!result) return;

        const previousLevel = deviceAlarmState.get(deviceId);
        const currentLevel = result.label;
        const rule = alarmRulesMap.get(deviceId);
        const now = Date.now();
        const cooldownUntil = deviceCooldowns.get(deviceId) || 0;

        const isSafeState = result.operator === "fallback";
        // Fallback (safe state) has thresholdValue = 0, defined thresholds use their actual value.
        const currentThresholdValue = isSafeState ? 0 : parseFloat(result.value);
        const prevState = deviceAlarmState.get(`${deviceId}_thresholdValue`) || 0;
        
        const isStateChanged = currentLevel !== previousLevel;
        const isEscalation = currentThresholdValue > prevState;
        const isCooldownExpired = now >= cooldownUntil;

        // SMART ALARM TRIGGER CONDITIONS:
        // 1. Escalation (got worse) → FIRE IMMEDIATELY (Bypass cooldown)
        // 2. Return to Safe → FIRE ONLY ONCE when state changes (Bypass cooldown)
        // 3. Danger Zone → FIRE IF cooldown expired (Periodic reminder even if state is unchanged)
        let shouldFire = false;

        if (isEscalation) {
            shouldFire = true;
        } else if (isSafeState) {
            shouldFire = isStateChanged;
        } else {
            shouldFire = isCooldownExpired;
        }

        if (!shouldFire) {
            // Optional trace log (suppressed danger zone state)
            if (!isSafeState) {
                // Using debug instead of warn to avoid log fatigue in terminal
                logger.debug(
                    `⚠️ [Trace: Alarm] Suppressed for ${deviceName}: Cooldown active (wait ${Math.round((cooldownUntil - now) / 1000)}s)`
                );
            }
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
                displayDecimals,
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
            logger.error("❌ Failed to log alarm: " + error.message);
        }
    }

    // ─── Public API ──────────────────────────────────────────────────

    return {
        loadRules,
        evaluate,
        check,
    };
}
