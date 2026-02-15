<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V2X Security Test UI</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- CryptoJS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.1.1/crypto-js.min.js"></script>
    <style>
        .step-card { margin-bottom: 20px; border-left: 5px solid #0d6efd; }
        .step-success { border-left-color: #198754; }
        .step-error { border-left-color: #dc3545; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    <h1 class="mb-4">V2X Security Protocol Test</h1>
    
    <!-- Step 1: Registration -->
    <div class="card step-card" id="card-register">
        <div class="card-header bg-white fw-bold">1. Device Registration</div>
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label">Device ID</label>
                <input type="text" class="form-control" id="reg_device_id" value="v2x-test-device-001">
            </div>
            <button class="btn btn-primary" onclick="doRegister()">Register Device</button>
            <div class="mt-3 d-none" id="res_register">
                <h6>Result:</h6>
                <pre id="out_register"></pre>
            </div>
        </div>
    </div>

    <!-- Step 2: Authentication -->
    <div class="card step-card" id="card-auth">
        <div class="card-header bg-white fw-bold">2. Authentication</div>
        <div class="card-body">
            <div class="alert alert-info py-2">Requires <b>S_i</b> from registration.</div>
            <div class="mb-3">
                <label class="form-label">Key S_i (Auto-filled)</label>
                <input type="text" class="form-control font-monospace" id="auth_si" readonly>
            </div>
            <button class="btn btn-success" onclick="doAuth()" id="btn_auth" disabled>Authenticate</button>
            <div class="mt-3 d-none" id="res_auth">
                <h6>Result:</h6>
                <pre id="out_auth"></pre>
            </div>
        </div>
    </div>

    <!-- Step 3: Telemetry -->
    <div class="card step-card" id="card-telemetry">
        <div class="card-header bg-white fw-bold">3. Telemetry Submission</div>
        <div class="card-body">
            <div class="alert alert-info py-2">Requires <b>Session Token (Ts)</b> from authentication.</div>
            <div class="mb-3">
                <label class="form-label">Session Token (Auto-filled)</label>
                <input type="text" class="form-control font-monospace" id="tel_ts" readonly>
            </div>
            <div class="mb-3">
                <label class="form-label">Telemetry Data (JSON)</label>
                <textarea class="form-control font-monospace" id="tel_psi" rows="3">{"speed": 85, "lat": 40.7128, "lon": -74.0060}</textarea>
            </div>
            <button class="btn btn-warning" onclick="doTelemetry()" id="btn_tel" disabled>Send Telemetry</button>
            <div class="mt-3 d-none" id="res_telemetry">
                <h6>Result:</h6>
                <pre id="out_telemetry"></pre>
            </div>
        </div>
    </div>

    <!-- Step 4: Emergency Alert -->
    <div class="card step-card" id="card-emergency" style="border-left-color: #dc3545;">
        <div class="card-header bg-danger text-white fw-bold">4. Emergency Alert (High Priority)</div>
        <div class="card-body">
            <div class="alert alert-warning py-2">Simulates a collision or hazard warning.</div>
            <div class="mb-3">
                <label class="form-label">Alert Type</label>
                <select class="form-select" id="emer_type">
                    <option value="COLLISION">COLLISION</option>
                    <option value="BRAKE">BRAKE</option>
                    <option value="ICING">ICING</option>
                    <option value="OBSTACLE">OBSTACLE</option>
                </select>
            </div>
            <button class="btn btn-danger" onclick="doEmergency()" id="btn_emer" disabled>SEND EMERGENCY ALERT</button>
            <div class="mt-3 d-none" id="res_emergency">
                <h6>Result:</h6>
                <pre id="out_emergency"></pre>
            </div>
        </div>
    </div>
</div>

<script>
    const API_URL = '/api/v1';
    let STATE = {
        deviceId: '',
        si: '',
        ts: ''
    };

    function log(step, data, isError = false) {
        const el = document.getElementById('out_' + step);
        const container = document.getElementById('res_' + step);
        const card = document.getElementById('card-' + step);
        
        container.classList.remove('d-none');
        el.textContent = JSON.stringify(data, null, 2);
        
        card.classList.remove('step-success', 'step-error');
        card.classList.add(isError ? 'step-error' : 'step-success');
    }

    // Helper: HMAC-SHA256
    function hmac(key, data) {
        return CryptoJS.HmacSHA256(data, key).toString(CryptoJS.enc.Hex);
    }

    // Helper: Random String
    function randomString(len = 16) {
        return CryptoJS.lib.WordArray.random(len).toString(CryptoJS.enc.Hex);
    }

    // Helper: Current Timestamp
    function now() {
        return Math.floor(Date.now() / 1000);
    }

    async function post(endpoint, body, token = null) {
        const headers = { 'Content-Type': 'application/json' };
        if (token) headers['Authorization'] = 'Bearer ' + token;
        
        const res = await fetch(API_URL + endpoint, {
            method: 'POST',
            headers: headers,
            body: JSON.stringify(body)
        });
        const json = await res.json();
        if (!res.ok) throw json;
        return json;
    }

    async function doRegister() {
        try {
            const deviceId = document.getElementById('reg_device_id').value;
            const eta = randomString(16);
            const t0 = now();

            const res = await post('/device/register', {
                device_id: deviceId,
                eta: eta,
                t0: t0
            });

            log('register', res);
            
            // Save state
            STATE.deviceId = res.device_id;
            STATE.si = res.token; // S_i
            
            // UI Update
            document.getElementById('auth_si').value = STATE.si;
            document.getElementById('btn_auth').disabled = false;

        } catch (e) {
            log('register', e, true);
        }
    }

    async function doAuth() {
        try {
            const t1 = now();
            // sigma = HMAC(Si, ID || T1)
            const data = STATE.deviceId + '|' + t1;
            const sigma = hmac(STATE.si, data);

            const res = await post('/device/authenticate', {
                device_id: STATE.deviceId,
                t1: t1,
                sigma: sigma
            });

            log('auth', res);

            // Save state
            STATE.ts = res.session_token; // Ts

            // UI Update
            document.getElementById('tel_ts').value = STATE.ts;
            document.getElementById('btn_tel').disabled = false;
            document.getElementById('btn_emer').disabled = false;

        } catch (e) {
            log('auth', e, true);
        }
    }

    async function doEmergency() {
        try {
            const type = document.getElementById('emer_type').value;
            const ts = now();
            
            const res = await post('/device/emergency', {
                type: type,
                lat: 40.7128,
                lon: -74.0060,
                ts: ts
            }, STATE.ts);

            log('emergency', res);

        } catch (e) {
            log('emergency', e, true);
        }
    }

    async function doTelemetry() {
        try {
            const t3 = now();
            const nu = randomString(16);
            const psiStr = document.getElementById('tel_psi').value;
            
            // Parse and re-stringify to ensure canonical format if needed, 
            // but for simple JSON usage we just send the object.
            // Ideally, we need a canonical string for HMAC. The server uses:
            // is_string($psi) ? $psi : json_encode($psi, ...)
            // Let's send it as an object in the JSON body, but use the EXACT string from textarea for HMAC 
            // to ensure match if the server treats it as a string?
            // Actually, server code: 
            // $psi = $req->input('psi');
            // $psiCanonical = is_string($psi) ? $psi : json_encode(...)
            
            // Safe bet: Parse it to obj for the request body. 
            // Use JSON.stringify(obj) for the HMAC to match server's json_encode.
            let psiObj;
            try {
                psiObj = JSON.parse(psiStr);
            } catch (e) {
                alert("Invalid JSON in Telemetry Data");
                return;
            }

            // Important: JSON.stringify might have different spacing/order than PHP's json_encode if not careful.
            // However, PHP's json_encode defaults are usually compatible with JS JSON.stringify for simple objects.
            const psiCanonical = JSON.stringify(psiObj); 
            
            // omega = HMAC(Si, Ts || nu || T3 || psi)
            const data = STATE.ts + '|' + nu + '|' + t3 + '|' + psiCanonical;
            const omega = hmac(STATE.si, data);

            const res = await post('/device/telemetry', {
                t3: t3,
                nu: nu,
                psi: psiObj,
                omega: omega
            }, STATE.ts);

            log('telemetry', res);

        } catch (e) {
            log('telemetry', e, true);
        }
    }
</script>

</body>
</html>
