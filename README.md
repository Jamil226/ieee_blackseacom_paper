# V2X Security Implementation - International Conference on Telecommunications (ICT)

This project implements a secure Device-to-Cloud (D2C) communication protocol for Cellular V2X (C-V2X) environments, focusing on lightweight authentication, replay protection, and real-time emergency messaging.

![Implementation Screenshot](public/images/implementation.png)

## 1. Project Modules

### 1.1 Security Core
Located in `app/Services/V2xSecurityService.php`.
- **HMAC-SHA256**: Used for message integrity and authentication signatures ($\sigma_i$, $\omega_i$).
- **AES-256-GCM**: Used via Laravel `Crypt` facade for encrypting session tokens ($T_s$) and registration tokens ($S_i$) at rest.
- **Replay Protection**: Implements nonce tracking (`eta`, `nu`) with cache-based deduplication and timestamp freshness checks ($T_0, T_1, T_3$).

### 1.2 API Layer
Located in `app/Http/Controllers/Api/V1/DeviceController.php`.
- **POST /api/v1/device/register**: Issues a unique Registration Token ($S_i$) bound to the device.
- **POST /api/v1/device/authenticate**: Validates device identity using $S_i$ and issues a time-limited Session Token ($T_s$).
- **POST /api/v1/device/telemetry**: Accepts sensor data signed with $S_i$ and $T_s$. Queues data for processing.
- **POST /api/v1/device/emergency**: a prioritized endpoint for critical alerts (Collision, Brake, etc.). Broadcasts immediately.

### 1.3 Data Layer
- **Device Model** (`app/Models/Device.php`): Stores the registration token hash (`reg_token_hash`) for verification and the encrypted token (`reg_token_enc`) for server state restoration.
- **TelemetryLog Model** (`app/Models/TelemetryLog.php`): An immutable audit log of all received telemetry messages and emergency alerts.

### 1.4 Real-time & Async Processing
- **ProcessTelemetryJob** (`app/Jobs/ProcessTelemetryJob.php`): A queued job that processes standard telemetry data asynchronously to reduce API latency.
- **EmergencyMessageReceived** (`app/Events/EmergencyMessageReceived.php`): A Laravel Event that broadcasts critical alerts to subscribers (e.g., WebSockets) in real-time.

### 1.5 Frontend Implementation
- **V2X Test UI** (`/v2x-test`): A client-side JavaScript implementation of the V2X security protocol (using `crypto-js`). Allows interactive testing of Registration, Authentication, and Telemetry.
- **V2X Data Monitor** (`/v2x-monitor`): A live dashboard that polls the `telemetry_logs` table to visualize incoming data streams, highlighting emergency alerts in red.

## 2. Setup & Usage

### 2.1 Configuration
The project is pre-configured with SQLite.
Ensue `.env` has the V2X specific keys:
```bash
V2X_MASTER_SECRET=...
V2X_CLOCK_SKEW=300
QUEUE_CONNECTION=sync  # Use 'sync' for immediate local testing
```

### 2.2 Running the Application
Start the development server:
```bash
php artisan serve
```

### 2.3 Verification
A PHP script `verify_v2x.php` is provided in the root directory to automatically test the full cryptographic flow (Register -> Auth -> Telemetry).
```bash
php verify_v2x.php
```

## 3. License
This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
