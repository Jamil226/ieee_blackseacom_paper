<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\AuthRequest;
use App\Http\Requests\V1\RegisterRequest;
use App\Http\Requests\V1\TelemetryRequest;
use App\Jobs\ProcessTelemetryJob;
use App\Models\Device;
use App\Services\V2xSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;

class DeviceController extends Controller
{
    public function register(RegisterRequest $req)
    {
        $svc = V2xSecurityService::fromEnv();

        $deviceId = $req->string('device_id')->toString();
        $eta = $req->string('eta')->toString();
        $t0 = (int) $req->input('t0');

        $svc->assertFresh($t0);

        // Optional: replay protect registration nonce per device
        $svc->assertNonceUnused("reg:$deviceId", $eta);

        $si = $svc->makeRegToken($deviceId, $t0, $eta);

        $regExpiresAt = now()->addSeconds((int) config('v2x.reg_token_ttl'));

        // Encrypt Si for server-side state restore
        $siEncrypted = Crypt::encryptString($si);

        DB::transaction(function () use ($deviceId, $si, $siEncrypted, $regExpiresAt) {
            Device::updateOrCreate(
                ['device_id' => $deviceId],
                [
                    'reg_token_hash' => hash('sha256', $si),
                    'reg_token_enc' => $siEncrypted,
                    'registered_at' => now(),
                    'reg_expires_at' => $regExpiresAt,
                ]
            );
        });

        // Also cache purely for performance during immediate auth attempts (optional, but good for latency)
        cache()->put("v2x:si:$deviceId", $si, now()->addMinutes(5));

        return response()->json([
            'device_id' => $deviceId,
            'token' => $si,                 // S_i (client stores hashed if desired)
            'ttl' => (int) config('v2x.reg_token_ttl'),
            'issued_at' => now()->timestamp,
        ]);
    }

    public function authenticate(AuthRequest $req)
    {
        $svc = V2xSecurityService::fromEnv();

        $deviceId = $req->string('device_id')->toString();
        $t1 = (int) $req->input('t1');
        $sigma = $req->string('sigma')->toString();

        $svc->assertFresh($t1);

        $device = Device::where('device_id', $deviceId)->first();
        if (!$device || ($device->reg_expires_at && now()->greaterThan($device->reg_expires_at))) {
            return response()->json(['error' => 'Device not registered or token expired'], 401);
        }

        // Try to get Si from cache first
        $si = cache()->get("v2x:si:$deviceId");

        // If not in cache, fallback to database encrypted Si
        if (!$si && $device->reg_token_enc) {
            try {
                $si = Crypt::decryptString($device->reg_token_enc);
            } catch (\Throwable $e) {
                // Decryption failed
                $si = null;
            }
        }

        if (!$si) {
            return response()->json([
                'error' => 'Server cannot verify without stored Si.'
            ], 500);
        }

        $expected = $svc->makeAuthSignature($si, $deviceId, $t1);
        if (!hash_equals($expected, $sigma)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        [$ts, $etaS, $t2, $exp] = $svc->issueSessionToken($deviceId);
        $svc->bindSession($ts, $deviceId);

        // Server HMAC for response integrity (optional)
        $gamma = $svc->hmac($si, $ts . '|' . $etaS . '|' . $t2);

        return response()->json([
            'device_id' => $deviceId,
            'session_token' => $ts,
            'eta_s' => $etaS,
            't2' => $t2,
            'exp' => $exp,
            'gamma' => $gamma,
        ]);
    }

    public function telemetry(TelemetryRequest $req)
    {
        $svc = V2xSecurityService::fromEnv();

        $deviceId = (string) $req->attributes->get('v2x_device_id');
        $ts = (string) $req->attributes->get('v2x_session_token');

        $t3 = (int) $req->input('t3');
        $nu = $req->string('nu')->toString();
        $omega = $req->string('omega')->toString();

        $svc->assertFresh($t3);
        $svc->assertNonceUnused("tel:$deviceId", $nu);

        // For telemetry validation we need Si again to verify omega
        // Fetch from cache or DB
        $si = cache()->get("v2x:si:$deviceId");
        if (!$si) {
            $device = Device::where('device_id', $deviceId)->first();
            if ($device && $device->reg_token_enc) {
                 try {
                    $si = Crypt::decryptString($device->reg_token_enc);
                    // Cache it back for short duration
                    cache()->put("v2x:si:$deviceId", $si, now()->addMinutes(5));
                } catch (\Throwable $e) {}
            }
        }

        if (!$si) {
            return response()->json(['error' => 'Missing server-side Si'], 500);
        }

        // Canonicalize psi to stable string (avoid JSON key-order issues)
        $psi = $req->input('psi');
        $psiCanonical = is_string($psi) ? $psi : json_encode($psi, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $expected = $svc->makeTelemetrySignature($si, $ts, $nu, $t3, (string)$psiCanonical);
        if (!hash_equals($expected, $omega)) {
            return response()->json(['error' => 'Integrity check failed'], 401);
        }

        // Async processing (edge pipeline)
        ProcessTelemetryJob::dispatch($deviceId, $psi, $t3);

        return response()->json([
            'status' => 'accepted',
            'device_id' => $deviceId,
            'received_at' => now()->timestamp
        ], 202);
    }

    public function emergency(\App\Http\Requests\V1\EmergencyRequest $req)
    {
        $deviceId = (string) $req->attributes->get('v2x_device_id');
        
        \App\Events\EmergencyMessageReceived::dispatch(
            $deviceId,
            $req->input('type'),
            $req->input('lat'),
            $req->input('lon'),
            $req->input('ts')
        );

        // Persist to Monitor Log
        \App\Models\TelemetryLog::create([
            'device_id' => $deviceId,
            'type' => 'EMERGENCY: ' . $req->input('type'),
            'payload' => $req->validated()
        ]);

        return response()->json(['status' => 'alert_broadcasted'], 200);
    }

    public function getMonitorData()
    {
        return \App\Models\TelemetryLog::latest()->take(50)->get();
    }
}
