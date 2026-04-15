# Rulebook for AI Agent in Rainlytics Project

Whenever executing a task or generating code for this project, STRICTLY adhere to the following rules:

## 1. Dynamic Everything (No Hardcoding)
- **NEVER** hardcode MQTT topics (`MQTT_TOPIC_SIGNATURE`) in the `.env` or Node.js code. Topics must be fetched via API from the `devices` database table.
- **NEVER** hardcode payload extraction logic (e.g., `payload.temperature`). Always use the device's configured `value_path` to traverse the JSON object.
- **NEVER** assume a specific number of sensors in the UI. The dashboard must render a list/grid of cards dynamically based on `Device::all()` (or where active).

## 2. Decoupled Processing
- The Node.js `mqtt_client` is responsible ONLY for subscribing, parsing using paths, sending logging data to the Laravel API, and broadcasting to the WebSocket Server.
- The Laravel Backend is responsible ONLY for persistent storage (Logs), CRUD management (Devices, Users, Areas), and serving historical API requests.
- The Node.js `websocket_server` is responsible ONLY for relaying messages from the `mqtt_client` to connected Frontend browser/mobile clients.

## 3. Database Modifications
- When modifying the `device_readings` migrations, remember it should only capture: `id`, `device_id`, `value` (decimal/float), and `received_at`.
- When modifying the `devices` migrations, remember to add configuration schema: `mqtt_topic`, `value_path`, `type`, `unit`.

## 4. UI/UX Consistency
- Visual components must follow the existing Tailwind CSS (or matching) design themes from the template.
- Device Cards on the dashboard must be generated based on the device's `type` (e.g., showing a water level icon vs a rainfall icon) and display its specific `unit`.
- Real-time updates via Socket.io should ideally have a subtle visual indicator (e.g., a short green flash class) to show data is live.

## 5. Execution Protocol
- Before writing code, always check the current state of files involved (Models, Controllers, Migrations, or Node.js scripts) using the `view_file` tool to align with the existing project structure.
- When generating migrations/modifying DB schema, always update the respective Eloquent Models (`$fillable`, `$casts`).
