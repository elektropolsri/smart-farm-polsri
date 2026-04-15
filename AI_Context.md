# Groootech IoT SCADA Template - System Context

> **ATTENTION TO ALL AI AGENTS & DEVELOPERS:**
> This repository is a **100% Fully Dynamic, Agnostic IoT Backend Template**. It was evolved from legacy projects ("ThermIQ", "Rainlytics") but is now designed to support **ANY** type of sensor (Wastewater, Weather Station, AC Monitoring, Vibration, etc.) without requiring database schema migrations or core backend logic changes.

## 1. Core Architecture Topology
1. **Edge/Hardware Layer**: Sensors (via PLC, ESP32, Milesight Gateways, etc.) publish data to a Cloud MQTT Broker.
2. **Data Ingestion (Node.js Bridge)**: The `mqtt_client` subscribes to required topics, extracts values based on Laravel DB configurations, posts historical logs via REST API, and emits live data to the WebSocket Server.
3. **Realtime Engine (Node.js WebSocket Server)**: The `websocket_server` broadcasts live sensor metrics to connected Web and Mobile clients. 
4. **Backend (Laravel)**: Acts as the source of truth for Device definitions, Areas, historical logs (PostgreSQL/MySQL), and REST API endpoints.
5. **Frontend (Web/Mobile)**: Render dynamic cards/charts based on the API response, grouping them by `Area`, and overriding values in real-time via Socket.IO.

---

## 2. Defining Features (The "Full Dynamic" System)

### A. Agnostic Data Model
- We strictly avoid hardcoding sensor types (e.g., no `temperature`, `pH`, or `humidity` columns in tables).
- The `device_readings` table has a single agnostic `value` column (Decimal/Float).
- The definition of what that value represents is stored in the `devices` table using the `unit` (e.g., `mm`, `°C`, `mg/L`) and `type` fields.

### B. Dynamic Payload Extractor (`value_path`)
Sensors send incredibly varied JSON structures depending on the brand. We bypass this by defining a `value_path` string (dot notation) for each device in the dashboard.
- **Nested JSON**: If payload is `{"data": {"wind_speed": 12.5}}`, device `value_path` is set to `data.wind_speed`.
- **Flat JSON**: If payload is `{"level": 200}`, `value_path` is `level`.
- **Raw Value**: If payload is literally just a number `200`, `value_path` is left blank/Null.

### C. Zero-Downtime Hot-Reloading
When an Admin creates, updates, or deletes a Device in the Laravel panel, the backend triggers an internal HTTP POST to the WebSocket server (`/api/trigger-reload`), which emits `reload_subscriptions`. The `mqtt_client` listens to this and restarts its MQTT subscriptions on-the-fly. No PM2 restarts required.

### D. Flat & Adaptable Hierarchy
- **Areas are Optional**: The relationship is `Area -> Devices`. `Area` is strictly optional (`nullable = true`).
- If an IoT project requires zones (e.g., "Basement T1", "Server Room"), devices are assigned to Areas. 
- If a project is a single standalone machine, the device has no Area and is simply rendered at the root level.
- **Removed Baggage**: Rigid multi-layer hierarchies (like the old `Terminals -> Areas -> Devices` structure) have been completely removed.

---

## 3. Integration Guide For Mobile Apps / Future Extensions

If you are an AI reading this to build a React Native App or integrate a 3rd-party service, study this carefully:

### Realtime WebSocket Connection
- **URL**: Read from your local env, typically `ws://domain:3000`.
- **Event to listen to**: `'sensor_data'`
- **Payload Structure**:
  ```json
  {
      "deviceId": 14,
      "deviceName": "Main AC Power",
      "value": 1245.5,
      "unit": "Watt",
      "type": "power",
      "receivedAt": "2026-04-15T10:00:00.000Z"
  }
  ```
- **Caching**: The WebSocket server caches the *last known value* of every active sensor in RAM and automatically blasts it to new clients upon connection.

### Core REST API Endpoints
All API responses are JSON and protected by Laravel Sanctum (if auth is enabled).
- `GET /api/logs` - Fetch paginated historical readings. 
  - *Query Params*: `device_id`, `start_date`, `end_date`, `search`. Defaults to today's data.
- `GET /api/trending` - Fetch grouped time-series data for Charts (e.g. ApexCharts/Recharts).
  - Designed specifically for charts, auto-samples endpoints to max 100 points per device to save mobile memory.
  - *Query Params*: same as logs.

### Testing & Simulation
- Do not mess with real broker data while developing.
- Use `node middleware/testing/index.js` to simulate realistic MQTT traffic across multiple topics (Nested, Flat, and Raw formats are included in the simulation loop).
