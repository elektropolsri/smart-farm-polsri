# Alarm System — Mobile React Native Integration SOP

> **Purpose**: This document provides all the information an AI agent or developer needs to integrate the Alarm Management System into the Rainlytics React Native mobile application. The backend is fully ready — mobile just needs to consume.

---

## 1. Backend API Reference

All endpoints require `Authorization: Bearer {sanctum_token}` header.
Base URL: `{APP_URL}/api`

### GET `/api/alarm-rules`
Returns all **active** alarm rules with device info.

**Response Example:**
```json
[
  {
    "id": 1,
    "device_id": 5,
    "name": "River Level Alert",
    "thresholds": [
      { "label": "Safe (Internal)", "operator": "<",  "value": 100, "color": "#22c55e" },
      { "label": "High",            "operator": ">=", "value": 100, "color": "#eab308" },
      { "label": "High-High",       "operator": ">=", "value": 150, "color": "#ef4444" }
    ],
    "cooldown_seconds": 60,
    "message_template": "Warning! :device reached :value :unit, status: :level",
    "is_enabled": true,
    "device": {
      "id": 5,
      "name": "Level Sensor 1",
      "unit": "cm",
      "type": "level"
    }
  }
]
```

**New Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `name` | string\|null | Optional user-defined rule name |
| `cooldown_seconds` | integer | Spam prevention delay (0 = disabled). Escalations bypass cooldown. |
| `message_template` | string\|null | Custom message with `:device`, `:value`, `:unit`, `:level` tokens |

### GET `/api/alarm-logs`
Returns alarm history (most recent first). Supports optional query params.

**Query Parameters:**
| Param | Type | Default | Description |
|-------|------|---------|-------------|
| `device_id` | integer | — | Filter by specific sensor |
| `limit` | integer | 50 | Max number of results |

**Response Example:**
```json
[
  {
    "id": 42,
    "device_id": 5,
    "alarm_level": "High",
    "value": "105.20",
    "message": "Level Sensor 1: 105.2 cm → High",
    "acknowledged_at": null,
    "created_at": "2026-04-17T16:30:00.000000Z",
    "device": {
      "id": 5,
      "name": "Level Sensor 1",
      "unit": "cm"
    }
  }
]
```

**Database Schema (`alarm_logs` table):**
| Column | Type | Description |
|--------|------|-------------|
| `id` | bigint | Primary key |
| `device_id` | bigint (FK) | References `devices.id` |
| `alarm_level` | string | Label of the triggered alarm level (e.g. "High", "Bahaya") |
| `value` | decimal(10,2) | Sensor value when alarm was triggered |
| `message` | text (nullable) | Auto-generated descriptive message |
| `acknowledged_at` | timestamp (nullable) | When admin acknowledged the alarm (future use) |
| `created_at` | timestamp | When the alarm event was logged |

> **Web Parity**: The web dashboard has a dedicated **Alarm Logs** page (`/alarm-logs`) that displays the same data with filtering by device and date range. The mobile app should provide a similar screen.
---

## 2. Socket.IO Realtime Event

The mobile app already connects to Socket.IO (WebSocket Server). A new event is now broadcast:

### Event: `alarm_triggered`

Fires only on alarm **state changes** (with smart cooldown).

**Payload:**
```json
{
  "deviceId": 5,
  "deviceName": "Level Sensor 1",
  "value": 105.2,
  "unit": "cm",
  "alarmLevel": "High",
  "color": "#eab308",
  "message": "Warning! Level Sensor 1 reached 105.2 cm, status: High",
  "isFallback": false,
  "timestamp": "2026-04-17T16:30:00.000Z"
}
```

**Key Fields:**
- `alarmLevel` — The label string from the matched threshold (fully custom, user-defined)
- `color` — Hex color code for UI rendering (set by admin in web dashboard)
- `message` — Pre-rendered message (uses admin's custom template if set, otherwise default format)
- `isFallback` — `true` when value is below ALL thresholds (safe state). **CRITICAL**: Mobile app should ignore/not show toasts if this is `true` to match web dashboard behavior.
- This event **only fires on state changes** — if sensor stays at the same level, it won't spam
- **Smart Cooldown**: 
  - **Escalations** (sensor entering a higher threshold) → Always FIRE immediately.
  - **Return to Safe** (sensor dropping below ALL thresholds) → Always FIRE immediately. ✅
  - **De-escalations** (sensor dropping to a lower but still dangerous threshold) → HELP/SUPPRESSED during cooldown period to avoid jitter spam.

### Event: `sensor_data` (enriched with alarm info)

Every sensor data event now includes real-time alarm evaluation. Use this for **badge/UI coloring** (not gated by cooldown).

**Additional fields in `sensor_data` payload:**
```json
{
  "deviceId": 5,
  "deviceName": "Level Sensor 1",
  "value": 105.2,
  "unit": "cm",
  "type": "level",
  "receivedAt": "2026-04-17T16:30:00.000Z",
  "alarmLevel": "High",
  "alarmColor": "#eab308",
  "isFallback": false
}
```

> **Important**: `alarmLevel`/`alarmColor`/`isFallback` are `null`/`true` if no alarm rule exists for this device.

---

## 3. Integration Tasks for Mobile

### Task 1: Alarm API Service
Create API functions to fetch alarm data:

```typescript
// api/alarmService.ts
import { apiClient } from './client'; // existing axios instance with Sanctum token

export const getAlarmRules = () => apiClient.get('/alarm-rules');
export const getAlarmLogs = (params?: { device_id?: number; limit?: number }) =>
  apiClient.get('/alarm-logs', { params });
```

### Task 2: Local Alarm Evaluation (Optional but Recommended)
Since the mobile app already receives `sensor_data` events via Socket.IO, it can evaluate alarm levels client-side for instant UI coloring without waiting for the server event:

```typescript
// utils/alarmEvaluator.ts
interface Threshold {
  label: string;
  operator: '<' | '<=' | '>' | '>=' | '==';
  value: number;
  color: string;
}

export function evaluateAlarm(value: number, thresholds: Threshold[]): Threshold | null {
  // Sort descending by value to match highest level first
  const sorted = [...thresholds].sort((a, b) => b.value - a.value);

  for (const t of sorted) {
    let matched = false;
    switch (t.operator) {
      case '>=': matched = value >= t.value; break;
      case '>':  matched = value > t.value;  break;
      case '<=': matched = value <= t.value; break;
      case '<':  matched = value < t.value;  break;
      case '==': matched = value === t.value; break;
    }
    if (matched) return t;
  }

  return thresholds[0] || null; // Fallback to first (lowest) level
}
```

### Task 3: Dashboard Screen — Sensor Card Coloring
On the main dashboard screen where sensor cards are displayed, use `sensor_data` event's real-time alarm info for instant badge/coloring:

```tsx
// Inside sensor card component — uses alarmLevel/alarmColor from sensor_data event
// DO NOT check label names — use isFallback to determine safe state

<View style={[
  styles.sensorCard,
  !isFallback && alarmColor && { borderLeftColor: alarmColor, borderLeftWidth: 3 }
]}>
  <Text style={[
    styles.sensorValue,
    !isFallback && alarmColor && { color: alarmColor }
  ]}>
    {currentValue}
  </Text>
  {!isFallback && alarmLevel && (
    <Badge color={alarmColor} label={alarmLevel} />
  )}
</View>
```

### Task 4: Socket.IO Alarm Listener — In-App Notification
Listen for `alarm_triggered` events and show an in-app notification/toast:

```tsx
// In the main socket connection setup (likely useSocket hook or context)
socket.on('alarm_triggered', (data) => {
  /**
   * IMPORTANT: 'isFallback: true' means the device is back to a SAFE state.
   * To follow 'Rules-Only' notification logic, we ONLY show toasts for
   * actual violations (isFallback: false).
   */
  if (!data.isFallback) {
    Toast.show({
      type: 'error',
      text1: `${data.alarmLevel}`,
      text2: data.message || `${data.deviceName}: ${data.value} ${data.unit}`,
      visibilityTime: 8000,
    });
  }
});
```

### Task 5: Alarm History Screen (New Screen)
Create a new screen showing alarm log history:

```
AlarmHistoryScreen
├── Header: "Alarm History"
├── Filter: Device dropdown (optional)
├── FlatList of alarm logs:
│   ├── Colored left border (from alarm color)
│   ├── Alarm level badge
│   ├── Device name + value + unit
│   ├── Timestamp (relative: "2 minutes ago")
│   └── Acknowledged status
```

**Navigation**: Add to bottom tab or drawer menu with a 🔔 icon.

### Task 6: FCM Push Notifications (Future Phase)
> Not implemented in backend yet. When ready, the flow will be:
> 1. Mobile registers FCM token via `POST /api/fcm-token`
> 2. Backend `mqtt_client` sends alarm to Laravel API
> 3. Laravel dispatches FCM push via `alarm_logs` observer/event
> 4. Mobile receives push even when app is in background

---

## 4. Data Flow Diagram

```
┌──────────────────────────────────────────────────────────────┐
│                    MOBILE APP (React Native)                 │
│                                                              │
│  ┌─────────────┐    ┌──────────────┐    ┌────────────────┐  │
│  │ Dashboard    │    │ Alarm History│    │ Socket.IO      │  │
│  │ (card color) │    │ (log list)   │    │ (toast popup)  │  │
│  └──────┬──────┘    └──────┬───────┘    └───────┬────────┘  │
│         │                  │                    │            │
│   evaluateAlarm()    GET /alarm-logs     alarm_triggered     │
│   (client-side)                          (realtime event)    │
│         │                                                    │
│   GET /alarm-rules                                           │
└─────────┼────────────────────────────────────────────────────┘
          │
          ▼
┌──────────────────────┐    ┌──────────────────────┐
│   Laravel API        │    │  WebSocket Server    │
│   (Sanctum Auth)     │    │  (Socket.IO)         │
│                      │    │                      │
│  /api/alarm-rules    │    │  alarm_triggered     │
│  /api/alarm-logs     │    │  (broadcast)         │
└──────────────────────┘    └──────────────────────┘
```

---

## 5. Important Rules

1. **Thresholds are fully dynamic** — Never hardcode alarm level names like "Normal", "High", "High-High". Always render from the `thresholds` array returned by the API.
2. **Use `isFallback` flag** — To determine if a sensor is in a safe state, check `isFallback === true` instead of comparing label names. This is label-agnostic.
3. **Colors come from the API** — Each threshold has a `color` hex code. Use it directly for badges, borders, and text coloring.
4. **Two separate concerns**:
   - **Badge/UI coloring** → Use `sensor_data` event's `alarmLevel`/`alarmColor`/`isFallback` (real-time, every data point)
   - **Toast notifications** → Use `alarm_triggered` event (state-change only, cooldown-gated)
5. **Smart Cooldown** — Escalations (entering a higher threshold) and **Returning to Safe state** (`isFallback: true`) always fire immediately. Only de-escalations within the danger zone (e.g. High-High to High) are suppressed during the cooldown period to prevent jitter spam.
6. **Custom messages** — The `message` field in `alarm_triggered` may contain a custom admin-defined message. Use `data.message` for display when available.
7. **Authentication** — All `/api/alarm-*` endpoints require Sanctum Bearer token (same as existing endpoints like `/api/devices/latest`).
