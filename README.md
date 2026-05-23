# A Secure, Lightweight, and Low-Latency Edge–Cloud Architecture for Intelligent V2X Communication Systems

This project implements a secure, lightweight, and low-latency edge–cloud communication architecture for intelligent Vehicle-to-Everything (V2X) systems. The system focuses on real-time vehicular registration, lightweight session authentication, secure telemetry exchange, replay protection, and asynchronous edge-based processing using Laravel microservices.

![Implementation Screenshot](public/images/implementation.png)

## 1. Project Modules

### 1.1 Security Core

Located in `app/Services/V2xSecurityService.php`.

- **HMAC-SHA256**: Used for message integrity, authentication signatures, and telemetry validation.
- **Encrypted Tokens**: Laravel cryptographic functions are used to protect registration and session tokens.
- **Nonce-Based Replay Protection**: Fresh nonces are tracked to prevent replay attacks.
- **Timestamp Validation**: Request timestamps are verified to ensure freshness.
- **Short-Lived Session Tokens**: Session tokens are issued with limited validity to reduce security exposure.

### 1.2 API Layer

Located in `app/Http/Controllers/Api/V1/DeviceController.php`.

- **POST `/api/v1/device/register`**  
  Registers a vehicle/device and issues a secure registration token.

- **POST `/api/v1/device/authenticate`**  
  Verifies the registered device and issues a short-lived session token.

- **POST `/api/v1/device/telemetry`**  
  Accepts signed telemetry data after token, nonce, timestamp, and HMAC validation.

- **POST `/api/v1/device/emergency`**  
  Handles priority emergency messages such as collision alerts or sudden braking events.

### 1.3 Data Layer

- **Device Model** (`app/Models/Device.php`)  
  Stores device identity, registration token hash, encrypted token data, and authentication-related fields.

- **TelemetryLog Model** (`app/Models/TelemetryLog.php`)  
  Maintains an audit log of received telemetry and emergency messages.

### 1.4 Edge–Cloud Microservice Processing

- **Edge Validation**  
  Security validation is performed close to the vehicular source to reduce latency.

- **SQLite-Backed Queues**  
  Telemetry payloads are forwarded to asynchronous queue workers to avoid blocking API responses.

- **Stateless Microservice Design**  
  The system avoids server-side session dependency, enabling horizontal scalability.

- **Cloud Layer Support**  
  The cloud layer can be used for long-term storage, aggregation, analytics, and historical pattern extraction.

### 1.5 Real-Time and Async Processing

- **ProcessTelemetryJob** (`app/Jobs/ProcessTelemetryJob.php`)  
  Processes validated telemetry data asynchronously.

- **EmergencyMessageReceived** (`app/Events/EmergencyMessageReceived.php`)  
  Broadcasts critical emergency alerts to subscribers in real time.

### 1.6 Frontend Implementation

- **V2X Test UI** (`/v2x-test`)  
  Provides an interactive interface for testing registration, authentication, telemetry submission, and emergency messages.

- **V2X Data Monitor** (`/v2x-monitor`)  
  Displays received telemetry and highlights emergency events for monitoring.

## 2. Experimental Evaluation

The implementation was evaluated using repeated API-level request testing. The evaluated phases include:

1. Vehicle/device registration  
2. Session authentication  
3. Secure telemetry submission  
4. Emergency message handling  

The edge-based deployment demonstrates low response time by performing lightweight authentication and telemetry validation at the edge layer. Asynchronous queue processing further reduces blocking latency during telemetry exchange.

## 3. Setup and Usage

### 3.1 Configuration

The project is pre-configured with SQLite. Ensure that the `.env` file includes the required V2X configuration keys:

```bash
V2X_MASTER_SECRET=...
V2X_CLOCK_SKEW=300
QUEUE_CONNECTION=sync
```

### 3.2 Running the Application

Start the Laravel development server:

```bash
php artisan serve
```

The application will usually run at:

```bash
http://127.0.0.1:8000
```

### 3.3 Database Setup

Run the database migrations:

```bash
php artisan migrate
```

### 3.4 Running Queue Worker

For asynchronous telemetry processing, run:

```bash
php artisan queue:work
```

For simple local testing, you may keep:

```bash
QUEUE_CONNECTION=sync
```

### 3.5 Verification

A PHP script `verify_v2x.php` is provided in the root directory to test the complete V2X communication flow.

```bash
php verify_v2x.php
```

The script verifies:

- Device registration
- Session authentication
- Token generation
- Secure telemetry submission
- Timestamp validation
- Nonce freshness
- Replay protection
- HMAC verification

### 3.6 Frontend Testing Interfaces

#### V2X Test UI

Access the test interface at:

```bash
/v2x-test
```

This interface supports testing of registration, authentication, telemetry transmission, and emergency messages.

#### V2X Monitoring Dashboard

Access the monitoring dashboard at:

```bash
/v2x-monitor
```

This dashboard displays received telemetry records and highlights emergency events.

## 4. Experimental Evaluation

The system was evaluated using repeated API-level requests for registration, authentication, and telemetry submission.

The evaluation focuses on:

- Edge-based security validation
- Low-latency request handling
- Lightweight HMAC-based authentication
- Nonce-based replay protection
- Timestamp freshness checking
- Queue-based asynchronous telemetry processing

## 5. Security Features

The implementation provides:

- Encrypted registration and session tokens
- HMAC-SHA256 message integrity verification
- Timestamp-based freshness validation
- Nonce-based replay protection
- Short-lived session tokens
- Stateless authentication
- Asynchronous telemetry processing

## 6. Technology Stack

- Laravel
- PHP
- SQLite
- REST API
- Laravel Queue Workers
- HMAC-SHA256
- Nonce Validation
- Timestamp Validation
- Real-Time Event Broadcasting

## 7. License

This project is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).
