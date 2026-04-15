# Rainlytics Web & Mobile System Context

## 1. Project Background
Rainlytics is a monitoring system designed for AP2 Bandara, specifically for monitoring water levels and rainfall. This project is built on top of a previous boilerplate/template (ThermIQ), but requires significant architectural shifts to accommodate dynamic sensor data ingestion via MQTT.

## 2. Infrastructure Architecture
- **Hardware Layer**: Sensors connect via 2-pair cable (RS485 & 24VDC) to an IoT Gateway.
- **Data Transport**: The IoT Gateway publishes data directly to an MQTT Broker located on a Cloud VPS. NO local Edge PC (EG628) is used.
- **Software Stack**:
  - **Backend**: Laravel (handles DB, API, and Web dashboard).
  - **MQTT Service**: Node.js script run via PM2 (`middleware/mqtt_client`). Subscribes to MQTT topics, parses data, posts to Laravel API, and emits to Socket.io.
  - **WebSocket Service**: Node.js Socket.io server run via PM2 (`middleware/websocket_server`). Distributes real-time data to Web and Mobile clients.

## 3. Scale & Sensor Counts
- **Demo Phase**: 2 Level Sensors + 2 Rainfall Sensors = Total 4 Tags.
- **Production Phase**: 126 Level Sensors + 2 Rainfall Sensors = Total 128 Tags.

## 4. Core Implementation Concept: "Dynamic Payload Mapper"
Because the hardware team dictates the MQTT topic and payload structure (which may vary or change), the system MUST be completely dynamic. Hardcoding topics or parsing logic is strictly prohibited.

### Database Adjustments
- `devices` table: Needs to store the dynamic mapping configuration.
  - `mqtt_topic`: The topic to subscribe to for this sensor (e.g., "AP2/T1/Data").
  - `value_path`: The JSON path to locate the specific sensor's value (e.g., "sensors.level_a"). If `null`, it treats the payload as a raw string/number.
  - `type`: "level" or "rainfall".
  - `unit`: "mm".
- `device_readings` table: The logger must be simplified. Instead of specific hardware columns like `temperature`/`humidity`, it will use a single generic `value` column (Decimal/Float) to accommodate any sensor type.

### Dynamic Pipeline Flow
1. **Admin Configures**: Admin creates sensors in the Laravel web interface, defining the Name, Topic, and Value Path.
2. **Dynamic Subscription**: The Node.js MQTT client fetches the list of topics from the Laravel API and subscribes to them dynamically.
3. **Dynamic Parsing**: When a message arrives, the MQTT client finds which devices belong to that topic, uses their `value_path` to extract the correct number, and saves it.
4. **Realtime Broadcast**: The MQTT client emits `{ device_id, value, unit, timestamp }` to the Socket.io server.
5. **Dashboard Rendering**: The Web and Mobile apps render a card for each device found in the database. Cards listen for Socket.io events matching their `device_id` to update in real-time.
