<?php

namespace App\Http\Middleware;

use App\Services\V2xSecurityService;
use Closure;
use Illuminate\Http\Request;

class V2xSessionMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $svc = V2xSecurityService::fromEnv();

        // Expect session token in Authorization: Bearer <Ts>
        $auth = (string) $request->header('Authorization', '');
        if (!str_starts_with($auth, 'Bearer ')) {
            return response()->json(['error' => 'Missing Bearer token'], 401);
        }
        $ts = trim(substr($auth, 7));

        // Fast path: cache
        $deviceId = $svc->resolveSessionDevice($ts);

        // Slow path: decrypt token
        if (!$deviceId) {
            try {
                $payload = $svc->decodeSessionToken($ts);
            } catch (\Exception $e) {
                return response()->json(['error' => 'Invalid session token'], 401);
            }
            
            $deviceId = (string) ($payload['device_id'] ?? '');
            if ($deviceId === '') {
                return response()->json(['error' => 'Invalid session token'], 401);
            }
            $svc->bindSession($ts, $deviceId);
        }

        // Attach to request for controllers
        $request->attributes->set('v2x_session_token', $ts);
        $request->attributes->set('v2x_device_id', $deviceId);

        return $next($request);
    }
}
