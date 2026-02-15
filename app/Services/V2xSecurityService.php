<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Carbon\Carbon;

class V2xSecurityService
{
    public function __construct(
        private readonly string $ks,
        private readonly int $clockSkew,
        private readonly int $regTtl,
        private readonly int $sessionTtl,
        private readonly int $nonceTtl
    ) {}

    public static function fromEnv(): self
    {
        $ks = (string) config('v2x.master_secret');
        // Kept soft as per user code
        
        return new self(
            $ks,
            (int) config('v2x.clock_skew', 300),
            (int) config('v2x.reg_token_ttl', 31536000),
            (int) config('v2x.session_ttl', 3600),
            (int) config('v2x.nonce_ttl', 300),
        );
    }

    /** Time freshness: |Tserver - Tclient| < Δt */
    public function assertFresh(int $tClient): void
    {
        $now = now()->timestamp;
        if (abs($now - $tClient) > $this->clockSkew) {
            abort(401, 'Stale timestamp');
        }
    }

    /** HMAC helper: returns hex string */
    public function hmac(string $key, string $data): string
    {
        return hash_hmac('sha256', $data, $key);
    }

    /** Registration token S_i = HMAC(Ks, ID||T0||eta) */
    public function makeRegToken(string $deviceId, int $t0, string $eta): string
    {
        $data = $deviceId . '|' . $t0 . '|' . $eta;
        return $this->hmac($this->ks, $data);
    }

    /** sigma_i = HMAC(Si, ID||T1) */
    public function makeAuthSignature(string $si, string $deviceId, int $t1): string
    {
        $data = $deviceId . '|' . $t1;
        return $this->hmac($si, $data);
    }

    /**
     * Session token Ts = Enc(Ks, ID||eta_s||T2)
     * We use Laravel Crypt (AES-256-CBC/GCM depending on config) bound to APP_KEY.
     */
    public function issueSessionToken(string $deviceId): array
    {
        $etaS = Str::random(24);
        $t2 = now()->timestamp;

        $payload = [
            'device_id' => $deviceId,
            'eta_s' => $etaS,
            't2' => $t2,
            'exp' => $t2 + $this->sessionTtl,
        ];

        $ts = Crypt::encryptString(json_encode($payload));

        return [$ts, $etaS, $t2, $payload['exp']];
    }

    public function decodeSessionToken(string $ts): array
    {
        $json = Crypt::decryptString($ts);
        $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (!isset($payload['exp']) || now()->timestamp > (int)$payload['exp']) {
            abort(401, 'Session token expired');
        }
        return $payload;
    }

    /** omega_i = HMAC(Si, Ts||nu||T3||psi) */
    public function makeTelemetrySignature(string $si, string $ts, string $nu, int $t3, string $psiCanonical): string
    {
        $data = $ts . '|' . $nu . '|' . $t3 . '|' . $psiCanonical;
        return $this->hmac($si, $data);
    }

    /** Replay protection: store nonce in cache with TTL; reject if already seen */
    public function assertNonceUnused(string $scopeKey, string $nonce): void
    {
        $k = "v2x:nonce:$scopeKey:$nonce";
        if (Cache::has($k)) {
            abort(401, 'Replay detected');
        }
        Cache::put($k, 1, $this->nonceTtl);
    }

    /** Cache session binding (fast path for middleware) */
    public function bindSession(string $ts, string $deviceId): void
    {
        Cache::put("v2x:session:" . sha1($ts), $deviceId, $this->sessionTtl);
    }

    public function resolveSessionDevice(string $ts): ?string
    {
        return Cache::get("v2x:session:" . sha1($ts));
    }
}
