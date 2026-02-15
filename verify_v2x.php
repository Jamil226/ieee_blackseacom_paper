<?php

use Illuminate\Support\Facades\Http;
use App\Services\V2xSecurityService;
use Illuminate\Support\Str;

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$baseUrl = 'http://127.0.0.1:8000/api/v1';
$deviceId = 'test-device-' . Str::random(8);
$ks = config('v2x.master_secret');

echo "Testing with Device ID: $deviceId\n";

// 1. REGISTER
$t0 = time();
$eta = Str::random(16);
$response = Http::post("$baseUrl/device/register", [
    'device_id' => $deviceId,
    'eta' => $eta,
    't0' => $t0,
]);

if ($response->failed()) {
    echo "Register failed: " . $response->body() . "\n";
    exit(1);
}

$si = $response->json('token');
echo "Registered. Si: $si\n";

// 2. AUTHENTICATE
$svc = new V2xSecurityService($ks, 300, 0, 0, 0);
$t1 = time();
$sigma = $svc->makeAuthSignature($si, $deviceId, $t1);

$response = Http::post("$baseUrl/device/authenticate", [
    'device_id' => $deviceId,
    't1' => $t1,
    'sigma' => $sigma,
]);

if ($response->failed()) {
    echo "Auth failed: " . $response->body() . "\n";
    exit(1);
}

$ts = $response->json('session_token');
echo "Authenticated. Session Token: " . substr($ts, 0, 10) . "...\n";

// 3. TELEMETRY
$t3 = time();
$nu = Str::random(16);
$psi = ['speed' => 100, 'lat' => 45.0, 'lon' => 90.0];
$psiCanonical = json_encode($psi, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
$omega = $svc->makeTelemetrySignature($si, $ts, $nu, $t3, $psiCanonical);

$response = Http::withToken($ts)->post("$baseUrl/device/telemetry", [
    't3' => $t3,
    'nu' => $nu,
    'psi' => $psi,
    'omega' => $omega,
]);

if ($response->failed()) {
    echo "Telemetry failed: " . $response->body() . "\n";
    exit(1);
}

echo "Telemetry accepted: " . $response->body() . "\n";
echo "VERIFICATION SUCCESSFUL\n";
